<?php
// Halaman ini publik (tanpa login).

// =========================================================================
// DATA AWAL (CONTOH)
// =========================================================================
$header_judul_default = "LAPORAN KEGIATAN\nDUKUNGAN PENYELENGGARA OPERASIONAL SEKOLAH RAKYAT\nHOME VISIT SISWA MENGUNDURKAN DIRI (a.n. JUANDA & ARYA HIDAYATULLOH)\nSERTA PENDATAAN DAN PENGANGKUTAN ASET SRT 53 PONTIANAK.";
$header_instansi_default = "PUSAT PENDIDIKAN, PELATIHAN, DAN PENGEMBANGAN PROFESI\nKESEJAHTERAAN SOSIAL";
$tanggal_mulai_default = '2026-10-02';
$tanggal_selesai_default = '2026-10-04';

$dasar_baku_list = [
    "Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;",
    "Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;",
    "Undang-Undang Nomor 15 Tahun 2004 tentang Pemeriksaan Pengelolaan dan Tanggung Jawab Keuangan Negara;",
    "Instruksi Presiden Nomor 8 Tahun 2025 tentang Optimalisasi Pelaksanaan Pengentasan Kemiskinan dan Penghapusan Kemiskinan Ekstrem;",
    "Keputusan Menteri Sosial RI Nomor: 49/HUK/2025 tentang Tim Formatur Penyelenggaraan Sekolah Rakyat;"
];
$surat_tugas_default = "Surat Tugas Kepala SRT 03 Kalimantan Barat Nomor: ST/123/X/SRT-03/2026 tanggal 1 Oktober 2026.";

$waktu_tempat_default = "Kegiatan perjalanan dinas ini dilaksanakan selama 3 (tiga) hari kerja, terhitung mulai tanggal 2 s.d 4 Oktober 2026. Lokasi pelaksanaan kegiatan dipusatkan di Wilayah Kota Pontianak, Provinsi Kalimantan Barat, dengan fokus utama kunjungan ke kediaman siswa yang mengundurkan diri (a.n. Juanda & Arya Hidayatulloh) serta pelaksanaan pendataan dan pengangkutan aset operasional SRT 03 Kalimantan Barat. Selama tiga hari pelaksanaan, tim penugasan mendatangi keluarga siswa, melakukan koordinasi perihal alasan pengunduran diri, serta menginventarisasi dan memindahkan aset penunjang operasional sekolah. Pelaksanaan kegiatan ini berlangsung secara efisien dan terstruktur dengan memanfaatkan jam kerja efektif secara optimal demi mendukung akuntabilitas tata kelola sarana prasarana serta keberlanjutan program pengetasan kemiskinan berbasis pendidikan di wilayah tersebut.";

$tujuan_default = implode("\n", [
    "Melakukan home visit dan verifikasi alasan pengunduran diri siswa atas nama Juanda dan Arya Hidayatulloh.",
    "Memberikan konseling awal dan koordinasi dengan pihak keluarga terkait keberlanjutan pendidikan anak.",
    "Menginventarisasi seluruh daftar fisik aset milik SRT 03 Kalimantan Barat secara rinci dan terdata.",
    "Melakukan proses pengangkutan dan pengamanan aset SRT 03 Kalimantan Barat ke lokasi penyimpanan resmi.",
    "Menyusun berita acara penyerahan kembali sarana prasarana pendukung operasional sekolah.",
    "Menyusun rekomendasi tindak lanjut bagi Pusat Pendidikan, Pelatihan, dan Pengembangan Profesi Kesejahteraan Sosial."
]);

$petugas_default = [
    ["nama" => "AMIRUDIN, S.T., M.Pd", "nip" => "198104082010011015", "jabatan" => "Ketua Tim Pelaksana / Analis Kebijakan Muda"],
    ["nama" => "MUHAMMAD NUR RAHMAN, S.E", "nip" => "197802222025211025", "jabatan" => "Pengolah Data & Informasi"],
    ["nama" => "LALANG ATLETIKA, S.Pd., Gr", "nip" => "199903132025211056", "jabatan" => "Anggota Pelaksana"],
    ["nama" => "NOVIAN CANDRA KURNIAWAN, S.Pd., Gr", "nip" => "200111052025211020", "jabatan" => "Anggota Pelaksana"]
];

$hasil_default = '<p><b>Pelaksanaan Home Visit Siswa Mengundurkan Diri</b></p>'
    . '<p>Tim telah mendatangi rumah orang tua dari siswa a.n. Juanda dan Arya Hidayatulloh. Berdasarkan hasil wawancara lapangan, ditemukan faktor kendala keluarga yang menjadi pertimbangan utama pengunduran diri, dan data ini telah didokumentasikan dalam form evaluasi peserta.</p>'
    . '<p><b>Pendataan &amp; Inventarisasi Aset SRT 03 Kalimantan Barat</b></p>'
    . '<p>Proses penatausahaan dan inventarisasi aset telah selesai dilaksanakan secara menyeluruh. Seluruh barang inventaris dicatat kondisi fisiknya dan disesuaikan dengan kartu inventaris barang (KIB) yang berlaku.</p>'
    . '<p><b>Pengangkutan dan Pengamanan Aset</b></p>'
    . '<p>Aset SRT 03 Kalimantan Barat telah diangkut menggunakan armada transportasi yang aman dan ditempatkan pada gudang penyimpanan resmi dengan berita acara serah terima yang ditandatangani oleh saksi setempat.</p>';

$kesimpulan_default = '<p>Secara umum kegiatan pendataan, pendampingan home visit, serta pemindahan aset SRT 03 Kalimantan Barat telah terlaksana sesuai rencana kerja tanpa kendala berarti. Seluruh dokumen pertanggungjawaban fisik dan administrasi telah siap ditindaklanjuti.</p>';

// =========================================================================
// FUNGSI BANTU
// =========================================================================
function pj_post($key, $default)
{
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? $_POST[$key] : $default;
}

function pj_h($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function pj_tanggal_valid($value)
{
    $dt = DateTime::createFromFormat('!Y-m-d', (string)$value);
    return ($dt && $dt->format('Y-m-d') === $value) ? $dt : null;
}

function pj_format_tanggal(DateTime $dt)
{
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $dt->format('j') . ' ' . $bulan[(int)$dt->format('n')] . ' ' . $dt->format('Y');
}

function pj_format_rentang($mulai, $selesai)
{
    if (!$mulai) {
        return '';
    }
    if ($mulai == $selesai) {
        return pj_format_tanggal($mulai);
    }
    if ($mulai->format('Y-m') === $selesai->format('Y-m')) {
        return $mulai->format('j') . ' s.d ' . pj_format_tanggal($selesai);
    }
    return pj_format_tanggal($mulai) . ' s.d ' . pj_format_tanggal($selesai);
}

/*
 * Sanitasi HTML editor: hanya tag format dasar yang diloloskan, SEMUA atribut dibuang.
 * Wajib karena halaman ini dapat diakses publik.
 */
function pj_sanitize_node(DOMNode $node, $depth = 0)
{
    if ($node instanceof DOMText) {
        return htmlspecialchars($node->nodeValue, ENT_NOQUOTES, 'UTF-8');
    }
    if (!($node instanceof DOMElement) || $depth > 30) {
        return '';
    }
    $tag = strtolower($node->nodeName);
    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math', 'head', 'title'], true)) {
        return '';
    }

    $inner = '';
    foreach ($node->childNodes as $child) {
        $inner .= pj_sanitize_node($child, $depth + 1);
    }

    $map = [
        'b' => 'b', 'strong' => 'b', 'i' => 'i', 'em' => 'i', 'u' => 'u',
        'ul' => 'ul', 'ol' => 'ol', 'li' => 'li', 'p' => 'p', 'div' => 'div',
    ];
    if ($tag === 'br') {
        return '<br>';
    }
    if (isset($map[$tag])) {
        return '<' . $map[$tag] . '>' . $inner . '</' . $map[$tag] . '>';
    }
    return $inner;
}

