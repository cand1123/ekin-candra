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
ob_start();

$uid = current_user_id();
/* Lepas kunci sesi agar pembuatan PDF tidak menahan permintaan lain. */
session_write_close();

$namaBulanPanjang = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
$namaBulan = [
    1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sept', 'Okt', 'Nov', 'Des'
];

$bulan = (int)($_GET['bulan'] ?? date('m'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));

if ($bulan < 1 || $bulan > 12) {
    $bulan = (int)date('m');
}
if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int)date('Y');
}

/* Opsional: cetak hanya satu RHK (?rhk=<id>). 0 = semua RHK. */
$filterRhkId = max(0, (int)($_GET['rhk'] ?? 0));

$startDate  = sprintf('%04d-%02d-01', $tahun, $bulan);
$endDate    = date('Y-m-t', strtotime($startDate));
$labelBulan = 'Bulan ' . $namaBulanPanjang[$bulan] . ' Tahun ' . $tahun;
$namaFileDokumen = 'Laporan Bulan_' . $namaBulanPanjang[$bulan];
$labelRhkFilter = '';

function tanggal_indonesia($tgl, $withTime = false)
{
    global $namaBulan;
    $pecah = explode('-', $tgl);
    if (count($pecah) !== 3) {
        return $tgl;
    }
    $res = sprintf('%02d', (int)$pecah[2]) . ' ' . $namaBulan[(int)$pecah[1]] . ' ' . $pecah[0];
    if ($withTime) {
        $res .= ' ' . date('H:i', strtotime($tgl));
    }
    return $res;
}

function tgl_hari_ini()
{
    global $namaBulanPanjang;
    $d = getdate();
    return sprintf('%02d', $d['mday']) . ' ' . $namaBulanPanjang[$d['mon']] . ' ' . $d['year'];
}

function imgToBase64($relPath)
{
    if (!function_exists('asn_read_stored_bytes')) {
        return '';
    }
    $got = asn_read_stored_bytes($relPath);
    if (!$got || $got['data'] === '') {
        return '';
    }
    return 'data:' . $got['mime'] . ';base64,' . base64_encode($got['data']);
}

$stmtUser = $mysqli->prepare(
    'SELECT nama, nip, jabatan, unit_kerja, instansi FROM users WHERE id = ? LIMIT 1'
);
$stmtUser->bind_param('i', $uid);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

if (!$user) {
    $user = [
        'nama'       => '-',
        'nip'        => '-',
        'jabatan'    => '-',
        'unit_kerja' => '-',
        'instansi'   => '',
    ];
}

$sqlLaporan = <<<SQL
SELECT r.id AS rhk_id,
       r.nama_rhk,
       ra.id AS rencana_aksi_id,
       ra.urutan AS ra_urutan,
       COALESCE(NULLIF(ra.indikator, ''), r.indikator) AS indikator,
       lh.id,
       lh.tanggal,
       lh.uraian_kegiatan,
       lh.jam_mulai,
       lh.jam_selesai,
       lh.jumlah_kegiatan,
       lh.hasil
FROM laporan_harian lh
LEFT JOIN rencana_hasil_kerja r ON lh.rhk_id = r.id
LEFT JOIN rencana_aksi ra ON ra.id = lh.rencana_aksi_id
WHERE lh.user_id = ? AND lh.tanggal BETWEEN ? AND ?
ORDER BY COALESCE(NULLIF(r.nama_rhk, ''), '(Tidak ada RHK)') ASC,
         ra.urutan ASC,
         ra.id ASC,
         lh.tanggal ASC,
         lh.jam_mulai ASC,
         lh.id ASC
SQL;

$stmtLaporan = $mysqli->prepare($sqlLaporan);
$stmtLaporan->bind_param('iss', $uid, $startDate, $endDate);
$stmtLaporan->execute();
$resultLaporan = $stmtLaporan->get_result();

