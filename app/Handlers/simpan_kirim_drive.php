<?php
/* Catat tautan Google Drive laporan yang berhasil dikirim oleh pengguna yang sedang masuk. */
require_once dirname(__DIR__) . '/helpers/session.php';
require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once dirname(__DIR__) . '/helpers/drive_folder.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function kirim_balas($kode, $data)
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_logged_in()) {
    kirim_balas(403, ['ok' => false, 'error' => 'Sesi berakhir.']);
}
// Header khusus ini tidak bisa dikirim formulir dari situs lain (perlindungan CSRF).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'asn-drive') {
    kirim_balas(400, ['ok' => false, 'error' => 'Permintaan tidak valid.']);
}

$uid = (int)current_user_id();
$kunci = asn_drive_kunci((string)($_POST['kunci'] ?? ''));
$tautan = trim((string)($_POST['tautan'] ?? ''));
$tujuan = mb_substr(trim((string)($_POST['tujuan'] ?? '')), 0, 300);

if ($kunci === '' || strlen($kunci) > 200 || strlen($tautan) > 500
    || !preg_match('#^https://(drive|docs)\.google\.com/[^\s"<>]+$#', $tautan)) {
    kirim_balas(422, ['ok' => false, 'error' => 'Data kiriman tidak valid.']);
}

if (!asn_drive_ensure_kiriman($mysqli)) {
    kirim_balas(500, ['ok' => false, 'error' => 'Tabel kiriman tidak dapat dibuat.']);
}

$stmt = $mysqli->prepare('INSERT INTO drive_kiriman (user_id, kunci, tautan, tujuan)
    VALUES (?, ?, ?, ?)
    ON CONFLICT (user_id, kunci)
    DO UPDATE SET tautan = EXCLUDED.tautan, tujuan = EXCLUDED.tujuan, dikirim_pada = CURRENT_TIMESTAMP');
$stmt->bind_param('isss', $uid, $kunci, $tautan, $tujuan);
if (!$stmt->execute()) {
    kirim_balas(500, ['ok' => false, 'error' => 'Gagal menyimpan tautan.']);
}
$stmt->close();
kirim_balas(200, ['ok' => true]);