function pj_sanitize_html($html)
{
    $html = trim(substr((string)$html, 0, 200000));
    if ($html === '') {
        return '';
    }
    if (!class_exists('DOMDocument')) {
        return nl2br(pj_h(strip_tags($html)));
    }
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $body = $dom->getElementsByTagName('body')->item(0);
    if (!$body) {
        return '';
    }
    $out = '';
    foreach ($body->childNodes as $child) {
        $out .= pj_sanitize_node($child);
    }
    // libxml menutup <p> sebelum daftar dan menyisakan paragraf kosong; buang.
    return str_replace('<p></p>', '', $out);
}

/* Paragraf yang seluruhnya tebal dianggap subjudul: tidak diberi indentasi baris pertama. */
function pj_tandai_subjudul($html)
{
    return preg_replace(
        '#<(p|div)>\s*<b>((?:(?!</b>).)*)</b>\s*(?:<br>)?\s*</\1>#s',
        '<$1 class="rich__heading"><b>$2</b></$1>',
        $html
    );
}

// =========================================================================
// PEMROSESAN DATA
// =========================================================================
$header_judul = pj_post('header_judul', $header_judul_default);
$header_instansi = $header_instansi_default;

$tgl_mulai = pj_tanggal_valid(pj_post('tanggal_mulai', $tanggal_mulai_default));
$tgl_selesai = pj_tanggal_valid(pj_post('tanggal_selesai', $tanggal_selesai_default));
if (!$tgl_mulai) {
    $tgl_mulai = $tgl_selesai;
}
// "satu" = kegiatan 1 hari (tanpa tanggal selesai), "lebih" = lebih dari 1 hari.
$durasi = pj_post('durasi', 'lebih') === 'satu' ? 'satu' : 'lebih';
if ($durasi === 'satu') {
    $tgl_selesai = null;
}
if ($tgl_mulai && (!$tgl_selesai || $tgl_selesai < $tgl_mulai)) {
    $tgl_selesai = clone $tgl_mulai;
}
$header_tanggal = pj_format_rentang($tgl_mulai, $tgl_selesai);

$dokumentasi_list = [];
if ($tgl_mulai) {
    $cursor = clone $tgl_mulai;
    while ($cursor <= $tgl_selesai && count($dokumentasi_list) < 31) {
        $dokumentasi_list[] = ['iso' => $cursor->format('Y-m-d'), 'label' => pj_format_tanggal($cursor)];
        $cursor->modify('+1 day');
    }
}

$surat_tugas = trim(pj_post('surat_tugas', $surat_tugas_default));
$dasar_list = $dasar_baku_list;
if ($surat_tugas !== '') {
    $dasar_list[] = $surat_tugas;
}

$waktu_tempat = pj_post('waktu_tempat', $waktu_tempat_default);
$tujuan_raw = pj_post('tujuan', $tujuan_default);
$tujuan_list = array_filter(array_map('trim', explode("\n", $tujuan_raw)), 'strlen');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $petugas_list = [];
    $namaList = isset($_POST['petugas_nama']) && is_array($_POST['petugas_nama']) ? $_POST['petugas_nama'] : [];
    foreach ($namaList as $i => $nama) {
        if (!is_string($nama) || trim($nama) === '') {
            continue;
        }
        $petugas_list[] = [
            'nama' => $nama,
            'nip' => (string)($_POST['petugas_nip'][$i] ?? '-'),
            'jabatan' => (string)($_POST['petugas_jabatan'][$i] ?? '-'),
        ];
    }
} else {
    $petugas_list = $petugas_default;
}
$petugas_form = $petugas_list ?: [['nama' => '', 'nip' => '', 'jabatan' => '']];

$hasil_html = pj_sanitize_html(pj_post('hasil_html', $hasil_default));
$kesimpulan_html = pj_sanitize_html(pj_post('kesimpulan_html', $kesimpulan_default));

$kepala_jabatan = pj_post('kepala_jabatan', "Kepala SRT 03 Kalimantan Barat,");
$kepala_nama = pj_post('kepala_nama', "AMIRUDIN, S.T., M.Pd");
$kepala_nip = pj_post('kepala_nip', "198104082010011015");


$kop_src = 'assets/images/Screenshot%202026-10-27%20230102.png';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && pj_post('aksi', '') === 'unduh') {
    require __DIR__ . '/../Reports/cetak_perjadin.php';
    exit;
}

