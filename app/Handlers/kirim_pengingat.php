<?php
/*
 * Pengingat harian lewat push notification, dipanggil Vercel Schedules (lihat vercel.json).
 * Hanya dikirim ke pengguna yang belum mencatat kegiatan hari ini, paling banyak sekali sehari per perangkat.
 * Rute ini publik, jadi wajib membawa "Authorization: Bearer <CRON_SECRET>".
 */
require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once dirname(__DIR__) . '/helpers/web_push.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$rahasia = asn_push_env('CRON_SECRET');
$diberikan = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
if (strlen($rahasia) < 16 || !hash_equals('Bearer ' . $rahasia, $diberikan)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}
if (!asn_push_vapid() || !asn_push_ensure_table($mysqli)) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'VAPID atau tabel langganan belum siap.']);
    exit;
}

$hariIni = date('Y-m-d');
if ((int)date('N') >= 6) {
    echo json_encode(['ok' => true, 'dikirim' => 0, 'catatan' => 'Akhir pekan']);
    exit;
}

$stmt = $mysqli->prepare('SELECT pl.endpoint, pl.p256dh, pl.auth, u.nama
    FROM push_langganan pl
    INNER JOIN users u ON u.id = pl.user_id
    WHERE (pl.pengingat_terakhir IS NULL OR pl.pengingat_terakhir < ?)
      AND NOT EXISTS (SELECT 1 FROM laporan_harian lh WHERE lh.user_id = pl.user_id AND lh.tanggal = ?)');
if (!$stmt || !$stmt->bind_param('ss', $hariIni, $hariIni) || !$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Data langganan gagal dibaca.']);
    exit;
}
$daftar = [];
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $daftar[] = $row;
}
$stmt->close();

$dikirim = 0;
$dihapus = 0;
$gagal = 0;
foreach ($daftar as $sub) {
    $nama = trim(explode(' ', trim((string)$sub['nama']))[0] ?? '');
    $kode = asn_push_send($sub, [
        'title' => 'Belum ada kegiatan hari ini',
        'body' => ($nama !== '' ? $nama . ', j' : 'J') . 'angan lupa catat kegiatan harian Anda sebelum pulang.',
        'url' => 'laporan_harian.php',
        'tag' => 'pengingat-' . $hariIni,
    ], 6 * 3600);
    if ($kode === 404 || $kode === 410) {
        asn_push_hapus_endpoint($mysqli, $sub['endpoint']);
        $dihapus++;
        continue;
    }
    if ($kode < 200 || $kode >= 300) {
        $gagal++;
        continue;
    }
    $dikirim++;
    $upd = $mysqli->prepare('UPDATE push_langganan SET pengingat_terakhir = ? WHERE endpoint = ?');
    if ($upd && $upd->bind_param('ss', $hariIni, $sub['endpoint'])) {
        $upd->execute();
        $upd->close();
    }
}

echo json_encode(['ok' => true, 'dikirim' => $dikirim, 'dihapus' => $dihapus, 'gagal' => $gagal]);