$grouped = [];
while ($row = $resultLaporan->fetch_assoc()) {
    $namaRHK = trim((string)($row['nama_rhk'] ?? ''));
    $namaAksi = trim((string)($row['indikator'] ?? ''));
    $rhkId   = (int)($row['rhk_id'] ?? 0);

    if ($namaRHK !== '') {
        $key = '__rhk_name__' . mb_strtolower($namaRHK, 'UTF-8');
    } elseif ($rhkId > 0) {
        $key = '__rhk__' . $rhkId;
    } else {
        $key = '__rhk__0';
    }

    if (!isset($grouped[$key])) {
        $grouped[$key] = [
            'rhk_ids'      => [],
            'nama'         => $namaRHK !== '' ? $namaRHK : '(Tidak ada RHK)',
            'aksi_groups'  => [],
            'items'        => [],
        ];
    }

    if ($rhkId > 0 && !in_array($rhkId, $grouped[$key]['rhk_ids'], true)) {
        $grouped[$key]['rhk_ids'][] = $rhkId;
    }

    $raId = (int)($row['rencana_aksi_id'] ?? 0);
    $aksiKey = $raId > 0 ? 'ra-' . $raId : 'ra-0';
    if (!isset($grouped[$key]['aksi_groups'][$aksiKey])) {
        $grouped[$key]['aksi_groups'][$aksiKey] = [
            'nama' => $raId > 0
                ? ra_display_name($namaAksi, $row['ra_urutan'] ?? 0)
                : '(Tanpa Rencana Aksi)',
            'items' => [],
            'urutan' => $raId > 0 ? (int)($row['ra_urutan'] ?? 0) : 0,
            'id' => $raId,
        ];
    }
    $grouped[$key]['aksi_groups'][$aksiKey]['items'][] = $row;
    $grouped[$key]['items'][] = $row;
}
$stmtLaporan->close();
ra_merge_month_groups($grouped, ra_list_for_month($mysqli, $uid, $bulan, $tahun), 'aksi_groups', 'nama');

if ($filterRhkId > 0) {
    /* Nomor RHK sama dengan "RHK #n" di halaman Rekap (kelompok tanpa RHK tidak dihitung). */
    $nomorRhk = 0;
    $urut = 0;
    foreach ($grouped as $g) {
        if (($g['nama'] ?? '') === '(Tidak ada RHK)') {
            continue;
        }
        $urut++;
        if (in_array($filterRhkId, array_map('intval', $g['rhk_ids'] ?? []), true)) {
            $nomorRhk = $urut;
            break;
        }
    }
    $grouped = array_filter($grouped, function ($g) use ($filterRhkId) {
        return in_array($filterRhkId, array_map('intval', $g['rhk_ids'] ?? []), true);
    });
    if ($grouped) {
        $firstGroup = reset($grouped);
        $labelRhkFilter = (string)$firstGroup['nama'];
        $namaFileDokumen = 'Laporan RHK' . $nomorRhk . '_' . $namaBulanPanjang[$bulan];
    }
}

$capaianMap = [];
$stmtCapaian = $mysqli->prepare("SELECT rhk_id, output_hasil FROM rhk_bulanan_capaian WHERE user_id = ? AND bulan = ? AND tahun = ?");
if ($stmtCapaian) {
    $stmtCapaian->bind_param('iii', $uid, $bulan, $tahun);
    $stmtCapaian->execute();
    $resCapaian = $stmtCapaian->get_result();
    while ($c = $resCapaian->fetch_assoc()) {
        $capaianMap[(int)$c['rhk_id']] = $c['output_hasil'];
    }
    $stmtCapaian->close();
}

$allLaporanIds = [];
foreach ($grouped as $g) {
    if (empty($g['items']) || !is_array($g['items'])) continue;
    foreach ($g['items'] as $it) {
        $allLaporanIds[] = (int)$it['id'];
    }
}

