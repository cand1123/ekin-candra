<?php
require_once __DIR__ . '/../helpers/session.php';
require_login();
require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once __DIR__ . '/../helpers/rencana_aksi.php';
require_once __DIR__ . '/../helpers/report_images.php';
require_once __DIR__ . '/../helpers/report_pdf.php';
ra_ensure_schema($mysqli);
@ini_set('memory_limit', '512M');

$renderPdf = isset($_GET['output']) && $_GET['output'] === 'pdf';
$downloadPdf = $renderPdf && isset($_GET['download']) && $_GET['download'] === '1';
$embeddedViewer = isset($_GET['viewer']) && $_GET['viewer'] === '1';
/* Laporan bulanan hanya punya satu format: cetak_pdf.php. */
if (!isset($_GET['id']) && isset($_GET['bulan'], $_GET['tahun'])) {
    header('Location: cetak_pdf.php?' . http_build_query($_GET));
    exit;
}
ob_start();

$uid = current_user_id();
/* Lepas kunci sesi agar pembuatan PDF tidak menahan permintaan lain. */
session_write_close();
$namaBulan = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

$mode = 'day';
$laporan_id = 0;
$filter_tanggal = '';
$filter_bulan = 0;
$filter_tahun = 0;

if (isset($_GET['id'])) {
    $mode = 'single';
    $laporan_id = (int)$_GET['id'];
} elseif (isset($_GET['bulan']) && isset($_GET['tahun'])) {
    $mode = 'month';
    $filter_bulan = (int)$_GET['bulan'];
    $filter_tahun = (int)$_GET['tahun'];
    if ($filter_bulan < 1 || $filter_bulan > 12) $filter_bulan = (int)date('m');
    if ($filter_tahun < 2000 || $filter_tahun > 2100) $filter_tahun = (int)date('Y');
} else {
    $mode = 'day';
    $filter_tanggal = $_GET['tanggal'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filter_tanggal) ||
        !DateTime::createFromFormat('Y-m-d', (string)$filter_tanggal)) {
        $filter_tanggal = date('Y-m-d');
    }
}

function tanggal_indonesia($tgl) {
    global $namaBulan;
    $pecah = explode('-', $tgl);
    if (count($pecah) !== 3) return $tgl;
    return (int)$pecah[2] . ' ' . $namaBulan[(int)$pecah[1]] . ' ' . $pecah[0];
}

function tanggal_indonesia_tanpa_tahun($tgl) {
    global $namaBulan;
    $pecah = explode('-', $tgl);
    if (count($pecah) !== 3) return $tgl;
    return sprintf('%02d %s', (int)$pecah[2], $namaBulan[(int)$pecah[1]]);
}

function nama_file_laporan_harian($tgl) {
    global $namaBulan;
    $pecah = explode('-', (string)$tgl);
    if (count($pecah) !== 3 || !isset($namaBulan[(int)$pecah[1]])) {
        return 'Laporan';
    }
    return sprintf('%02d', (int)$pecah[2]) . ' ' . $namaBulan[(int)$pecah[1]];   // "DD MMMM"
}

function nama_file_laporan_bulan($bulan) {
    global $namaBulan;
    $bulan = (int)$bulan;
    return 'Laporan_Bulan_' . ($namaBulan[$bulan] ?? '');
}

function tgl_hari_ini() {
    global $namaBulan;
    $d = getdate();
    return $d['mday'] . ' ' . $namaBulan[$d['mon']] . ' ' . $d['year'];
}

$stmtU = $mysqli->prepare('SELECT id, nama, nip, jabatan, unit_kerja, instansi FROM users WHERE id = ? LIMIT 1');
$stmtU->bind_param('i', $uid);
$stmtU->execute();
$user = $stmtU->get_result()->fetch_assoc();
$stmtU->close();

if (!$user) {
    die('Data pegawai tidak ditemukan.');
}

$whereSql = '';
$whereTypes = '';
$whereParams = [];
$titleTanggal = '';
$ttdTanggal = tgl_hari_ini();
$namaFileDokumen = '';

if ($mode === 'single') {
    $whereSql = 'lh.id = ? AND lh.user_id = ?';
    $whereTypes = 'ii';
    $whereParams = [$laporan_id, $uid];
    $titleTanggal = tgl_hari_ini();
    $namaFileDokumen = nama_file_laporan_harian(date('Y-m-d'));
} elseif ($mode === 'month') {
    $start = $filter_tahun . '-' . str_pad($filter_bulan, 2, '0', STR_PAD_LEFT) . '-01';
    $end = $filter_tahun . '-' . str_pad($filter_bulan, 2, '0', STR_PAD_LEFT) . '-31';
    $whereSql = 'lh.user_id = ? AND lh.tanggal BETWEEN ? AND ?';
    $whereTypes = 'iss';
    $whereParams = [$uid, $start, $end];
    $titleTanggal = 'Bulan ' . $namaBulan[$filter_bulan] . ' Tahun ' . $filter_tahun;
    $namaFileDokumen = nama_file_laporan_bulan($filter_bulan);
} else {
    $whereSql = 'lh.user_id = ? AND lh.tanggal = ?';
    $whereTypes = 'is';
    $whereParams = [$uid, $filter_tanggal];
    $titleTanggal = tanggal_indonesia($filter_tanggal);
    $ttdTanggal = tanggal_indonesia($filter_tanggal);
    $namaFileDokumen = nama_file_laporan_harian($filter_tanggal);
}

