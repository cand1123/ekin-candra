<?php
/* Simpan, hapus, atau uji langganan push notification perangkat milik pengguna. */
require_once dirname(__DIR__) . '/helpers/session.php';
require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once dirname(__DIR__) . '/helpers/web_push.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function push_balas($kode, $data)
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_logged_in()) {
    push_balas(403, ['ok' => false, 'error' => 'Sesi berakhir. Silakan masuk ulang.']);
}
// Header khusus ini tidak bisa dikirim formulir dari situs lain (perlindungan CSRF).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'asn-push') {
    push_balas(400, ['ok' => false, 'error' => 'Permintaan tidak valid.']);
}
if (!asn_push_vapid()) {
    push_balas(503, ['ok' => false, 'error' => 'Notifikasi belum diaktifkan di server (VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY kosong).']);
}
if (!asn_push_ensure_table($mysqli)) {
    push_balas(500, ['ok' => false, 'error' => 'Tabel langganan notifikasi tidak dapat dibuat.']);
}

$uid = (int)current_user_id();
$aksi = (string)($_POST['aksi'] ?? '');
$endpoint = trim((string)($_POST['endpoint'] ?? ''));
if (stripos($endpoint, 'https://') !== 0 || strlen($endpoint) > 2048) {
    push_balas(422, ['ok' => false, 'error' => 'Data langganan tidak valid.']);
}

if ($aksi === 'simpan') {
    $p256dh = trim((string)($_POST['p256dh'] ?? ''));
    $auth = trim((string)($_POST['auth'] ?? ''));
    if (strlen(asn_b64url_decode($p256dh)) !== 65 || strlen(asn_b64url_decode($auth)) !== 16) {
        push_balas(422, ['ok' => false, 'error' => 'Kunci langganan tidak valid.']);
    }
    // Satu endpoint = satu perangkat; bila perangkat berganti akun, pindahkan ke akun yang sedang masuk.
    $stmt = $mysqli->prepare('INSERT INTO push_langganan (user_id, endpoint, p256dh, auth) VALUES (?, ?, ?, ?)
        ON CONFLICT (endpoint) DO UPDATE SET user_id = EXCLUDED.user_id, p256dh = EXCLUDED.p256dh, auth = EXCLUDED.auth');
    if (!$stmt || !$stmt->bind_param('isss', $uid, $endpoint, $p256dh, $auth) || !$stmt->execute()) {
        push_balas(500, ['ok' => false, 'error' => 'Gagal menyimpan langganan.']);
    }
    $stmt->close();
    push_balas(200, ['ok' => true]);
}

if ($aksi === 'hapus') {
    $stmt = $mysqli->prepare('DELETE FROM push_langganan WHERE endpoint = ? AND user_id = ?');
    if ($stmt && $stmt->bind_param('si', $endpoint, $uid)) {
        $stmt->execute();
        $stmt->close();
    }
    push_balas(200, ['ok' => true]);
}

if ($aksi === 'uji') {
    $stmt = $mysqli->prepare('SELECT endpoint, p256dh, auth FROM push_langganan WHERE endpoint = ? AND user_id = ? LIMIT 1');
    if (!$stmt || !$stmt->bind_param('si', $endpoint, $uid) || !$stmt->execute()) {
        push_balas(500, ['ok' => false, 'error' => 'Data langganan gagal dibaca.']);
    }
    $sub = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$sub) {
        push_balas(404, ['ok' => false, 'error' => 'Perangkat ini belum terdaftar. Aktifkan ulang notifikasi.']);
    }
    $kode = asn_push_send($sub, [
        'title' => 'Notifikasi aktif',
        'body' => 'Kinerjaku akan mengingatkan Anda mengisi kegiatan harian.',
        'url' => 'dashboard.php',
        'tag' => 'uji',
    ], 300);
    if ($kode === 404 || $kode === 410) {
        asn_push_hapus_endpoint($mysqli, $endpoint);
        push_balas(410, ['ok' => false, 'error' => 'Langganan sudah kedaluwarsa. Aktifkan ulang notifikasi.']);
    }
    if ($kode < 200 || $kode >= 300) {
        push_balas(502, ['ok' => false, 'error' => 'Layanan push menolak pesan (kode ' . $kode . ').']);
    }
    push_balas(200, ['ok' => true]);
}

push_balas(400, ['ok' => false, 'error' => 'Aksi tidak dikenal.']);
