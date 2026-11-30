<?php
/* Catat atau batalkan status "sudah disubmit ke BKN" untuk satu laporan milik pengguna. */
require_once dirname(__DIR__) . '/helpers/session.php';
require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once dirname(__DIR__) . '/helpers/bkn_status.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function bkn_balas($kode, $data)
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_logged_in()) {
    bkn_balas(403, ['ok' => false, 'error' => 'Sesi berakhir. Silakan masuk ulang.']);
}
// Header khusus ini tidak bisa dikirim formulir dari situs lain (perlindungan CSRF).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'asn-bkn') {
    bkn_balas(400, ['ok' => false, 'error' => 'Permintaan tidak valid.']);
}

$uid = (int)current_user_id();
$laporanId = (int)($_POST['laporan_id'] ?? 0);
$sudah = (string)($_POST['sudah'] ?? '');
if ($laporanId <= 0 || !in_array($sudah, ['0', '1'], true)) {
    bkn_balas(422, ['ok' => false, 'error' => 'Data status tidak valid.']);
}

$stmt = $mysqli->prepare('SELECT tanggal FROM laporan_harian WHERE id = ? AND user_id = ? LIMIT 1');
if (!$stmt || !$stmt->bind_param('ii', $laporanId, $uid) || !$stmt->execute()) {
    bkn_balas(500, ['ok' => false, 'error' => 'Data laporan gagal dibaca.']);
}
$laporan = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$laporan) {
    bkn_balas(404, ['ok' => false, 'error' => 'Laporan tidak ditemukan.']);
}

if (!asn_bkn_ensure_table($mysqli)) {
    bkn_balas(500, ['ok' => false, 'error' => 'Tabel status BKN tidak dapat dibuat.']);
}

/* Pencatatan ulang tidak mengubah waktu submit pertama. */
$stmt = $mysqli->prepare($sudah === '1'
    ? 'INSERT INTO bkn_submit (laporan_id) VALUES (?) ON CONFLICT (laporan_id) DO NOTHING'
    : 'DELETE FROM bkn_submit WHERE laporan_id = ?');
if (!$stmt || !$stmt->bind_param('i', $laporanId) || !$stmt->execute()) {
    bkn_balas(500, ['ok' => false, 'error' => 'Gagal menyimpan status.']);
}
$stmt->close();

$status = asn_bkn_status($mysqli, $uid, $laporan['tanggal'], $laporan['tanggal']);
bkn_balas(200, [
    'ok' => true,
    'sudah' => $sudah === '1',
    'disubmit_pada' => $status[$laporanId]['disubmit_pada'] ?? '',
]);