$buktiMap     = [];
$globalFotoNo = 0;
if ($allLaporanIds) {
    $inPlaceholders = implode(',', array_fill(0, count($allLaporanIds), '?'));
    $stmtBukti = $mysqli->prepare(
        "SELECT id, laporan_id, nama_file, path_file
         FROM bukti_kegiatan
         WHERE laporan_id IN ({$inPlaceholders})
         ORDER BY laporan_id ASC, id ASC"
    );
    $types = str_repeat('i', count($allLaporanIds));
    $stmtBukti->bind_param($types, ...$allLaporanIds);
    $stmtBukti->execute();
    $resultBukti = $stmtBukti->get_result();
    while ($b = $resultBukti->fetch_assoc()) {
        $globalFotoNo++;
        $b['no_global'] = $globalFotoNo;
        if (!isset($buktiMap[$b['laporan_id']])) {
            $buktiMap[$b['laporan_id']] = [];
        }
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

$logoKiriPath = 'assets/images/sr-image.png';
$logoKananPath = 'assets/images/logo_kemsos.png';
$logoKiriSrc = asn_report_logo_src($logoKiriPath);
$logoKananSrc = asn_report_logo_src($logoKananPath);
$ttdPath = 'assets/images/ttd-candra.png';
$ttdSrc = file_exists(dirname(__DIR__, 2) . '/public/' . $ttdPath) ? imgToBase64($ttdPath) : '';
$ttdTanggal = tgl_hari_ini();
$tahunLaporan = $tahun;
/* Susun baris untuk template laporan bersama. */
$tplRows = [];
$lampiran = [];
foreach ($grouped as $g) {
    $tplRows[] = ['type' => 'group', 'text' => (string)($g['nama'] ?? '-')];
    foreach ($g['aksi_groups'] as $aksiGroup) {
        /* Tanpa penomoran urutan di depan nama rencana aksi. */
        $tplRows[] = ['type' => 'subgroup', 'text' => ra_clean_line($aksiGroup['nama'])];
        if (empty($aksiGroup['items'])) {
            $tplRows[] = ['type' => 'note', 'text' => 'Belum ada laporan pada rencana aksi ini.'];
            continue;
        }
        $no = 1;
        foreach ($aksiGroup['items'] as $row) {
            $tplRows[] = [
                'type' => 'item',
                'no' => $no++,
                'date' => tanggal_indonesia((string)$row['tanggal']),
                'text' => (string)($row['uraian_kegiatan'] ?? ''),
            ];
            foreach ($buktiMap[(int)$row['id']] ?? [] as $urut => $b) {
                $img = $buktiImages[(string)$b['path_file']] ?? null;
                if ($img) {
                    $lampiran[] = [
                        'urutan' => sprintf('%s|%010d|%04d', $row['tanggal'], $row['id'], $urut),
                        'date' => tanggal_indonesia((string)$row['tanggal']),
                        'img' => $img,
                        'name' => $b['nama_file'],
                    ];
                }
            }
        }
    }
    $capaParts = [];
    foreach ($g['rhk_ids'] ?? [] as $rid) {
        $txt = trim((string)($capaianMap[(int)$rid] ?? ''));
        if ($txt !== '' && !in_array($txt, $capaParts, true)) {
            $capaParts[] = $txt;
        }
    }
    $tplRows[] = ['type' => 'output', 'text' => implode("\n\n", $capaParts)];
}
/* Dokumentasi diurutkan berdasarkan tanggal kegiatan. */
usort($lampiran, function ($a, $b) {
    return strcmp($a['urutan'], $b['urutan']);
});
$tpl = [
    'fileName' => $namaFileDokumen,
    'title' => 'LAPORAN BULAN ' . strtoupper($namaBulanPanjang[$bulan]) . ' ASN P3K SEKOLAH RAKYAT',
    'bulanan' => true,
    'lampiran' => $lampiran,
    'periode' => $labelBulan,
    'intro' => [
        'Undang-Undang Nomor 20 Tahun 2023 tentang Aparatur Sipil Negara;',
        'Peraturan Pemerintah Nomor 30 Tahun 2019 tentang Penilaian Kinerja Pegawai Negeri Sipil;',
        'Peraturan Menteri Pendayagunaan Aparatur Negara dan Reformasi Birokrasi Nomor 6 Tahun 2022 tentang Pengelolaan Kinerja Pegawai Aparatur Sipil Negara;',
        'Peraturan Menteri Sosial Nomor 7 Tahun 2015 tentang Petunjuk Pelaksanaan Tunjangan Kinerja Pegawai di Lingkungan Kementerian Sosial;',
        'Peraturan Menteri Sosial Nomor 28 Tahun 2019 tentang Pengelolaan Jabatan Fungsional di Lingkungan Kementerian Sosial;',
        'Surat Edaran Kepala Badan Kepegawaian Negara Nomor 1 Tahun 2023 tentang Tata Cara Teknis Pengelolaan Kinerja Pegawai Aparatur Sipil Negara.',
    ],
    'rows' => $tplRows,
    'backUrl' => 'rekap_bulanan.php?bulan=' . (int)$bulan . '&tahun=' . (int)$tahun . ($filterRhkId > 0 ? '#rhk-' . $filterRhkId : ''),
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
