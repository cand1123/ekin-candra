<?php
/**
 * Helper gambar untuk laporan PDF (Dompdf).
 *
 * Dua masalah yang ditangani di sini:
 *  1. Kecepatan  — foto bukti diunduh paralel (curl_multi), diperkecil dengan GD
 *                  sebelum disematkan, dan hasilnya di-cache di folder temp. Dompdf
 *                  tidak lagi memproses foto kamera beresolusi penuh (beberapa MB).
 *  2. Ukuran     — Dompdf tidak mendukung `object-fit`, sehingga gambar yang diberi
 *                  tinggi tetap + `max-width:100%` akan melebar/gepeng. Ukuran tampil
 *                  kini dihitung di server dari rasio asli foto (termasuk orientasi
 *                  EXIF) lalu dikunci lewat width/height eksplisit.
 */

if (!defined('ASN_REPORT_IMG_MAX_PX')) {
    define('ASN_REPORT_IMG_MAX_PX', 1000);   // sisi terpanjang setelah diperkecil
}
if (!defined('ASN_REPORT_IMG_QUALITY')) {
    define('ASN_REPORT_IMG_QUALITY', 80);
}
if (!defined('ASN_REPORT_IMG_CACHE_VERSION')) {
    define('ASN_REPORT_IMG_CACHE_VERSION', 'v2');
}

/**
 * Folder cache permanen (storage/cache/<sub>); jatuh ke folder temp bila storage
 * tidak dapat ditulis (mis. di Vercel). Mengembalikan '' bila keduanya gagal.
 */
function asn_report_cache_dir($sub = 'report_img')
{
    static $dirs = [];
    if (isset($dirs[$sub])) {
        return $dirs[$sub];
    }
    $kandidat = [];
    $override = getenv('ASN_REPORT_CACHE_DIR');
    if ($override) {
        $kandidat[] = rtrim($override, '/\\');
    }
    $kandidat[] = dirname(__DIR__, 2) . '/storage/cache';
    $kandidat[] = rtrim(sys_get_temp_dir(), '/\\') . '/asn_cache';
    foreach ($kandidat as $base) {
        $dir = $base . '/' . $sub;
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            return $dirs[$sub] = $dir;
        }
    }
    return $dirs[$sub] = '';
}

function asn_report_local_full_path($path)
{
    return dirname(__DIR__, 2) . '/public/' . ltrim(str_replace('\\', '/', (string)$path), '/');
}

function asn_report_cache_key($path)
{
    $path = (string)$path;
    $salt = '';
    if (!preg_match('#^https?://#i', $path)) {
        $full = asn_report_local_full_path($path);
        if (is_file($full)) {
            $salt = (string)@filemtime($full) . ':' . (string)@filesize($full);
        }
    }
    return sha1(ASN_REPORT_IMG_CACHE_VERSION . '|' . ASN_REPORT_IMG_MAX_PX . '|' . $path . '|' . $salt);
}

function asn_report_cache_get($key)
{
    $dir = asn_report_cache_dir();
    if ($dir === '') {
        return null;
    }
    $metaFile = $dir . DIRECTORY_SEPARATOR . $key . '.json';
    $dataFile = $dir . DIRECTORY_SEPARATOR . $key . '.bin';
    if (!is_file($metaFile) || !is_file($dataFile)) {
        return null;
    }
    $meta = json_decode((string)@file_get_contents($metaFile), true);
    $data = @file_get_contents($dataFile);
    if (!is_array($meta) || $data === false || $data === '') {
        return null;
    }
    $meta['data'] = $data;
    return $meta;
}

function asn_report_cache_put($key, array $img)
{
    $dir = asn_report_cache_dir();
    if ($dir === '') {
        return;
    }
    $meta = $img;
    unset($meta['data']);
    @file_put_contents($dir . DIRECTORY_SEPARATOR . $key . '.bin', $img['data'], LOCK_EX);
    @file_put_contents($dir . DIRECTORY_SEPARATOR . $key . '.json', json_encode($meta), LOCK_EX);
}

/**
 * Baca orientasi EXIF dari biner JPEG tanpa ekstensi exif.
 * Mengembalikan 1..8 (1 = normal).
 */
