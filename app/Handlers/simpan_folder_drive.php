<?php
/* Simpan / hapus folder Google Drive tujuan milik pengguna yang sedang masuk. */
require_once dirname(__DIR__) . '/helpers/session.php';
require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once dirname(__DIR__) . '/helpers/drive_folder.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function drive_balas($kode, $data)
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_logged_in()) {
    drive_balas(403, ['ok' => false, 'error' => 'Sesi berakhir. Silakan masuk ulang.']);
}
// Header khusus ini tidak bisa dikirim formulir dari situs lain (perlindungan CSRF).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'asn-drive') {
    drive_balas(400, ['ok' => false, 'error' => 'Permintaan tidak valid.']);
}

$uid = (int)current_user_id();
$jenis = (string)($_POST['jenis'] ?? '');
$tahun = (int)($_POST['tahun'] ?? 0);
$bulan = (int)($_POST['bulan'] ?? 0);
$folderId = trim((string)($_POST['folder_id'] ?? ''));
$folderName = trim((string)($_POST['folder_name'] ?? ''));

if (!array_key_exists($jenis, asn_drive_jenis()) || $tahun < 2000 || $tahun > 2100 || $bulan < 1 || $bulan > 12
    || ($folderId !== '' && !preg_match('/^[A-Za-z0-9_-]{5,128}$/', $folderId))) {
    drive_balas(422, ['ok' => false, 'error' => 'Data folder tidak valid.']);
}

if (!asn_drive_ensure_table($mysqli)) {
    drive_balas(500, ['ok' => false, 'error' => 'Tabel pengaturan Drive tidak dapat dibuat.']);
}

if ($folderId === '') {
    $stmt = $mysqli->prepare('DELETE FROM drive_folder WHERE user_id = ? AND jenis = ? AND tahun = ? AND bulan = ?');
    $stmt->bind_param('isii', $uid, $jenis, $tahun, $bulan);
} else {
    $folderName = $folderName !== '' ? mb_substr($folderName, 0, 255) : 'Folder Drive';
    $stmt = $mysqli->prepare('INSERT INTO drive_folder (user_id, jenis, tahun, bulan, folder_id, folder_name)
        VALUES (?, ?, ?, ?, ?, ?)
        ON CONFLICT (user_id, jenis, tahun, bulan)
        DO UPDATE SET folder_id = EXCLUDED.folder_id, folder_name = EXCLUDED.folder_name, updated_at = CURRENT_TIMESTAMP');
    $stmt->bind_param('isiiss', $uid, $jenis, $tahun, $bulan, $folderId, $folderName);
}

if (!$stmt->execute()) {
    drive_balas(500, ['ok' => false, 'error' => 'Gagal menyimpan pengaturan folder.']);
}
$stmt->close();
drive_balas(200, ['ok' => true]);
