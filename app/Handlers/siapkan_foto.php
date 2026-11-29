<?php
/*
 * Dipanggil di latar belakang oleh halaman Laporan Harian / Rekap Bulanan:
 * mengunduh & mengecilkan foto periode yang sedang dilihat ke cache, sehingga
 * laporan sudah siap ketika pengguna menekan Cetak. Tidak mengubah data apa pun.
 */
require_once dirname(__DIR__) . '/helpers/session.php';
require_login();
$uid = (int)current_user_id();
session_write_close(); // lepas kunci sesi lebih dulu agar halaman lain tidak menunggu

require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once dirname(__DIR__) . '/helpers/report_images.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$tanggal = (string)($_GET['tanggal'] ?? '');
$dt = DateTime::createFromFormat('!Y-m-d', $tanggal);
if ($dt && $dt->format('Y-m-d') === $tanggal) {
    $awal = $akhir = $tanggal;
} else {
    $bulan = (int)($_GET['bulan'] ?? 0);
    $tahun = (int)($_GET['tahun'] ?? 0);
    if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
        http_response_code(400);
        echo json_encode(['ok' => false]);
        exit;
    }
    $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
    $akhir = date('Y-m-t', strtotime($awal));
}

$stmt = $mysqli->prepare('SELECT bk.path_file FROM bukti_kegiatan bk
                          INNER JOIN laporan_harian lh ON lh.id = bk.laporan_id
                          WHERE lh.user_id = ? AND lh.tanggal BETWEEN ? AND ?');
$stmt->bind_param('iss', $uid, $awal, $akhir);
$stmt->execute();
$res = $stmt->get_result();
$paths = [];
while ($row = $res->fetch_assoc()) {
    $paths[] = (string)$row['path_file'];
}
$stmt->close();

@ini_set('memory_limit', '512M');
@set_time_limit(120);
$belum = [];
$dir = asn_report_cache_dir();
foreach ($paths as $path) {
    if ($dir !== '' && !is_file($dir . '/' . asn_report_cache_key($path) . '.json')) {
        $belum[] = $path;
    }
}
foreach (array_chunk($belum, 16) as $kelompok) {
    asn_report_prepare_images($kelompok);
}

echo json_encode(['ok' => true, 'foto' => count($paths), 'disiapkan' => count($belum)]);
