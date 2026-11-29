<?php
/*
 * Halaman edit lama digantikan oleh pop-up (modal) yang sama dengan "Tambah Laporan"
 * di laporan_harian.php. File ini hanya mengalihkan tautan/redirect lama ke sana.
 */
require_once __DIR__ . '/../helpers/session.php';
require_login();
require_once dirname(__DIR__, 2) . '/app/Config/database.php';

$uid = current_user_id();
$id = (int)($_GET['id'] ?? 0);
$tanggal = '';
if ($id > 0) {
    $stmt = $mysqli->prepare('SELECT tanggal FROM laporan_harian WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->bind_param('ii', $id, $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $tanggal = $row ? (string)$row['tanggal'] : '';
}

if ($tanggal === '') {
    header('Location: laporan_harian.php');
    exit;
}

$qs = ['tanggal' => $tanggal, 'edit' => $id];
foreach (['error', 'msg', 'hapus_bukti', 'up_ok', 'up_warn', 'up_msg'] as $key) {
    if (isset($_GET[$key]) && $_GET[$key] !== '') {
        $qs[$key] = (string)$_GET[$key];
    }
}
header('Location: laporan_harian.php?' . http_build_query($qs));
exit;
