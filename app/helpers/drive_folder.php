<?php
/**
 * Folder utama Google Drive pilihan pengguna (satu per pengguna: jenis 'utama', tahun 0, bulan 0).
 * Subfolder tahun, jenis laporan, dan bulan dibuat otomatis saat laporan dikirim.
 * Hanya ID & nama folder yang disimpan; token Google tidak pernah disimpan.
 */

function asn_drive_jenis()
{
    return ['utama' => 'Folder Utama'];
}

function asn_drive_nama_bulan()
{
    return [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
}

/** API key peramban untuk Google Picker (diisi di .env / Environment Variables). */
function asn_google_api_key()
{
    return trim((string)(getenv('GOOGLE_API_KEY') ?: ($_ENV['GOOGLE_API_KEY'] ?? '')));
}

/** Dibuat saat pertama kali pengguna menyimpan folder. */
function asn_drive_ensure_table($mysqli)
{
    $ok = $mysqli->query('CREATE TABLE IF NOT EXISTS drive_folder (
        user_id INTEGER NOT NULL,
        jenis VARCHAR(20) NOT NULL,
        tahun SMALLINT NOT NULL,
        bulan SMALLINT NOT NULL,
        folder_id VARCHAR(128) NOT NULL,
        folder_name VARCHAR(255) NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, jenis, tahun, bulan)
    )');
    if ($ok !== false) {
        // Supabase membuka skema public lewat REST API: kunci tabel dari akses anon.
        $mysqli->query('ALTER TABLE drive_folder ENABLE ROW LEVEL SECURITY');
    }
    return $ok !== false;
}

/** Identitas sebuah laporan (tanpa parameter tampilan), mis. "cetak_pdf.php?bulan=11&tahun=2026". */
function asn_drive_kunci($url)
{
    $nama = basename((string)parse_url((string)$url, PHP_URL_PATH));
    parse_str((string)parse_url((string)$url, PHP_URL_QUERY), $q);
    $ambil = [];
    foreach (['bulan', 'id', 'rhk', 'tahun', 'tanggal'] as $k) {
        if (isset($q[$k]) && is_string($q[$k]) && $q[$k] !== '') {
            $ambil[$k] = $q[$k];
        }
    }
    if (!in_array($nama, ['cetak_pdf.php', 'cetak_laporan_harian.php'], true) || !$ambil) {
        return '';
    }
    return $nama . '?' . http_build_query($ambil);
}

/** Dibuat saat laporan pertama kali dikirim. */
function asn_drive_ensure_kiriman($mysqli)
{
    $ok = $mysqli->query('CREATE TABLE IF NOT EXISTS drive_kiriman (
        user_id INTEGER NOT NULL,
        kunci VARCHAR(200) NOT NULL,
        tautan VARCHAR(500) NOT NULL,
        tujuan VARCHAR(300) NOT NULL,
        dikirim_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, kunci)
    )');
    if ($ok !== false) {
        $mysqli->query('ALTER TABLE drive_kiriman ENABLE ROW LEVEL SECURITY');
    }
    return $ok !== false;
}

/** Kiriman terakhir untuk satu laporan, atau null. */
function asn_drive_kiriman($mysqli, $uid, $kunci)
{
    if ($kunci === '') {
        return null;
    }
    $stmt = $mysqli->prepare('SELECT tautan, tujuan, dikirim_pada FROM drive_kiriman WHERE user_id = ? AND kunci = ?');
    if (!$stmt) {
        return null;
    }
    $uid = (int)$uid;
    $stmt->bind_param('is', $uid, $kunci);
    $row = null;
    if ($stmt->execute()) {
        $row = $stmt->get_result()->fetch_assoc();
    }
    $stmt->close();
    return $row ?: null;
}

/**
 * Tautan Drive tiap laporan harian dengan satu query: [laporan_id => tautan].
 * Kiriman per laporan didahulukan, lalu kiriman per tanggal. $laporan berisi baris dengan 'id' dan 'tanggal'.
 */
function asn_drive_tautan_harian($mysqli, $uid, array $laporan)
{
    $kiriman = [];
    $stmt = $laporan ? $mysqli->prepare('SELECT kunci, tautan FROM drive_kiriman WHERE user_id = ?') : false;
    if ($stmt) {
        $uid = (int)$uid;
        $stmt->bind_param('i', $uid);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $kiriman[(string)$row['kunci']] = (string)$row['tautan'];
            }
        }
        $stmt->close();
    }
    $out = [];
    foreach ($laporan as $row) {
        $id = (int)$row['id'];
        $perLaporan = asn_drive_kunci('cetak_laporan_harian.php?id=' . $id);
        $perTanggal = asn_drive_kunci('cetak_laporan_harian.php?tanggal=' . $row['tanggal']);
        $out[$id] = $kiriman[$perLaporan] ?? $kiriman[$perTanggal] ?? '';
    }
    return $out;
}

/** Folder utama pengguna: ['id' => ..., 'name' => ...] atau null. */
function asn_drive_utama($mysqli, $uid)
{
    return asn_drive_folders($mysqli, $uid, 'utama', 0)[0] ?? null;
}

/** [bulan => ['id' => ..., 'name' => ...]]. Kosong bila tabel belum ada. */
function asn_drive_folders($mysqli, $uid, $jenis, $tahun)
{
    $out = [];
    $stmt = $mysqli->prepare('SELECT bulan, folder_id, folder_name FROM drive_folder WHERE user_id = ? AND jenis = ? AND tahun = ?');
    if (!$stmt) {
        return $out;
    }
    $uid = (int)$uid;
    $tahun = (int)$tahun;
    $stmt->bind_param('isi', $uid, $jenis, $tahun);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $out[(int)$row['bulan']] = ['id' => (string)$row['folder_id'], 'name' => (string)$row['folder_name']];
        }
    }
    $stmt->close();
    return $out;
}