$sql = "SELECT lh.id AS laporan_id, lh.tanggal, lh.jam_mulai, lh.jam_selesai,
               lh.uraian_kegiatan, lh.hasil, lh.jumlah_kegiatan,
               COALESCE(rhk.nama_rhk, '-') AS nama_rhk,
               COALESCE(NULLIF(ra.indikator, ''), '') AS nama_aksi
        FROM laporan_harian lh
        LEFT JOIN rencana_hasil_kerja rhk ON lh.rhk_id = rhk.id
        LEFT JOIN rencana_aksi ra ON ra.id = lh.rencana_aksi_id
        WHERE {$whereSql}
        ORDER BY lh.tanggal ASC, lh.jam_mulai ASC, ra.urutan ASC, lh.id ASC";

$stmtLap = $mysqli->prepare($sql);
if ($whereTypes && $whereParams) {
    $stmtLap->bind_param($whereTypes, ...$whereParams);
}
$stmtLap->execute();
$result_laporan = $stmtLap->get_result();

if ($mode === 'single' && $result_laporan->num_rows > 0) {
    $first = $result_laporan->fetch_assoc();
    $titleTanggal = tanggal_indonesia($first['tanggal']);
    $ttdTanggal = $titleTanggal;
    $namaFileDokumen = nama_file_laporan_harian((string)$first['tanggal']);
    $result_laporan->data_seek(0);
}

$laporan_ids = [];
while ($row = $result_laporan->fetch_assoc()) {
    $laporan_ids[] = (int)$row['laporan_id'];
}
$result_laporan->data_seek(0);

$buktiMap = [];
if ($laporan_ids) {
    $inPlaceholders = implode(',', array_fill(0, count($laporan_ids), '?'));
    $stmtBukti = $mysqli->prepare("SELECT laporan_id, nama_file, path_file FROM bukti_kegiatan WHERE laporan_id IN ({$inPlaceholders}) ORDER BY id ASC");
    $types = str_repeat('i', count($laporan_ids));
    $stmtBukti->bind_param($types, ...$laporan_ids);
    $stmtBukti->execute();
    $resBukti = $stmtBukti->get_result();
    while ($b = $resBukti->fetch_assoc()) {
        if (!isset($buktiMap[$b['laporan_id']])) $buktiMap[$b['laporan_id']] = [];
        $buktiMap[$b['laporan_id']][] = $b;
    }
    $stmtBukti->close();
}

/* Unduh paralel + perkecil + cache semua foto bukti sekaligus (lihat report_images.php). */
$buktiPaths = [];
foreach ($buktiMap as $__list) {
    foreach ($__list as $__b) {
        $buktiPaths[] = (string)$__b['path_file'];
    }
}
$buktiImages = asn_report_prepare_images($buktiPaths);

function imgToBase64($relPath) {
    if (!function_exists('asn_read_stored_bytes')) return '';
    $got = asn_read_stored_bytes($relPath);
    if (!$got || $got['data'] === '') return '';
    return 'data:' . $got['mime'] . ';base64,' . base64_encode($got['data']);
}

$tahun_laporan = $filter_tahun ?: (int)date('Y', strtotime($filter_tanggal ?: 'now'));
if ($mode === 'single' && isset($first['tanggal'])) {
    $tahun_laporan = (int)explode('-', $first['tanggal'])[0];
}

$logoKiriPath = 'assets/images/sr-image.png';
$logoKananPath = 'assets/images/logo_kemsos.png';
$logoKiriSrc = asn_report_logo_src($logoKiriPath);
$logoKananSrc = asn_report_logo_src($logoKananPath);
$ttdPath = 'assets/images/ttd-candra.png';
$ttdSrc = file_exists(dirname(__DIR__, 2) . '/public/' . $ttdPath) ? imgToBase64($ttdPath) : '';

$stmtLap->close();
/* Susun baris untuk template laporan bersama. */
$tplRows = [];
$no = 1;
while ($row = $result_laporan->fetch_assoc()) {
    $images = [];
    foreach ($buktiMap[(int)$row['laporan_id']] ?? [] as $b) {
        $img = $buktiImages[(string)$b['path_file']] ?? null;
        if ($img) {
            $images[] = ['img' => $img, 'name' => $b['nama_file']];
        }
    }
    $aksi = trim((string)($row['nama_aksi'] ?? ''));
    $tplRows[] = [
        'type' => 'item',
        'no' => $no++,
        'heading' => $aksi !== '' ? ra_clean_line($aksi) : '',
        'text' => (string)$row['uraian_kegiatan'],
        'qty' => (int)($row['jumlah_kegiatan'] ?? 1),
        'images' => $images,
    ];
}
$tpl = [
    'fileName' => $namaFileDokumen,
    'title' => 'LAPORAN HARIAN ASN P3K SEKOLAH RAKYAT',
    'rows' => $tplRows,
    'backUrl' => 'laporan_harian.php',
];
require __DIR__ . '/../Views/partial/report_template.php';
?>
<?php
$__reportHtml = ob_get_clean();
if ($renderPdf) {
    asn_report_send_pdf($__reportHtml, $namaFileDokumen . '.pdf', $downloadPdf);
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
echo $__reportHtml;