function asn_report_jpeg_orientation($bytes)
{
    if (strlen($bytes) < 4 || substr($bytes, 0, 2) !== "\xFF\xD8") {
        return 1;
    }
    $len = strlen($bytes);
    $pos = 2;
    while ($pos + 4 <= $len) {
        if (ord($bytes[$pos]) !== 0xFF) {
            return 1;
        }
        $marker = ord($bytes[$pos + 1]);
        if ($marker === 0xDA || $marker === 0xD9) {
            return 1; // mulai data gambar: tidak ada EXIF
        }
        $segLen = unpack('n', substr($bytes, $pos + 2, 2));
        $segLen = $segLen[1];
        if ($marker === 0xE1 && substr($bytes, $pos + 4, 6) === "Exif\x00\x00") {
            $tiff = $pos + 10;
            $order = substr($bytes, $tiff, 2);
            $le = ($order === 'II');
            if (!$le && $order !== 'MM') {
                return 1;
            }
            $u16 = function ($off) use ($bytes, $le) {
                $v = unpack($le ? 'v' : 'n', substr($bytes, $off, 2));
                return $v[1];
            };
            $u32 = function ($off) use ($bytes, $le) {
                $v = unpack($le ? 'V' : 'N', substr($bytes, $off, 4));
                return $v[1];
            };
            $ifd = $tiff + $u32($tiff + 4);
            if ($ifd + 2 > $len) {
                return 1;
            }
            $entries = $u16($ifd);
            for ($i = 0; $i < $entries; $i++) {
                $entry = $ifd + 2 + ($i * 12);
                if ($entry + 12 > $len) {
                    break;
                }
                if ($u16($entry) === 0x0112) {
                    $val = $u16($entry + 8);
                    return ($val >= 1 && $val <= 8) ? $val : 1;
                }
            }
            return 1;
        }
        $pos += 2 + $segLen;
    }
    return 1;
}

/**
 * Perkecil + luruskan orientasi gambar. Mengembalikan
 * ['data' => bytes, 'mime' => string, 'w' => int, 'h' => int, 'ow' => int, 'oh' => int]
 * di mana w/h = ukuran hasil, ow/oh = ukuran asli (sudah memperhitungkan EXIF).
 */
function asn_report_process_bytes($bytes, $mime, $maxPx = ASN_REPORT_IMG_MAX_PX, $quality = ASN_REPORT_IMG_QUALITY, $bg = [255, 255, 255])
{
    $info = @getimagesizefromstring($bytes);
    if ($info === false || empty($info[0]) || empty($info[1])) {
        // Bukan raster yang dikenali GD (mis. SVG) — kirim apa adanya.
        return ['data' => $bytes, 'mime' => $mime, 'w' => 0, 'h' => 0, 'ow' => 0, 'oh' => 0];
    }
    $mime = !empty($info['mime']) ? $info['mime'] : $mime;
    $w = (int)$info[0];
    $h = (int)$info[1];
    $orientation = $mime === 'image/jpeg' ? asn_report_jpeg_orientation($bytes) : 1;
    $swap = in_array($orientation, [5, 6, 7, 8], true);
    $ow = $swap ? $h : $w;
    $oh = $swap ? $w : $h;

    $needsResize = max($w, $h) > $maxPx;
    $canGd = function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    if (!$canGd || (!$needsResize && $orientation === 1 && $mime === 'image/jpeg')) {
        return ['data' => $bytes, 'mime' => $mime, 'w' => $ow, 'h' => $oh, 'ow' => $ow, 'oh' => $oh];
    }

    $src = @imagecreatefromstring($bytes);
    if (!$src) {
        return ['data' => $bytes, 'mime' => $mime, 'w' => $ow, 'h' => $oh, 'ow' => $ow, 'oh' => $oh];
    }

    $scale = $needsResize ? ($maxPx / max($w, $h)) : 1.0;
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    // imagescale bilinear jauh lebih cepat daripada imagecopyresampled.
    if (!imageistruecolor($src)) {
        imagepalettetotruecolor($src);
    }
    if ($needsResize) {
        imagealphablending($src, false);
        imagesavealpha($src, true);
        $kecil = imagescale($src, $nw, $nh, IMG_BILINEAR_FIXED);
        if ($kecil) {
            imagedestroy($src);
            $src = $kecil;
            $nw = imagesx($src);
            $nh = imagesy($src);
        } else {
            $nw = $w;
            $nh = $h;
        }
    }
    $dst = imagecreatetruecolor($nw, $nh);
    // Latar solid agar PNG transparan tidak menjadi hitam saat disimpan sebagai JPEG.
    imagefill($dst, 0, 0, imagecolorallocate($dst, $bg[0], $bg[1], $bg[2]));
    imagealphablending($dst, true);
    imagecopy($dst, $src, 0, 0, 0, 0, $nw, $nh);
    imagedestroy($src);

    if ($orientation !== 1) {
        if (in_array($orientation, [2, 4, 5, 7], true) && function_exists('imageflip')) {
            imageflip($dst, IMG_FLIP_HORIZONTAL);
        }
        $angle = 0;
        if ($orientation === 3 || $orientation === 4) {
            $angle = 180;
        } elseif ($orientation === 6 || $orientation === 5) {
            $angle = -90;
        } elseif ($orientation === 8 || $orientation === 7) {
            $angle = 90;
        }
        if ($angle !== 0) {
            $rot = imagerotate($dst, $angle, 0);
            if ($rot) {
                imagedestroy($dst);
                $dst = $rot;
            }
        }
    }

    ob_start();
    imagejpeg($dst, null, $quality);
    $out = (string)ob_get_clean();
    $fw = imagesx($dst);
    $fh = imagesy($dst);
    imagedestroy($dst);

    if ($out === '') {
        return ['data' => $bytes, 'mime' => $mime, 'w' => $ow, 'h' => $oh, 'ow' => $ow, 'oh' => $oh];
    }
    return ['data' => $out, 'mime' => 'image/jpeg', 'w' => $fw, 'h' => $fh, 'ow' => $ow, 'oh' => $oh];
}

