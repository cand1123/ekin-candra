<?php
/* Laporan harian (satu minggu atau satu bulan) beserta status BKN, dalam JSON untuk ekstensi Bridge E-Kin. */
require_once dirname(__DIR__) . '/helpers/session.php';
require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once dirname(__DIR__) . '/helpers/rencana_aksi.php';
require_once dirname(__DIR__) . '/helpers/drive_folder.php';
require_once dirname(__DIR__) . '/helpers/bkn_status.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

function antrean_ekin_kirim($kode, array $isi)
{
    http_response_code($kode);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_logged_in()) {
    antrean_ekin_kirim(403, ['ok' => false, 'error' => 'Sesi berakhir. Silakan login ulang.']);
}

if (isset($_GET['bulan']) || isset($_GET['tahun'])) {
    /* Satu bulan penuh: dipakai saat data diambil dari kalender dashboard. */
    $bulan = (int)($_GET['bulan'] ?? 0);
    $tahun = (int)($_GET['tahun'] ?? 0);
    if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
        antrean_ekin_kirim(400, ['ok' => false, 'error' => 'Bulan atau tahun tidak valid.']);
    }
    $dt = DateTime::createFromFormat('!Y-n-j', $tahun . '-' . $bulan . '-1');
    $awal = $dt->format('Y-m-d');
    $akhir = $dt->format('Y-m-t');
} else {
    /* Satu minggu (Senin–Minggu). Tanpa parameter dipakai hari ini (WIB); tanggal yang salah ditolak. */
    $tanggal = $_GET['tanggal'] ?? '';
    if ($tanggal === '') {
        $tanggal = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    }
    $dt = is_string($tanggal) ? DateTime::createFromFormat('!Y-m-d', $tanggal) : false;
    if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
        antrean_ekin_kirim(400, ['ok' => false, 'error' => 'Tanggal tidak valid. Gunakan format YYYY-MM-DD.']);
    }
    $dt->modify('-' . ((int)$dt->format('N') - 1) . ' days');
    $awal = $dt->format('Y-m-d');
    $akhir = $dt->modify('+6 days')->format('Y-m-d');
}

ra_ensure_schema($mysqli);

$uid = (int)current_user_id();
$status = asn_bkn_status($mysqli, $uid, $awal, $akhir);
if ($status === null) {
    antrean_ekin_kirim(500, ['ok' => false, 'error' => 'Status submit BKN gagal dibaca.']);
}

$stmt = $mysqli->prepare("SELECT lh.id, lh.tanggal, lh.uraian_kegiatan, lh.jam_mulai, lh.jam_selesai, lh.jumlah_kegiatan, lh.hasil,
           COALESCE(NULLIF(ra.indikator, ''), NULLIF(r.indikator, ''), r.nama_rhk) AS rencana_aksi
    FROM laporan_harian lh
    LEFT JOIN rencana_hasil_kerja r ON lh.rhk_id = r.id
    LEFT JOIN rencana_aksi ra ON ra.id = lh.rencana_aksi_id
    WHERE lh.user_id = ? AND lh.tanggal BETWEEN ? AND ?
    ORDER BY lh.tanggal ASC, lh.jam_mulai ASC, lh.id ASC");
if (!$stmt || !$stmt->bind_param('iss', $uid, $awal, $akhir) || !$stmt->execute()) {
    antrean_ekin_kirim(500, ['ok' => false, 'error' => 'Data laporan gagal dibaca.']);
}

$rows = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}
$stmt->close();

$tautanDrive = asn_drive_tautan_harian($mysqli, $uid, $rows);

/* Jumlah laporan per tanggal, termasuk yang sudah disubmit. */
$perTanggal = array_count_values(array_map(function ($row) {
    return (string)$row['tanggal'];
}, $rows));

$items = [];
foreach ($rows as $row) {
    $id = (int)$row['id'];
    $tgl = (string)$row['tanggal'];
    $items[] = [
        'id' => $id,
        'tanggal' => $tgl,
        'jam_mulai' => substr((string)$row['jam_mulai'], 0, 5),
        'jam_selesai' => substr((string)$row['jam_selesai'], 0, 5),
        'rencana_aksi' => (string)($row['rencana_aksi'] ?? ''),
        'uraian_kegiatan' => (string)($row['uraian_kegiatan'] ?? ''),
        'jumlah_kegiatan' => (int)$row['jumlah_kegiatan'],
        'jumlah_kegiatan_hari' => $perTanggal[$tgl],
        'hasil' => (string)($row['hasil'] ?? ''),
        'link_bukti' => $tautanDrive[$id],
        'status_bkn' => isset($status[$id]) ? 'sudah' : 'belum',
        'disubmit_pada' => $status[$id]['disubmit_pada'] ?? '',
    ];
}

antrean_ekin_kirim(200, [
    'ok' => true,
    'periode' => ['awal' => $awal, 'akhir' => $akhir],
    'total' => count($items),
    'data' => $items,
]);