$langkah = [
    1 => ['Identitas', 'Identitas Kegiatan'],
    2 => ['Dasar', 'Dasar Pelaksanaan - Surat Tugas'],
    3 => ['Waktu & Tujuan', 'Waktu, Tempat dan Tujuan Pelaksanaan'],
    4 => ['Petugas', 'Petugas Pelaksana'],
    5 => ['Hasil', 'Hasil Pelaksanaan dan Kesimpulan'],
    6 => ['Dokumentasi', 'Dokumentasi'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <title>Laporan Perjalanan Dinas</title>
    <link rel="icon" type="image/png" href="assets/images/favicon-64.png">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f1f5f9;
            color: #0f172a;
        }


        .main-container {
            display: flex;
            gap: 24px;
            padding: 24px;
            max-width: 880px;
            margin: 0 auto;
            height: 100vh;
        }

        .form-section {
            flex: 1 1 0;
            min-width: 0;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .wizard { display: flex; flex-direction: column; height: 100%; }

        /* ===== Progress bar navigation ===== */
        .progress { padding: 18px 16px 12px; border-bottom: 1px solid #e2e8f0; }
        .progress__steps {
            position: relative;
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .progress__track {
            position: absolute;
            top: 15px;
            left: 8.333%;
            right: 8.333%;
            height: 4px;
            border-radius: 4px;
            background: #e2e8f0;
        }
        .progress__fill { display: block; height: 100%; width: 0; border-radius: 4px; background: #1f6a99; transition: width .25s ease; }
        .progress__steps li { position: relative; z-index: 1; text-align: center; }
        .progress__btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            width: 100%;
            padding: 0;
            border: 0;
            background: none;
            cursor: pointer;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.25;
        }
        .progress__dot {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 3px solid #e2e8f0;
            background: #fff;
            font-size: 13px;
            font-weight: 700;
        }
        .progress__btn.is-done .progress__dot { background: #1f6a99; border-color: #1f6a99; color: #fff; }
        .progress__btn.is-active { color: #0f172a; }
        .progress__btn.is-active .progress__dot { border-color: #1f6a99; color: #1f6a99; box-shadow: 0 0 0 4px rgba(31, 106, 153,.15); }
        .progress__btn:focus-visible .progress__dot { outline: 3px solid #2563eb; outline-offset: 2px; }

        .wizard__body { flex: 1 1 auto; overflow-y: auto; padding: 20px 24px; }
        .step[hidden] { display: none; }
        .step__title { margin: 0 0 4px; font-size: 16px; }
        .step__count { margin: 0 0 16px; font-size: 12px; color: #64748b; }
        .wizard__error { margin: 0 0 14px; padding: 10px 12px; border-radius: 8px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 13px; }
        .wizard__footer { display: flex; justify-content: space-between; gap: 10px; padding: 14px 24px; border-top: 1px solid #e2e8f0; background: #f8fafc; }

        .form-group { margin-bottom: 14px; }
        .form-group label, .field-label { font-weight: 600; display: block; margin-bottom: 6px; font-size: 12px; color: #475569; }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font: inherit;
            font-size: 13px;
            background: #ffffff;
        }
        .hint { margin: 6px 0 0; font-size: 12px; color: #64748b; }
        .date-range { display: flex; align-items: center; gap: 8px; }
        .date-range input[type="date"] { flex: 1 1 0; min-width: 0; }
        .date-range__sep { font-size: 12px; color: #64748b; }
        .date-range__end { display: flex; flex: 1 1 0; min-width: 0; align-items: center; gap: 8px; }
        .date-range__end[hidden] { display: none; }
        .choices { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
        .form-group .choice { display: flex; align-items: center; gap: 8px; margin: 0; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer; font-size: 13px; color: #0f172a; }
        .form-group .choice input { width: auto; margin: 0; accent-color: #1f6a99; }
        .form-group .choice:focus-within { border-color: #1f6a99; }

        /* ===== Pop-up pratinjau ===== */
        .modal { position: fixed; inset: 0; z-index: 50; display: flex; align-items: center; justify-content: center; padding: 24px; background: rgba(15,23,42,0.7); }
        .modal[hidden] { display: none; }
        .modal__dialog { display: flex; flex-direction: column; width: 100%; max-width: 900px; height: 100%; background: #fff; border-radius: 12px; overflow: hidden; }
        .modal__header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 12px 18px; border-bottom: 1px solid #e2e8f0; }
        .modal__header h2 { margin: 0; font-size: 16px; }
        .modal__actions { display: flex; align-items: center; gap: 8px; }
        .modal__close { display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; padding: 0; border: 0; border-radius: 8px; background: none; color: #64748b; cursor: pointer; }
        .modal__close:hover { background: #f1f5f9; color: #0f172a; }
        body.has-modal { overflow: hidden; }

        .dasar-list { margin: 0 0 16px; padding: 12px 12px 12px 32px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12px; color: #475569; line-height: 1.5; }

        .box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 12px;
        }
        .box__header { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px; font-weight: 700; font-size: 12px; color: #1f6a99; }
        .box .form-group:last-child { margin-bottom: 0; }

        .btn { border: 0; border-radius: 8px; padding: 10px 18px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn:disabled { opacity: .45; cursor: not-allowed; }
        .btn-primary { background: #1f6a99; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #0f172a; }
        .btn-add { background: #1f6a99; color: white; width: 100%; font-size: 12px; }

        /* ===== Petugas: kartu lipat (collapse) ===== */
        .petugas { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 10px; overflow: hidden; }
        .petugas__header { display: flex; align-items: center; gap: 4px; padding-right: 8px; }
        .petugas__toggle { display: flex; flex: 1 1 auto; align-items: center; gap: 10px; min-width: 0; min-height: 46px; padding: 8px 12px; border: 0; background: none; text-align: left; font: inherit; cursor: pointer; }
        .petugas__toggle:hover { background: #f1f5f9; }
        .petugas__toggle:focus-visible, .petugas__remove:focus-visible { outline: 2px solid #2563eb; outline-offset: -2px; }
        .petugas__chevron { flex: 0 0 auto; width: 8px; height: 8px; border-right: 2px solid #64748b; border-bottom: 2px solid #64748b; transform: rotate(-45deg); transition: transform .15s ease; }
        .petugas__toggle[aria-expanded="true"] .petugas__chevron { transform: rotate(45deg); }
        .petugas__label { flex: 0 0 auto; font-size: 12px; font-weight: 700; color: #1f6a99; }
        .petugas__name { min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; font-size: 13px; color: #334155; }
        .petugas__remove { flex: 0 0 auto; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; padding: 0; border: 0; border-radius: 6px; background: none; color: #94a3b8; cursor: pointer; }
        .petugas__remove:hover { background: #fee2e2; color: #dc2626; }
        .petugas__body { padding: 12px; border-top: 1px solid #e2e8f0; }
        .petugas__body[hidden] { display: none; }
        .petugas__body .form-group:last-child { margin-bottom: 0; }
        .petugas__body label input { display: block; margin-top: 6px; font-weight: 400; color: #0f172a; }

        /* ===== Editor teks ala Word ===== */
        .editor { border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; margin-bottom: 18px; background: #fff; }
        .editor__toolbar { display: flex; flex-wrap: wrap; gap: 4px; padding: 6px; background: #f1f5f9; border-bottom: 1px solid #cbd5e1; }
        .editor__btn { min-width: 34px; height: 32px; padding: 0 8px; border: 1px solid transparent; border-radius: 5px; background: transparent; cursor: pointer; font-size: 14px; color: #0f172a; }
        .editor__btn:hover { background: #e2e8f0; }
        .editor__btn.is-on { background: #e3f2fc; border-color: #1f6a99; }
        .editor__sep { width: 1px; margin: 4px 4px; background: #cbd5e1; }
        .editor__area { min-height: 180px; max-height: 420px; overflow-y: auto; padding: 12px 14px; font-family: 'Times New Roman', Times, serif; font-size: 15px; line-height: 1.6; outline: none; }
        .editor__area:focus { box-shadow: inset 0 0 0 2px rgba(31, 106, 153,.35); }
        .editor__area p { margin: 0 0 8px; }
        .editor__area ul, .editor__area ol { margin: 0 0 8px; padding-left: 26px; }

        /* ===== Dokumentasi ===== */
        .thumbs { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 8px; margin-top: 10px; }
        .thumb { position: relative; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; }
        .thumb img { display: block; width: 100%; height: 90px; object-fit: contain; border-radius: 6px; }
        .thumb button { position: absolute; top: 4px; right: 4px; width: 24px; height: 24px; border: 0; border-radius: 50%; background: #ef4444; color: #fff; cursor: pointer; font-size: 15px; line-height: 1; }

        /* Kanvas dokumen */
        .preview-section {
            position: relative;
            flex: 1 1 auto;
            min-width: 0;
            min-height: 0;
            overflow: auto;
            padding: 24px 16px 40px;
            background: #e5e7eb;
            -webkit-overflow-scrolling: touch;
        }
        .preview-stack { display: flex; flex-direction: column; align-items: stretch; gap: 32px; width: fit-content; min-width: 100%; }

        /* Lembar Kertas Dokumen */
        .paper {
            background: #fff;
            width: 210mm;
            max-width: 210mm;
            flex: 0 0 auto;
            min-height: 297mm;
            padding: 15mm 20mm 20mm 20mm;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.65;
            color: #111827;
            height: fit-content;
            margin: 0 auto;
            overflow-wrap: break-word;
        }
        .letterhead { width: 100%; margin-bottom: 12px; }
        .letterhead__image { display: block; width: 100%; height: auto; }
        .report-header { margin-bottom: 20px; text-align: center; background: #d7d7d7; }
        .report-header__top { padding: 18px 24px 22px 24px; }
        .report-header__title { font-weight: bold; font-size: 11pt; line-height: 1.35; white-space: pre-line; text-transform: uppercase; margin-bottom: 18px; color: #000; }
        .report-header__date { font-weight: bold; font-size: 11pt; color: #000; }
        .report-header__instansi { font-size: 11pt; line-height: 1.35; white-space: pre-line; color: #000; font-weight: bold; padding: 10px 24px 8px 24px; background: #c8c8c8; }
        .doc-intro { margin-bottom: 14px; padding-bottom: 10px; font-weight: bold; }
        .doc-section + .doc-section { margin-top: 12px; padding-top: 10px; }
        .sec-title { display: flex; align-items: flex-start; gap: 8px; font-weight: bold; margin: 0 0 6px 0; line-height: 1.35; }
        .sec-title__number { flex: 0 0 auto; min-width: 28px; }
        .sec-title__text { flex: 1 1 auto; letter-spacing: 0.01em; }
        .sec-lead { margin-bottom: 5px; }
        .sec-body { margin-left: 36px; max-width: calc(100% - 36px); }
        .sec-list { margin-top: 0; margin-left: 36px; padding-left: 24px; max-width: calc(100% - 36px); }
        .sec-list li { text-align: justify; margin-bottom: 4px; }
        .sec-table-wrap { margin-left: 36px; width: calc(100% - 36px); }
        p.doc-p { text-align: justify; text-indent: 24px; margin-top: 4px; margin-bottom: 10px; white-space: pre-line; }
        p.doc-no-indent { text-indent: 0 !important; white-space: normal; }

        /* Isi editor pada dokumen */
        .rich { text-align: justify; text-indent: 24px; }
        .rich p { margin: 4px 0 8px; }
        .rich div { margin: 0; }
        .rich ul { list-style: disc; }
        .rich ol { list-style: decimal; }
        .rich ul, .rich ol { margin: 4px 0 8px; padding-left: 24px; }
        .rich li { margin-bottom: 2px; }
        .rich ul, .rich ol, .rich li, .rich li p, .rich li div, .rich .rich__heading { text-indent: 0; }

        table.tbl-petugas { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 6px 0 0 0; }
        table.tbl-petugas th, table.tbl-petugas td { border: 1px solid #6b7280; padding: 0; font-size: 10pt; }
        table.tbl-petugas td { height: 1.1cm; }
        table.tbl-petugas th { background-color: #eceff3; text-align: center; font-weight: bold; letter-spacing: 0.03em; }
        .tbl-petugas__nama, .tbl-petugas__jabatan { overflow-wrap: break-word; word-break: break-word; padding: 6px 8px !important; vertical-align: middle; }

        .tbl-lampiran { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .tbl-lampiran th, .tbl-lampiran td { border: 1px solid #6b7280; font-size: 10pt; }
        .tbl-lampiran th { padding: 4px 6px; text-align: center; font-weight: bold; background: #eceff3; }
        .tbl-lampiran td { padding: 8px 10px; vertical-align: top; }
        .tbl-lampiran__tanggal { width: 28%; white-space: nowrap; }
        .lampiran-gallery { display: flex; flex-wrap: wrap; gap: 8px; }
        .lampiran-gallery__item { width: calc(50% - 4px); break-inside: avoid; page-break-inside: avoid; }
        .lampiran-gallery__image { display: block; width: 100%; height: 45mm; object-fit: contain; border: 1px solid #cbd5e1; }
        .lampiran-gallery__empty { font-style: italic; color: #64748b; }
        .paper--lampiran { page-break-before: always; }
        .lampiran-title { font-weight: bold; text-align: center; margin: 0 0 12px 0; text-transform: uppercase; }

        .signature-table { width: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 22px; padding-top: 12px; page-break-inside: avoid; }
        .signature-table td { vertical-align: top; width: 50%; font-size: 11pt; line-height: 1.25; overflow-wrap: break-word; word-break: break-word; }
        .signature-table__left { padding-right: 15px; padding-left: 36px; }
        .signature-table__right { padding-left: 15px; }
        .signature-head { min-height: 40px; }
        .signature-space { height: 54px; }
        .sign-block { margin-bottom: 10px; page-break-inside: avoid; }
        .sign-block:last-child { margin-bottom: 0; }
        .sign-name { font-weight: bold; display: block; }
        .sign-nip { margin-top: 2px; display: block; }

        @media (max-width: 900px) {
            body { background: #f8fafc; }
            .main-container { display: block; height: auto; padding: 0; }
            .form-section { height: 100dvh; min-height: 420px; border-radius: 0; box-shadow: none; }
            .modal { padding: 0; }
            .modal__dialog { border-radius: 0; }
            /* Pratinjau muncul dari bawah. */
            .modal:not([hidden]) .modal__dialog { animation: naik-dari-bawah .34s cubic-bezier(.32,.72,0,1); }
            @keyframes naik-dari-bawah { from { transform: translate3d(0, 100%, 0); } to { transform: translate3d(0, 0, 0); } }
            @media (prefers-reduced-motion: reduce) { .modal:not([hidden]) .modal__dialog { animation: none; } }
            .btn { min-height: 44px; font-size: 12px; }
            .progress__btn { min-height: 44px; }
            .editor__toolbar { gap: 2px; }
            .editor__btn { height: 40px; min-width: 34px; padding: 0 6px; }
            .editor__sep { display: none; }
            .petugas__remove, .modal__close { width: 44px; height: 44px; }
            .progress { padding: 12px 6px 8px; }
            .progress__btn span:last-child { display: none; }
            .wizard__body { padding: 16px 14px; }
            .wizard__footer { padding: 10px 14px; }
            .preview-section { padding: 12px 0 24px; }
            .preview-stack { width: 100%; min-width: 0; align-items: center; }
            .paper { max-width: none; zoom: 0.46; margin: 0 auto 12px; }
            .form-group input, .form-group textarea, .editor__area { font-size: 14px; }
            @supports (-webkit-touch-callout: none) { .form-group input, .form-group textarea, .petugas__body input, .editor__area { font-size: 16px !important; } }
            .step__title, .modal__header h2 { font-size: 14px; }
            .step__count, .hint, .field-label, .form-group label, .box__header, .petugas__label, .dasar-list { font-size: 11px; }
            .form-group .choice, .petugas__name, .editor__btn { font-size: 12px; }
            .petugas__body label input { font-size: 14px; }
            .date-range { flex-wrap: wrap; }
            .date-range input[type="date"] { min-width: 140px; }
        }

        @media print {
            body { padding: 0; background: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .main-container, .modal__header { display: none !important; }
            body.has-modal { overflow: visible; }
            .modal, .modal[hidden] { display: block !important; position: static; padding: 0; background: none; }
            .modal__dialog { display: block; max-width: none; height: auto; border-radius: 0; overflow: visible; }
            .preview-section { background: none; padding: 0; overflow: visible; }
            .preview-stack { display: block; width: auto; min-width: 0; }
            /* margin @page (15/20/20/20) menggantikan padding .paper di layar */
            .paper { zoom: 1; width: auto; max-width: none; min-height: 0; padding: 0; margin: 0; }
            .paper + .paper { page-break-before: always; }
            @page { size: A4; margin: 15mm 20mm 20mm 20mm; }
        }
    </style>
</head>
<body>

<div class="main-container">

    <div class="form-section">
        <form action="" method="POST" id="laporanForm" class="wizard" novalidate>

            <nav class="progress" aria-label="Langkah pengisian laporan">
                <ol class="progress__steps">
                    <li class="progress__track" aria-hidden="true" role="presentation" style="position:absolute;"><span class="progress__fill" id="progressFill"></span></li>
                    <?php foreach ($langkah as $no => $info): ?>
                    <li>
                        <button type="button" class="progress__btn" data-goto="<?= $no ?>" title="<?= pj_h($info[1]) ?>" aria-label="Langkah <?= $no ?>: <?= pj_h($info[1]) ?>">
                            <span class="progress__dot"><?= $no ?></span>
                            <span><?= pj_h($info[0]) ?></span>
                        </button>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <div class="wizard__body" id="wizardBody">
                <div class="wizard__error" id="wizardError" role="alert" hidden></div>

                <!-- (1) IDENTITAS KEGIATAN -->
                <section class="step" data-step="1">
                    <h2 class="step__title"><?= pj_h($langkah[1][1]) ?></h2>
                    <p class="step__count">Langkah 1 dari 6</p>
                    <div class="form-group">
                        <label for="headerJudul">Nama Kegiatan (judul laporan)</label>
                        <textarea name="header_judul" id="headerJudul" rows="5"><?= pj_h($header_judul) ?></textarea>
                    </div>
                    <div class="form-group">
                        <span class="field-label" id="labelDurasi">Lama Kegiatan</span>
                        <div class="choices" role="radiogroup" aria-labelledby="labelDurasi">
                            <label class="choice"><input type="radio" name="durasi" value="satu"<?= $durasi === 'satu' ? ' checked' : '' ?>><span>1 hari saja</span></label>
                            <label class="choice"><input type="radio" name="durasi" value="lebih"<?= $durasi === 'lebih' ? ' checked' : '' ?>><span>Lebih dari 1 hari</span></label>
                        </div>
                        <span class="field-label">Tanggal Pelaksanaan</span>
                        <div class="date-range">
                            <input type="date" name="tanggal_mulai" id="tanggalMulai" value="<?= $tgl_mulai ? $tgl_mulai->format('Y-m-d') : '' ?>" aria-label="Tanggal pelaksanaan">
                            <span class="date-range__end" id="rentangSelesai"<?= $durasi === 'satu' ? ' hidden' : '' ?>>
                                <span class="date-range__sep">s.d</span>
                                <input type="date" name="tanggal_selesai" id="tanggalSelesai" value="<?= $tgl_selesai ? $tgl_selesai->format('Y-m-d') : '' ?>" aria-label="Sampai dengan tanggal"<?= $durasi === 'satu' ? ' disabled' : '' ?>>
                            </span>
                        </div>
                        <p class="hint" id="tanggalTeks"><?= pj_h($header_tanggal) ?></p>
                    </div>
                </section>

                <!-- (2) DASAR PELAKSANAAN -->
                <section class="step" data-step="2" hidden>
                    <h2 class="step__title"><?= pj_h($langkah[2][1]) ?></h2>
                    <p class="step__count">Langkah 2 dari 6</p>
                    <span class="field-label">Dasar hukum baku (otomatis masuk laporan)</span>
                    <ol class="dasar-list">
                        <?php foreach ($dasar_baku_list as $item): ?><li><?= pj_h($item) ?></li><?php endforeach; ?>
                    </ol>
                    <div class="form-group">
                        <label for="suratTugas">Surat Tugas</label>
                        <textarea name="surat_tugas" id="suratTugas" rows="3"><?= pj_h($surat_tugas) ?></textarea>
                    </div>
                </section>

                <!-- (3) WAKTU, TEMPAT, TUJUAN -->
                <section class="step" data-step="3" hidden>
                    <h2 class="step__title"><?= pj_h($langkah[3][1]) ?></h2>
                    <p class="step__count">Langkah 3 dari 6</p>
                    <div class="form-group">
                        <label for="waktuTempat">Waktu dan Tempat Pelaksanaan</label>
                        <textarea name="waktu_tempat" id="waktuTempat" rows="8"><?= pj_h($waktu_tempat) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="tujuan">Tujuan Pelaksanaan</label>
                        <textarea name="tujuan" id="tujuan" rows="8"><?= pj_h($tujuan_raw) ?></textarea>
                        <p class="hint">Satu baris = satu butir tujuan.</p>
                    </div>
                </section>

                <!-- (4) PETUGAS -->
                <section class="step" data-step="4" hidden>
                    <h2 class="step__title"><?= pj_h($langkah[4][1]) ?></h2>
                    <p class="step__count">Langkah 4 dari 6</p>
                    <div id="petugasContainer">
                        <?php foreach ($petugas_form as $i => $p):
                            $terbuka = trim($p['nama']) === ''; /* kartu kosong langsung terbuka */
                        ?>
                        <div class="petugas" data-petugas>
                            <div class="petugas__header">
                                <button type="button" class="petugas__toggle" data-petugas-toggle aria-expanded="<?= $terbuka ? 'true' : 'false' ?>" aria-controls="petugasBody<?= (int)$i ?>">
                                    <span class="petugas__chevron" aria-hidden="true"></span>
                                    <span class="petugas__label">Petugas #<span data-petugas-index><?= (int)$i + 1 ?></span></span>
                                    <span class="petugas__name" data-petugas-name><?= pj_h($p['nama']) ?></span>
                                </button>
                                <button type="button" class="petugas__remove" data-petugas-remove title="Hapus petugas" aria-label="Hapus petugas">
                                    <svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M2 2l10 10M12 2L2 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                </button>
                            </div>
                            <div class="petugas__body" id="petugasBody<?= (int)$i ?>"<?= $terbuka ? '' : ' hidden' ?>>
                                <div class="form-group"><label>Nama dan Gelar<input type="text" name="petugas_nama[]" value="<?= pj_h($p['nama']) ?>"></label></div>
                                <div class="form-group"><label>NIP<input type="text" name="petugas_nip[]" value="<?= pj_h($p['nip']) ?>"></label></div>
                                <div class="form-group"><label>Jabatan<input type="text" name="petugas_jabatan[]" value="<?= pj_h($p['jabatan']) ?>"></label></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-add" id="addPetugasBtn">+ Tambah Petugas</button>

                    <div class="box" style="margin-top:18px;">
                        <div class="box__header"><span>Pejabat yang Mengetahui (tanda tangan)</span></div>
                        <div class="form-group"><label for="kepalaJabatan">Jabatan</label><input type="text" name="kepala_jabatan" id="kepalaJabatan" value="<?= pj_h($kepala_jabatan) ?>"></div>
                        <div class="form-group"><label for="kepalaNama">Nama</label><input type="text" name="kepala_nama" id="kepalaNama" value="<?= pj_h($kepala_nama) ?>"></div>
                        <div class="form-group"><label for="kepalaNip">NIP</label><input type="text" name="kepala_nip" id="kepalaNip" value="<?= pj_h($kepala_nip) ?>"></div>
                    </div>
                </section>

                <!-- (5) HASIL & KESIMPULAN -->
                <section class="step" data-step="5" hidden>
                    <h2 class="step__title"><?= pj_h($langkah[5][1]) ?></h2>
                    <p class="step__count">Langkah 5 dari 6</p>
                    <?php
                    $editors = [
                        ['hasil_html', 'Hasil Pelaksanaan Kegiatan', $hasil_html],
                        ['kesimpulan_html', 'Kesimpulan', $kesimpulan_html],
                    ];
                    foreach ($editors as $ed): ?>
                    <span class="field-label" id="label_<?= $ed[0] ?>"><?= pj_h($ed[1]) ?></span>
                    <div class="editor" data-editor>
                        <div class="editor__toolbar" role="toolbar" aria-label="Format teks <?= pj_h($ed[1]) ?>">
                            <button type="button" class="editor__btn" data-cmd="bold" title="Tebal (Ctrl+B)" aria-label="Tebal"><b>B</b></button>
                            <button type="button" class="editor__btn" data-cmd="italic" title="Miring (Ctrl+I)" aria-label="Miring"><i>I</i></button>
                            <button type="button" class="editor__btn" data-cmd="underline" title="Garis bawah (Ctrl+U)" aria-label="Garis bawah"><u>U</u></button>
                            <span class="editor__sep" aria-hidden="true"></span>
                            <button type="button" class="editor__btn" data-cmd="insertUnorderedList" title="Daftar bullet" aria-label="Daftar bullet">&bull; Bullet</button>
                            <button type="button" class="editor__btn" data-cmd="insertOrderedList" title="Daftar bernomor" aria-label="Daftar bernomor">1. Nomor</button>
                            <span class="editor__sep" aria-hidden="true"></span>
                            <button type="button" class="editor__btn" data-cmd="undo" title="Urungkan (Ctrl+Z)" aria-label="Urungkan">&#8630;</button>
                            <button type="button" class="editor__btn" data-cmd="redo" title="Ulangi (Ctrl+Y)" aria-label="Ulangi">&#8631;</button>
                        </div>
                        <div class="editor__area" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="label_<?= $ed[0] ?>"><?= $ed[2] /* sudah disanitasi */ ?></div>
                        <input type="hidden" name="<?= $ed[0] ?>" value="<?= pj_h($ed[2]) ?>">
                    </div>
                    <?php endforeach; ?>
                </section>

                <!-- (6) DOKUMENTASI (baris mengikuti Tanggal Pelaksanaan) -->
                <section class="step" data-step="6" hidden>
                    <h2 class="step__title"><?= pj_h($langkah[6][1]) ?></h2>
                    <p class="step__count">Langkah 6 dari 6</p>
                    <p class="hint" style="margin:0 0 14px;">Kolom unggah dibuat otomatis sesuai Tanggal Pelaksanaan pada langkah 1. Foto hanya diproses di perangkat Anda dan hilang bila halaman dimuat ulang.</p>
                    <div id="dokumentasiContainer"></div>
                </section>
            </div>

            <div class="wizard__footer">
                <button type="button" class="btn btn-secondary" id="prevBtn">&larr; Sebelumnya</button>
                <button type="button" class="btn btn-primary" id="nextBtn">Selanjutnya &rarr;</button>
            </div>
        </form>
    </div>

</div>

<!-- PRATINJAU DOKUMEN (pop-up pada langkah terakhir) -->
<div class="modal" id="previewModal" role="dialog" aria-modal="true" aria-labelledby="previewTitle" hidden>
    <div class="modal__dialog">
        <div class="modal__header">
            <h2 id="previewTitle">Pratinjau Laporan</h2>
            <div class="modal__actions">
                <button type="button" class="btn btn-primary" id="downloadBtn">Unduh Laporan</button>
                <button type="button" class="modal__close" id="closePreviewBtn" title="Tutup" aria-label="Tutup pratinjau">
                    <svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M2 2l10 10M12 2L2 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                </button>
            </div>
        </div>
    <div class="preview-section">
        <div class="preview-stack" id="previewStack">
        <?php require __DIR__ . '/../Views/partial/perjadin_dokumen.php'; ?>
        </div>
    </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var TOTAL = 6;
    var MAKS_HARI = 31;
    var BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

    var form = document.getElementById('laporanForm');
    var body = document.getElementById('wizardBody');
    var errorBox = document.getElementById('wizardError');
    var prevBtn = document.getElementById('prevBtn');
    var nextBtn = document.getElementById('nextBtn');
    var mulaiEl = document.getElementById('tanggalMulai');
    var selesaiEl = document.getElementById('tanggalSelesai');
    var rentangEl = document.getElementById('rentangSelesai');
    var modal = document.getElementById('previewModal');
    var downloadBtn = document.getElementById('downloadBtn');
    var current = 1;
    var foto = {}; /* { 'YYYY-MM-DD': [ {nama, src} ] } */

    /* ---------- Navigasi langkah ---------- */
    function showError(msg) {
        errorBox.textContent = msg || '';
        errorBox.hidden = !msg;
        if (msg) body.scrollTop = 0;
    }

    function validate(step) {
        if (step === 1) {
            if (!document.getElementById('headerJudul').value.trim()) return 'Nama kegiatan wajib diisi.';
            if (!mulaiEl.value) return 'Tanggal pelaksanaan wajib diisi.';
            if (!satuHari()) {
                if (!selesaiEl.value) return 'Tanggal "sampai dengan" wajib diisi.';
                if (selesaiEl.value <= mulaiEl.value) return 'Tanggal "sampai dengan" harus setelah tanggal mulai.';
            }
        }
        if (step === 4) {
            var ada = Array.prototype.some.call(form.querySelectorAll('[name="petugas_nama[]"]'), function (i) { return i.value.trim() !== ''; });
            if (!ada) return 'Isi minimal satu nama petugas pelaksana.';
        }
        return '';
    }

    function goTo(step) {
        step = Math.min(TOTAL, Math.max(1, step));
        /* Maju hanya boleh bila langkah-langkah yang dilewati sudah valid. */
        var target = step;
        var pesan = '';
        for (var s = current; s < step; s++) {
            pesan = validate(s);
            if (pesan) { target = s; break; }
        }
        current = target;
        form.querySelectorAll('[data-step]').forEach(function (sec) {
            sec.hidden = Number(sec.getAttribute('data-step')) !== current;
        });
        form.querySelectorAll('[data-goto]').forEach(function (btn) {
            var n = Number(btn.getAttribute('data-goto'));
            btn.classList.toggle('is-active', n === current);
            btn.classList.toggle('is-done', n < current);
            btn.querySelector('.progress__dot').textContent = n < current ? '✓' : n;
            if (n === current) btn.setAttribute('aria-current', 'step');
            else btn.removeAttribute('aria-current');
        });
        document.getElementById('progressFill').style.width = ((current - 1) / (TOTAL - 1) * 100) + '%';
        prevBtn.disabled = current === 1;
        nextBtn.textContent = current === TOTAL ? 'Lihat Pratinjau' : 'Selanjutnya →';
        body.scrollTop = 0;
        showError(pesan);
        if (current === 6) renderDokumentasi();
    }

    form.querySelectorAll('[data-goto]').forEach(function (btn) {
        btn.addEventListener('click', function () { goTo(Number(btn.getAttribute('data-goto'))); });
    });
    prevBtn.addEventListener('click', function () { goTo(current - 1); });
    nextBtn.addEventListener('click', function () {
        if (current < TOTAL) { goTo(current + 1); return; }
        /* Periksa ulang isian wajib sebelum membuka pratinjau. */
        var wajib = [1, 4];
        for (var i = 0; i < wajib.length; i++) {
            var pesan = validate(wajib[i]);
            if (pesan) { goTo(wajib[i]); showError(pesan); return; }
        }
        openPreview();
    });

    /* ---------- Tanggal ---------- */
    function parseISO(v) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || '');
        return m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])) : null;
    }
    function toISO(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function formatID(d) { return d.getDate() + ' ' + BULAN[d.getMonth()] + ' ' + d.getFullYear(); }

    function satuHari() {
        return form.querySelector('[name="durasi"]:checked').value === 'satu';
    }
    function tanggalAkhir() { return (!satuHari() && selesaiEl.value) || mulaiEl.value; }

    function daftarTanggal() {
        var a = parseISO(mulaiEl.value);
        var b = parseISO(tanggalAkhir());
        var out = [];
        if (!a || !b) return out;
        for (var d = new Date(a.getTime()); d <= b && out.length < MAKS_HARI; d.setDate(d.getDate() + 1)) {
            out.push(new Date(d.getTime()));
        }
        return out;
    }

    function syncTanggal(sumber) {
        if (!satuHari() && mulaiEl.value && selesaiEl.value && selesaiEl.value < mulaiEl.value) {
            if (sumber === selesaiEl) mulaiEl.value = selesaiEl.value;
            else selesaiEl.value = mulaiEl.value;
        }
        var list = daftarTanggal();
        var teks = '';
        if (list.length) {
            var a = list[0];
            var b = parseISO(tanggalAkhir());
            if (toISO(a) === toISO(b)) teks = formatID(a);
            else if (a.getMonth() === b.getMonth() && a.getFullYear() === b.getFullYear()) teks = a.getDate() + ' s.d ' + formatID(b);
            else teks = formatID(a) + ' s.d ' + formatID(b);
            if (list.length === MAKS_HARI && toISO(list[list.length - 1]) < toISO(b)) {
                teks += ' (dokumentasi dibatasi ' + MAKS_HARI + ' hari)';
            }
        }
        document.getElementById('tanggalTeks').textContent = teks;
        renderDokumentasi();
    }
    mulaiEl.addEventListener('change', function () { syncTanggal(mulaiEl); });
    selesaiEl.addEventListener('change', function () { syncTanggal(selesaiEl); });
    form.querySelectorAll('[name="durasi"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            rentangEl.hidden = satuHari();
            selesaiEl.disabled = satuHari();
            showError('');
            syncTanggal(radio);
            schedulePreview();
        });
    });

    /* ---------- Petugas ---------- */
    var petugasContainer = document.getElementById('petugasContainer');
    var petugasSeq = petugasContainer.querySelectorAll('[data-petugas]').length;
    function updatePetugas() {
        var boxes = petugasContainer.querySelectorAll('[data-petugas]');
        boxes.forEach(function (box, i) {
            box.querySelector('[data-petugas-index]').textContent = i + 1;
            box.querySelector('[data-petugas-remove]').style.display = boxes.length > 1 ? '' : 'none';
        });
    }
    function bukaPetugas(box, buka) {
        box.querySelector('[data-petugas-toggle]').setAttribute('aria-expanded', buka ? 'true' : 'false');
        box.querySelector('.petugas__body').hidden = !buka;
    }
    document.getElementById('addPetugasBtn').addEventListener('click', function () {
        petugasContainer.querySelectorAll('[data-petugas]').forEach(function (b) { bukaPetugas(b, false); });
        var box = petugasContainer.querySelector('[data-petugas]').cloneNode(true);
        box.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        box.querySelector('[data-petugas-name]').textContent = '';
        var id = 'petugasBody' + (petugasSeq++);
        box.querySelector('.petugas__body').id = id;
        box.querySelector('[data-petugas-toggle]').setAttribute('aria-controls', id);
        petugasContainer.appendChild(box);
        bukaPetugas(box, true);
        updatePetugas();
        box.querySelector('input').focus();
    });
    petugasContainer.addEventListener('click', function (e) {
        var hapus = e.target.closest('[data-petugas-remove]');
        if (hapus) {
            hapus.closest('[data-petugas]').remove();
            updatePetugas();
            schedulePreview();
            return;
        }
        var toggle = e.target.closest('[data-petugas-toggle]');
        if (toggle) {
            bukaPetugas(toggle.closest('[data-petugas]'), toggle.getAttribute('aria-expanded') !== 'true');
        }
    });
    /* Judul kartu mengikuti nama yang diketik. */
    petugasContainer.addEventListener('input', function (e) {
        if (e.target.name === 'petugas_nama[]') {
            e.target.closest('[data-petugas]').querySelector('[data-petugas-name]').textContent = e.target.value;
        }
    });

    /* ---------- Editor teks ---------- */
    var TAG_MAP = { B: 'b', STRONG: 'b', I: 'i', EM: 'i', U: 'u', UL: 'ul', OL: 'ol', LI: 'li', P: 'p', DIV: 'div', BR: 'br', H1: 'p', H2: 'p', H3: 'p', H4: 'p' };

    /* Bersihkan tempelan (mis. dari Word) menjadi tag format dasar saja. */
    function cleanNode(node) {
        var frag = document.createDocumentFragment();
        node.childNodes.forEach(function (child) {
            if (child.nodeType === 3) {
                frag.appendChild(document.createTextNode(child.nodeValue.replace(/[\r\n]+/g, ' ')));
                return;
            }
            if (child.nodeType !== 1 || /^(SCRIPT|STYLE|META|LINK|TITLE|XML)$/.test(child.tagName)) return;
            var inner = cleanNode(child);
            var st = child.style || {};
            var wraps = [];
            if (/^(bold|[6-9]00)$/.test(st.fontWeight) && !/^(B|STRONG)$/.test(child.tagName)) wraps.push('b');
            if (st.fontStyle === 'italic' && !/^(I|EM)$/.test(child.tagName)) wraps.push('i');
            if (/underline/.test(st.textDecoration || st.textDecorationLine || '') && child.tagName !== 'U') wraps.push('u');
            wraps.forEach(function (w) { var el = document.createElement(w); el.appendChild(inner); inner = el; });
            var tag = TAG_MAP[child.tagName];
            /* Google Docs membungkus tempelan dengan <b style="font-weight:normal">. */
            if (tag === 'b' && st.fontWeight === 'normal') tag = null;
            if (tag) {
                var out = document.createElement(tag);
                if (tag !== 'br') out.appendChild(inner);
                frag.appendChild(out);
            } else {
                frag.appendChild(inner);
            }
        });
        return frag;
    }

    var editors = [];
    form.querySelectorAll('[data-editor]').forEach(function (wrap) {
        var area = wrap.querySelector('.editor__area');
        var input = wrap.querySelector('input[type="hidden"]');
        var buttons = wrap.querySelectorAll('[data-cmd]');

        function sync() { input.value = area.textContent.trim() === '' && !area.querySelector('li') ? '' : area.innerHTML; }
        function refreshState() {
            buttons.forEach(function (b) {
                var cmd = b.getAttribute('data-cmd');
                if (cmd === 'undo' || cmd === 'redo') return;
                var on = false;
                if (area.contains(document.activeElement) || area === document.activeElement) {
                    try { on = document.queryCommandState(cmd); } catch (e) {}
                }
                b.classList.toggle('is-on', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        }

        buttons.forEach(function (b) {
            /* mousedown dicegah agar seleksi teks tidak hilang. */
            b.addEventListener('mousedown', function (e) { e.preventDefault(); });
            b.addEventListener('click', function () {
                area.focus();
                document.execCommand('styleWithCSS', false, false);
                document.execCommand(b.getAttribute('data-cmd'), false, null);
                sync();
                refreshState();
                schedulePreview();
            });
        });
        area.addEventListener('focus', function () { document.execCommand('defaultParagraphSeparator', false, 'p'); });
        area.addEventListener('input', function () { sync(); schedulePreview(); });
        area.addEventListener('keyup', refreshState);
        area.addEventListener('mouseup', refreshState);
        area.addEventListener('paste', function (e) {
            var data = e.clipboardData;
            if (!data) return;
            e.preventDefault();
            var html = data.getData('text/html');
            if (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var holder = document.createElement('div');
                holder.appendChild(cleanNode(doc.body));
                document.execCommand('insertHTML', false, holder.innerHTML);
            } else {
                document.execCommand('insertText', false, data.getData('text/plain'));
            }
        });
        editors.push({ sync: sync });
    });

    /* ---------- Dokumentasi ---------- */
    var dokContainer = document.getElementById('dokumentasiContainer');

    function renderDokumentasi() {
        dokContainer.innerHTML = '';
        var list = daftarTanggal();
        if (!list.length) {
            dokContainer.innerHTML = '<p class="hint">Isi Tanggal Pelaksanaan pada langkah 1 terlebih dahulu.</p>';
            return;
        }
        list.forEach(function (d, i) {
            var iso = toISO(d);
            var box = document.createElement('div');
            box.className = 'box';
            box.innerHTML = '<div class="box__header"><span></span></div>'
                + '<div class="form-group"><input type="file" accept="image/jpeg,image/png,image/webp" multiple></div>'
                + '<div class="thumbs"></div>';
            box.querySelector('.box__header span').textContent = 'Hari ke-' + (i + 1) + ' · ' + formatID(d);
            var input = box.querySelector('input');
            input.setAttribute('aria-label', 'Unggah foto ' + formatID(d));
            input.addEventListener('change', function () {
                var files = Array.prototype.slice.call(input.files || []);
                input.value = '';
                Promise.all(files.map(kompres)).then(function (hasil) {
                    var gagal = hasil.filter(function (h) { return !h; }).length;
                    foto[iso] = (foto[iso] || []).concat(hasil.filter(Boolean));
                    renderDokumentasi();
                    fillLampiran();
                    showError(gagal ? gagal + ' berkas tidak dapat dibaca sebagai gambar.' : '');
                });
            });
            var thumbs = box.querySelector('.thumbs');
            (foto[iso] || []).forEach(function (f, idx) {
                var item = document.createElement('div');
                item.className = 'thumb';
                var img = document.createElement('img');
                img.src = f.src;
                img.alt = f.nama;
                var del = document.createElement('button');
                del.type = 'button';
                del.textContent = '×';
                del.setAttribute('aria-label', 'Hapus foto ' + f.nama);
                del.addEventListener('click', function () {
                    foto[iso].splice(idx, 1);
                    renderDokumentasi();
                    fillLampiran();
                });
                item.appendChild(img);
                item.appendChild(del);
                thumbs.appendChild(item);
            });
            dokContainer.appendChild(box);
        });
    }

    /* Perkecil foto di peramban (maks 1400px) agar pratinjau & cetak tetap ringan. */
    function kompres(file) {
        return new Promise(function (resolve) {
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { resolve(null); return; }
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                var skala = Math.min(1, 1400 / Math.max(img.naturalWidth, img.naturalHeight));
                var c = document.createElement('canvas');
                c.width = Math.max(1, Math.round(img.naturalWidth * skala));
                c.height = Math.max(1, Math.round(img.naturalHeight * skala));
                var ctx = c.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, c.width, c.height);
                ctx.drawImage(img, 0, 0, c.width, c.height);
                URL.revokeObjectURL(url);
                resolve({ nama: file.name, src: c.toDataURL('image/jpeg', 0.85) });
            };
            img.onerror = function () { URL.revokeObjectURL(url); resolve(null); };
            img.src = url;
        });
    }

    function fillLampiran() {
        document.querySelectorAll('[data-lampiran]').forEach(function (cell) {
            var list = foto[cell.getAttribute('data-lampiran')] || [];
            cell.innerHTML = '';
            var wrap = document.createElement('div');
            wrap.className = list.length ? 'lampiran-gallery' : 'lampiran-gallery__empty';
            if (!list.length) wrap.textContent = 'Belum ada foto dokumentasi.';
            list.forEach(function (f) {
                var item = document.createElement('div');
                item.className = 'lampiran-gallery__item';
                var img = document.createElement('img');
                img.className = 'lampiran-gallery__image';
                img.src = f.src;
                img.alt = f.nama;
                item.appendChild(img);
                wrap.appendChild(item);
            });
            cell.appendChild(wrap);
        });
    }

    /* ---------- Pratinjau (dirender server, foto disisipkan di peramban) ---------- */
    var previewTimer = null;
    var previewSeq = 0;

    function refreshPreview() {
        clearTimeout(previewTimer);
        editors.forEach(function (e) { e.sync(); });
        var seq = ++previewSeq;
        return fetch(window.location.href, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.text();
            })
            .then(function (html) {
                if (seq !== previewSeq) return true;
                var next = new DOMParser().parseFromString(html, 'text/html').getElementById('previewStack');
                if (!next) throw new Error('Respons tidak valid');
                document.getElementById('previewStack').innerHTML = next.innerHTML;
                fillLampiran();
                return true;
            })
            .catch(function () {
                showError('Pratinjau gagal diperbarui. Periksa koneksi lalu coba lagi.');
                return false;
            });
    }
    function schedulePreview() {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(refreshPreview, 600);
    }

    form.addEventListener('input', function (e) {
        if (e.target.type !== 'file') schedulePreview();
        if (!errorBox.hidden) showError('');
    });
    form.addEventListener('change', function (e) {
        if (e.target.type === 'date') schedulePreview();
    });
    form.addEventListener('submit', function (e) { e.preventDefault(); refreshPreview(); });

    /* ---------- Pop-up pratinjau ---------- */
    function openPreview() {
        modal.hidden = false;
        document.body.classList.add('has-modal');
        document.querySelector('.preview-section').scrollTop = 0;
        document.getElementById('closePreviewBtn').focus();
        downloadBtn.disabled = true;
        refreshPreview().then(function (ok) {
            downloadBtn.disabled = false;
            if (!ok) closePreview();
        });
    }
    function closePreview() {
        modal.hidden = true;
        document.body.classList.remove('has-modal');
        nextBtn.focus();
    }
    document.getElementById('closePreviewBtn').addEventListener('click', closePreview);
    modal.addEventListener('click', function (e) { if (e.target === modal) closePreview(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) closePreview();
    });

    /* ---------- Unduh PDF ---------- */
    /* Batas isi permintaan di hosting (Vercel) sekitar 4,5 MB. */
    var BATAS_FOTO = 3800000;

    function ubahUkuran(src, maks, mutu) {
        return new Promise(function (resolve, reject) {
            var img = new Image();
            img.onload = function () {
                var skala = Math.min(1, maks / Math.max(img.naturalWidth, img.naturalHeight));
                var c = document.createElement('canvas');
                c.width = Math.max(1, Math.round(img.naturalWidth * skala));
                c.height = Math.max(1, Math.round(img.naturalHeight * skala));
                c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                resolve(c.toDataURL('image/jpeg', mutu));
            };
            img.onerror = reject;
            img.src = src;
        });
    }

    /* Ambil foto untuk tanggal yang dipakai; perkecil bertahap bila terlalu besar. */
    function siapkanFoto() {
        var daftar = [];
        daftarTanggal().forEach(function (d) {
            var iso = toISO(d);
            (foto[iso] || []).forEach(function (f) { daftar.push({ iso: iso, src: f.src }); });
        });
        var tingkat = [[1000, 0.75], [800, 0.7], [640, 0.65]];
        function coba(list, n) {
            var total = list.reduce(function (t, f) { return t + f.src.length; }, 0);
            if (total <= BATAS_FOTO) return Promise.resolve(list);
            if (n >= tingkat.length) return Promise.reject(new Error('Foto terlalu banyak. Kurangi jumlah foto lalu coba lagi.'));
            return Promise.all(daftar.map(function (f) {
                return ubahUkuran(f.src, tingkat[n][0], tingkat[n][1]).then(function (src) { return { iso: f.iso, src: src }; });
            })).then(function (kecil) { return coba(kecil, n + 1); });
        }
        return coba(daftar, 0);
    }

    downloadBtn.addEventListener('click', function () {
        downloadBtn.disabled = true;
        downloadBtn.textContent = 'Menyiapkan...';
        editors.forEach(function (e) { e.sync(); });
        var namaFile = 'Laporan_Perjalanan_Dinas_' + mulaiEl.value + '.pdf';
        siapkanFoto()
            .then(function (list) {
                var data = new FormData(form);
                data.append('aksi', 'unduh');
                list.forEach(function (f) { data.append('foto[' + f.iso + '][]', f.src); });
                return fetch(window.location.href, { method: 'POST', body: data, credentials: 'same-origin' });
            })
            .then(function (r) {
                if (!r.ok || (r.headers.get('Content-Type') || '').indexOf('application/pdf') !== 0) {
                    throw new Error('Laporan gagal dibuat. Silakan coba lagi.');
                }
                return r.blob();
            })
            .then(function (blob) {
                var url = URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = namaFile;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(function () { URL.revokeObjectURL(url); }, 10000);
            })
            .catch(function (err) { alert(err.message || 'Laporan gagal diunduh.'); })
            .then(function () {
                downloadBtn.disabled = false;
                downloadBtn.textContent = 'Unduh Laporan';
            });
    });

    updatePetugas();
    renderDokumentasi();
    goTo(1);
})();
</script>

</body>
</html>