/**
 * Unduh banyak URL sekaligus. Mengembalikan [url => ['data' => ..., 'mime' => ...]].
 */
function asn_report_fetch_remote_many(array $urls)
{
    $out = [];
    $urls = array_values(array_unique(array_filter($urls)));
    if (!$urls) {
        return $out;
    }
    if (!function_exists('curl_multi_init')) {
        foreach ($urls as $u) {
            $got = asn_read_stored_bytes($u);
            if ($got) {
                $out[$u] = $got;
            }
        }
        return $out;
    }

    $mh = curl_multi_init();
    // 13 = CURLMOPT_MAX_TOTAL_CONNECTIONS (konstantanya belum ada di PHP 7.3).
    @curl_multi_setopt($mh, 13, 8);
    $handles = [];
    foreach ($urls as $u) {
        $ch = curl_init($u);
        if ($ch === false) {
            continue;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_NOSIGNAL => 1,
        ]);
        if (function_exists('asn_curl_apply_tls')) {
            asn_curl_apply_tls($ch);
        }
        curl_multi_add_handle($mh, $ch);
        $handles[$u] = $ch;
    }

    $running = 0;
    do {
        $status = curl_multi_exec($mh, $running);
        if ($running > 0) {
            if (curl_multi_select($mh, 1.0) === -1) {
                usleep(20000);
            }
        }
    } while ($running > 0 && $status === CURLM_OK);

    foreach ($handles as $u => $ch) {
        $data = curl_multi_getcontent($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $errno = curl_errno($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
        if ($errno === 0 && is_string($data) && $data !== '' && $code < 400) {
            $mime = $type !== '' ? trim(explode(';', $type)[0]) : 'image/jpeg';
            $out[$u] = ['data' => $data, 'mime' => $mime];
        } else {
            // Satu kali coba ulang lewat jalur tunggal (punya fallback TLS sendiri).
            $got = asn_read_stored_bytes($u);
            if ($got) {
                $out[$u] = $got;
            }
        }
    }
    curl_multi_close($mh);
    return $out;
}

/**
 * Simpan versi laporan sebuah foto saat diunggah, sehingga laporan pertama
 * tidak perlu mengunduhnya lagi. Kegagalan diabaikan (cache bersifat opsional).
 */
function asn_report_warm_bytes($storedPath, $bytes)
{
    if (!is_string($bytes) || $bytes === '' || !function_exists('imagecreatefromstring')) {
        return;
    }
    asn_report_cache_put(asn_report_cache_key($storedPath), asn_report_process_bytes($bytes, 'image/jpeg'));
}

/**
 * Siapkan banyak gambar bukti sekaligus.
 * Mengembalikan [path => ['src' => data-uri, 'w' => px, 'h' => px, 'ow' => px, 'oh' => px]].
 */
function asn_report_prepare_images(array $paths)
{
    $result = [];
    $pending = [];
    foreach (array_unique(array_filter(array_map('strval', $paths))) as $path) {
        $key = asn_report_cache_key($path);
        $cached = asn_report_cache_get($key);
        if ($cached) {
            $result[$path] = $cached;
        } else {
            $pending[$path] = $key;
        }
    }

    if ($pending) {
        $remote = [];
        $raw = [];
        foreach ($pending as $path => $key) {
            if (preg_match('#^https?://#i', $path)) {
                $remote[] = $path;
            } else {
                $got = asn_read_stored_bytes($path);
                if ($got) {
                    $raw[$path] = $got;
                }
            }
        }
        if ($remote) {
            $raw += asn_report_fetch_remote_many($remote);
        }
        foreach ($raw as $path => $got) {
            if (empty($got['data'])) {
                continue;
            }
            $img = asn_report_process_bytes($got['data'], $got['mime']);
            asn_report_cache_put($pending[$path], $img);
            $result[$path] = $img;
        }
    }

    foreach ($result as $path => $img) {
        $result[$path] = [
            'src' => 'data:' . $img['mime'] . ';base64,' . base64_encode($img['data']),
            'w' => (int)($img['w'] ?? 0),
            'h' => (int)($img['h'] ?? 0),
            'ow' => (int)($img['ow'] ?? 0),
            'oh' => (int)($img['oh'] ?? 0),
        ];
    }
    return $result;
}

/**
 * Hitung ukuran tampil (mm) yang muat di kotak maxW x maxH dengan rasio asli,
 * tanpa memperbesar melebihi ukuran asli foto (96 dpi).
 * Mengembalikan [lebar_mm, tinggi_mm] atau null bila dimensi tidak diketahui.
 */
function asn_report_fit_mm(array $img, $maxWmm, $maxHmm)
{
    $w = (int)($img['ow'] ?? 0) ?: (int)($img['w'] ?? 0);
    $h = (int)($img['oh'] ?? 0) ?: (int)($img['h'] ?? 0);
    if ($w <= 0 || $h <= 0) {
        return null;
    }
    $pxToMm = 25.4 / 96;
    $natW = $w * $pxToMm;
    $natH = $h * $pxToMm;
    $scale = min($maxWmm / $natW, $maxHmm / $natH, 1.0);
    return [round($natW * $scale, 2), round($natH * $scale, 2)];
}

/**
 * Tag <img> dengan ukuran terkunci sesuai rasio asli foto.
 */
function asn_report_img_tag(array $img, $maxWmm, $maxHmm, $class, $alt)
{
    $fit = asn_report_fit_mm($img, $maxWmm, $maxHmm);
    $style = $fit
        ? sprintf('width:%smm;height:%smm;', $fit[0], $fit[1])
        : sprintf('max-width:%smm;max-height:%smm;', $maxWmm, $maxHmm);
    return '<img src="' . $img['src'] . '" class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"'
        . ' style="' . $style . '"'
        . ' alt="' . htmlspecialchars((string)$alt, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Logo kop surat: aset PNG transparan beresolusi besar sangat lambat diproses Dompdf
 * (alpha dipisah piksel demi piksel). Perkecil, ratakan ke latar putih, lalu cache.
 * Mengembalikan data-URI, atau '' bila berkas tidak ada.
 */
function asn_report_logo_src($relPath, $maxPx = 320)
{
    if (!is_file(asn_report_local_full_path($relPath))) {
        return '';
    }
    $key = 'logo_d7_' . $maxPx . '_' . asn_report_cache_key($relPath);
    $img = asn_report_cache_get($key);
    if (!$img) {
        $got = asn_read_stored_bytes($relPath);
        if (!$got || $got['data'] === '') {
            return '';
        }
        $img = asn_report_process_bytes($got['data'], $got['mime'], $maxPx, 95, [215, 215, 215]);
        asn_report_cache_put($key, $img);
    }
    return 'data:' . $img['mime'] . ';base64,' . base64_encode($img['data']);
}
