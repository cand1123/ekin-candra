<?php
/* Data satu laporan harian (JSON) untuk mengisi modal Edit — sama dengan modal Tambah. */
require_once dirname(__DIR__) . '/helpers/session.php';
require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once dirname(__DIR__) . '/helpers/rencana_aksi.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!is_logged_in()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Sesi berakhir. Silakan login ulang.']);
    exit;
}

$uid = (int)current_user_id();
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'ID laporan tidak valid.']);
    exit;
}

ra_ensure_schema($mysqli);

$stmt = $mysqli->prepare('SELECT id, tanggal, rencana_aksi_id, uraian_kegiatan, jam_mulai, jam_selesai, jumlah_kegiatan, hasil
                          FROM laporan_harian WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $id, $uid);
$stmt->execute();
$lap = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$lap) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Laporan tidak ditemukan.']);
    exit;
}

$dt = DateTime::createFromFormat('Y-m-d', (string)$lap['tanggal']) ?: new DateTime();
$raId = (int)($lap['rencana_aksi_id'] ?? 0);
$options = ra_options_for_period($mysqli, $uid, (int)$dt->format('n'), (int)$dt->format('Y'), $raId);

$bukti = [];
$stmtB = $mysqli->prepare('SELECT id, nama_file, path_file FROM bukti_kegiatan WHERE laporan_id = ? ORDER BY id ASC');
$stmtB->bind_param('i', $id);
$stmtB->execute();
$resB = $stmtB->get_result();
while ($b = $resB->fetch_assoc()) {
    $bukti[] = [
        'id' => (int)$b['id'],
        'nama_file' => (string)$b['nama_file'],
        'path_file' => (string)$b['path_file'],
    ];
}
$stmtB->close();

echo json_encode([
    'ok' => true,
    'data' => [
        'id' => (int)$lap['id'],
        'tanggal' => (string)$lap['tanggal'],
        'rencana_aksi_id' => $raId,
        'uraian_kegiatan' => (string)$lap['uraian_kegiatan'],
        'jam_mulai' => substr((string)$lap['jam_mulai'], 0, 5),
        'jam_selesai' => substr((string)$lap['jam_selesai'], 0, 5),
        'jumlah_kegiatan' => max(1, (int)$lap['jumlah_kegiatan']),
        'hasil' => (string)($lap['hasil'] ?? ''),
    ],
    'options' => $options,
    'bukti' => $bukti,
], JSON_UNESCAPED_UNICODE);
exit;
