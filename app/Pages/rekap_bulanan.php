<?php
ob_start(); // kirim halaman utuh sekaligus (tidak tampil setengah jadi)
$pageTitle = 'Rekap Bulanan';

function rekap_clean_preview_text($text, $maxLength = 180) {
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string)$text)));
    if ($text === '') {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength);
    }
    return substr($text, 0, $maxLength);
}

function rekap_append_query($url, array $extraParams) {
    $parts = parse_url((string)$url);
    if ($parts === false || empty($parts['path'])) {
        return '';
    }
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    foreach ($extraParams as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    return basename($parts['path']) . (count($query) ? '?' . http_build_query($query) : '');
}

function rekap_build_preview_url($rawUrl) {
    $parts = parse_url(trim((string)$rawUrl));
    if ($parts === false || empty($parts['path'])) {
        return '';
    }

    $script = basename($parts['path']);
    $allowed = ['cetak_pdf.php', 'cetak_laporan_harian.php'];
    if (!in_array($script, $allowed, true)) {
        return '';
    }

    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }

    if ($script === 'cetak_pdf.php') {
        $bulan = isset($query['bulan']) ? (int)$query['bulan'] : 0;
        $tahun = isset($query['tahun']) ? (int)$query['tahun'] : 0;
        if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            return '';
        }
        $qs = ['bulan' => $bulan, 'tahun' => $tahun];
        if (isset($query['rhk']) && (int)$query['rhk'] > 0) {
            $qs['rhk'] = (int)$query['rhk'];
        }
        return $script . '?' . http_build_query($qs);
    }

    if (isset($query['id']) && (int)$query['id'] > 0) {
        return $script . '?' . http_build_query(['id' => (int)$query['id']]);
    }

    if (!empty($query['tanggal']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$query['tanggal'])) {
        return $script . '?' . http_build_query(['tanggal' => (string)$query['tanggal']]);
    }

    if (isset($query['bulan'], $query['tahun'])) {
        $bulan = (int)$query['bulan'];
        $tahun = (int)$query['tahun'];
        if ($bulan >= 1 && $bulan <= 12 && $tahun >= 2000 && $tahun <= 2100) {
            return $script . '?' . http_build_query(['bulan' => $bulan, 'tahun' => $tahun]);
        }
    }

    return '';
}

$previewSourceUrl = rekap_build_preview_url($_GET['preview'] ?? '');
$previewSubtitle = rekap_clean_preview_text($_GET['preview_subtitle'] ?? '');
$isPreviewMode = $previewSourceUrl !== '';
$bodyClass = '';
if ($isPreviewMode) {
    $pageTitle = 'Preview PDF';
    $bodyClass = 'pdf-preview-mode';
}

require_once __DIR__ . '/../Views/layouts/header.php';

if ($isPreviewMode) {
    /* Pratinjau hanya butuh panel viewer: lewati query rekap agar PDF segera dimuat. */
    $pdfPreview = [
        'active' => true,
        'title' => 'Pratinjau Rekap',
        'subtitle' => $previewSubtitle,
        'viewer_url' => rekap_append_query($previewSourceUrl, ['output' => 'pdf']),
        'download_url' => rekap_append_query($previewSourceUrl, ['output' => 'pdf', 'download' => 1]),
        'print_url' => rekap_append_query($previewSourceUrl, ['viewer' => 1]),
    ];
    require __DIR__ . '/../Views/partial/pdf_preview_panel.php';
    require_once __DIR__ . '/../Views/layouts/footer.php';
    return;
}

$uid = current_user_id();
$bulan = (int)($_GET['bulan'] ?? date('m'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
$startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
$endDate = date('Y-m-t', strtotime($startDate));
$namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$labelBulan = $namaBulan[$bulan] . ' ' . $tahun;

function ensure_rhk_schema_ready($mysqli) {
    if (function_exists('asn_schema_is_current') && asn_schema_is_current()) {
        return;
    }
    $rhkCols = [];
    $rhkColsRes = $mysqli->query('DESCRIBE rencana_hasil_kerja');
    if ($rhkColsRes) {
        while ($row = $rhkColsRes->fetch_assoc()) {
            $rhkCols[$row['Field']] = true;
        }
        $rhkColsRes->free();
    }
    if (!isset($rhkCols['bulan'])) {
        @$mysqli->query("ALTER TABLE rencana_hasil_kerja ADD COLUMN bulan TINYINT NOT NULL DEFAULT 0 COMMENT '0=Semua Bulan, 1-12=Januari-Desember' AFTER tahun");
        @$mysqli->query("ALTER TABLE rencana_hasil_kerja ADD INDEX idx_rhk_bulan_tahun (user_id, bulan, tahun)");
    }

    $raTableExists = false;
    $raColsRes = $mysqli->query('DESCRIBE rencana_aksi');
    if ($raColsRes) {
        $raTableExists = true;
        $raColsRes->free();
    }
    if (!$raTableExists) {
        @$mysqli->query("CREATE TABLE rencana_aksi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            rhk_id INT NOT NULL,
            bulan TINYINT NOT NULL,
            tahun YEAR NOT NULL,
            indikator TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_ra_rhk_bulan_tahun (rhk_id, bulan, tahun),
            INDEX idx_ra_rhk (rhk_id),
            CONSTRAINT fk_ra_rhk FOREIGN KEY (rhk_id)
                REFERENCES rencana_hasil_kerja(id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}

ensure_rhk_schema_ready($mysqli);

/* ============================================================
   1) AUTO-MIGRASI: Tabel `rhk_bulanan_capaian` (capaian PER RHK PER BULAN)
      Composite PRIMARY KEY: (user_id, rhk_id, bulan, tahun)
      = 1 record per (User X RHK X Bulan X Tahun)
   ============================================================ */
(function ($mysqli) {
    static $done = false;
    if ($done) return; $done = true;
    if (function_exists('asn_schema_is_current') && asn_schema_is_current()) return;
    @$mysqli->query("CREATE TABLE IF NOT EXISTS rhk_bulanan_capaian (
        user_id INT NOT NULL,
        rhk_id INT NOT NULL,
        bulan TINYINT UNSIGNED NOT NULL,
        tahun SMALLINT UNSIGNED NOT NULL,
        output_hasil TEXT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, rhk_id, bulan, tahun),
        KEY idx_capaian_user_tahun (user_id, tahun, bulan)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
})($mysqli);

/* ============================================================
   2) HANDLER POST: Simpan / Update Capaian RHK Bulanan
   ============================================================ */
$flashMsg = '';
$flashType = 'success';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_capaian_rhk') {
    $__rhkId = (int)($_POST['rhk_id'] ?? 0);
    $__bulan  = (int)($_POST['bulan'] ?? 0);
    $__tahun  = (int)($_POST['tahun'] ?? 0);
    $__output = trim($_POST['output_hasil'] ?? '');
    if ($__rhkId > 0 && $__bulan >= 1 && $__bulan <= 12 && $__tahun > 2000) {
        $__stmt = $mysqli->prepare("INSERT INTO rhk_bulanan_capaian (user_id, rhk_id, bulan, tahun, output_hasil)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE output_hasil = VALUES(output_hasil), updated_at = CURRENT_TIMESTAMP");
        if ($__stmt) {
            $__outputDb = $__output === '' ? null : $__output;
            $__stmt->bind_param('iiiis', $uid, $__rhkId, $__bulan, $__tahun, $__outputDb);
            if ($__stmt->execute()) {
                $flashMsg = 'Output/Hasil RHK berhasil diperbarui.';
            } else {
                $flashMsg = 'Gagal menyimpan: ' . $mysqli->error;
                $flashType = 'danger';
            }
            $__stmt->close();
        } else {
            $flashMsg = 'Kesalahan kueri sistem.';
            $flashType = 'danger';
        }
    } else {
        $flashMsg = 'Parameter simpan tidak lengkap.';
        $flashType = 'warning';
    }
}

$stmt = $mysqli->prepare('SELECT r.id AS rhk_id, r.nama_rhk, r.indikator,
                                 ra.id AS rencana_aksi_id, ra.urutan AS ra_urutan,
                                 COALESCE(NULLIF(ra.indikator,\'\'), NULLIF(r.indikator,\'\'), r.nama_rhk) AS label_rencana_aksi,
                                 lh.id, lh.tanggal, lh.uraian_kegiatan, lh.jam_mulai, lh.jam_selesai, lh.jumlah_kegiatan, lh.hasil
                          FROM laporan_harian lh
                          LEFT JOIN rencana_hasil_kerja r ON lh.rhk_id = r.id
                          LEFT JOIN rencana_aksi ra ON ra.id = lh.rencana_aksi_id
                          WHERE lh.user_id = ? AND lh.tanggal BETWEEN ? AND ?
                          ORDER BY r.nama_rhk ASC, ra.urutan ASC, ra.id ASC, lh.tanggal ASC');
$stmt->bind_param('iss', $uid, $startDate, $endDate);
$stmt->execute();
$res = $stmt->get_result();
$grouped = [];
while ($row = $res->fetch_assoc()) {
    $namaRHK = trim((string)($row['nama_rhk'] ?? ''));
    $rhkIdI = (int)($row['rhk_id'] ?? 0);
    if ($namaRHK !== '') {
        $keyL1 = '__rhk__' . mb_strtolower($namaRHK);
    } else {
        $keyL1 = $rhkIdI > 0 ? (string)$rhkIdI : '0';
    }
    if (!isset($grouped[$keyL1])) {
        $grouped[$keyL1] = [
            'nama' => $namaRHK !== '' ? $namaRHK : '(Tidak ada RHK)',
            'rhk_ids' => [],
            'rencana_aksi' => [],
            'total' => 0
        ];
    }
    if ($rhkIdI > 0 && !in_array($rhkIdI, $grouped[$keyL1]['rhk_ids'], true)) {
        $grouped[$keyL1]['rhk_ids'][] = $rhkIdI;
    }
    $raIdI = (int)($row['rencana_aksi_id'] ?? 0);
    $keyRA = $raIdI > 0 ? 'ra-' . $raIdI : 'ra-0';
    $namaAksi = trim((string)($row['label_rencana_aksi'] ?? ''));
    if ($namaAksi === '') {
        $namaAksi = $raIdI > 0 ? '-' : '(Tanpa rencana aksi)';
    }
    if (!isset($grouped[$keyL1]['rencana_aksi'][$keyRA])) {
        $grouped[$keyL1]['rencana_aksi'][$keyRA] = [
            'name' => $raIdI > 0 ? ra_display_name($namaAksi, $row['ra_urutan'] ?? 0) : '(Tanpa rencana aksi)',
            'items' => [],
            'urutan' => $raIdI > 0 ? (int)($row['ra_urutan'] ?? 0) : 0,
            'id' => $raIdI
        ];
    }
    $grouped[$keyL1]['rencana_aksi'][$keyRA]['items'][] = $row;
    $grouped[$keyL1]['total']++;
}
$stmt->close();
if (function_exists('ra_merge_month_groups')) {
    ra_merge_month_groups($grouped, ra_list_for_month($mysqli, $uid, $bulan, $tahun), 'rencana_aksi', 'name');
}

ra_urutkan_rhk($grouped, ra_nomor_rhk($mysqli, $uid));
require_once __DIR__ . '/../helpers/drive_folder.php';

/* ============================================================
   3) PRELOAD Capaian RHK untuk BULAN & TAHUN ini (semua group)
      $capaianMap[rhk_id] = output_hasil / NULL jika belum isi
   ============================================================ */
$capaianMap = [];
$stmtC = $mysqli->prepare("SELECT rhk_id, output_hasil FROM rhk_bulanan_capaian WHERE user_id = ? AND bulan = ? AND tahun = ?");
if ($stmtC) {
    $stmtC->bind_param('iii', $uid, $bulan, $tahun);
    $stmtC->execute();
    $resC = $stmtC->get_result();
    while ($c = $resC->fetch_assoc()) {
        $capaianMap[(int)$c['rhk_id']] = $c['output_hasil'];
    }
    $stmtC->close();
}

$allLaporanIds = [];
foreach ($grouped as $g) {
    if (empty($g['rencana_aksi']) || !is_array($g['rencana_aksi'])) {
        continue;
    }
    foreach ($g['rencana_aksi'] as $ra) {
        if (empty($ra['items']) || !is_array($ra['items'])) {
            continue;
        }
        foreach ($ra['items'] as $it) {
            $allLaporanIds[] = (int)$it['id'];
        }
    }
}
$buktiMap = [];
$globalFotoCounter = 0;
if ($allLaporanIds) {
    $inPh = implode(',', array_fill(0, count($allLaporanIds), '?'));
    $stmtB = $mysqli->prepare("SELECT id, laporan_id, nama_file, path_file FROM bukti_kegiatan WHERE laporan_id IN ($inPh) ORDER BY laporan_id ASC, id ASC");
    $types = str_repeat('i', count($allLaporanIds));
    $stmtB->bind_param($types, ...$allLaporanIds);
    $stmtB->execute();
    $resB = $stmtB->get_result();
    while ($b = $resB->fetch_assoc()) {
        $globalFotoCounter++;
        $b['no_global'] = $globalFotoCounter;
        if (!isset($buktiMap[$b['laporan_id']])) $buktiMap[$b['laporan_id']] = [];
        $buktiMap[$b['laporan_id']][] = $b;
    }
    $stmtB->close();
}

$previewViewerUrl = $isPreviewMode ? rekap_append_query($previewSourceUrl, ['output' => 'pdf']) : '';
$previewDownloadUrl = $isPreviewMode ? rekap_append_query($previewSourceUrl, ['output' => 'pdf', 'download' => 1]) : '';
/* Halaman HTML rekap tanpa auto-print — dipakai untuk mencetak dari toolbar viewer. */
$previewPrintUrl = $isPreviewMode ? rekap_append_query($previewSourceUrl, ['viewer' => 1]) : '';
?>

<?php if ($isPreviewMode): ?>
<?php
$pdfPreview = [
    'active' => true,
    'title' => 'Pratinjau Rekap',
    'subtitle' => $previewSubtitle,
    'viewer_url' => $previewViewerUrl,
    'download_url' => $previewDownloadUrl,
    'print_url' => $previewPrintUrl
];
require __DIR__ . '/../Views/partial/pdf_preview_panel.php';
?>
<?php else: ?>
<?php
$_pdfUrl = 'cetak_pdf.php?bulan=' . $bulan . '&tahun=' . $tahun;
$_subPdf = 'Periode: ' . $labelBulan;
$_onclickPdf = 'return openPreviewLaporan(' . json_encode($_pdfUrl, JSON_UNESCAPED_UNICODE) . ',' . json_encode($_subPdf, JSON_UNESCAPED_UNICODE) . ')';
?>
<!-- Kepala halaman: judul, periode, dan cetak dalam satu blok -->
<header class="rk-head">
    <div class="rk-head__judul">
        <h2>Rekap <?= htmlspecialchars($labelBulan) ?></h2>
        <p><?= $_namaUser ?> · <?= htmlspecialchars($currUser['jabatan'] ?? 'ASN') ?></p>
    </div>
    <div class="rk-filter">
        <a href="#" class="md-btn md-btn--primary rk-filter__cetak" data-cetak="semua" onclick='<?= htmlspecialchars($_onclickPdf, ENT_QUOTES, 'UTF-8') ?>'>
            <i class="bi bi-printer"></i>Cetak PDF
        </a>
    </div>
</header>

<?php if (!empty($flashMsg)):
    $flashTypeClass = $flashType === 'success' ? 'success' : ($flashType === 'danger' ? 'danger' : 'warning');
?>
<div class="md-alert md-alert--<?= $flashTypeClass ?> md-sp-4" role="alert">
    <span class="md-alert__icon"><i class="bi bi-<?= $flashType === 'success' ? 'check-circle' : ($flashType === 'danger' ? 'exclamation-triangle' : 'info-circle') ?>"></i></span>
    <div><div class="md-alert__text"><?= htmlspecialchars($flashMsg) ?></div></div>
</div>
<?php endif; ?>

<?php if (empty($grouped)): ?>
    <div class="md-empty">
        <div class="md-empty__icon"><i class="bi bi-calendar-x"></i></div>
        <h5 class="md-empty__title">Belum ada laporan bulan <?= htmlspecialchars($labelBulan) ?></h5>
        <button type="button" class="md-btn md-btn--primary" data-bs-toggle="modal" data-bs-target="#tambahLaporanModal">
            <i class="bi bi-plus-lg"></i>Buat Laporan Baru
        </button>
    </div>
<?php else: ?>

<?php $noRHK = 1; foreach ($grouped as $g):
    $n = (int)$g['total'];
    $sumQty = 0;
    foreach ($g['rencana_aksi'] as $igSub) {
        foreach ($igSub['items'] as $itSub) {
            $sumQty += (int)$itSub['jumlah_kegiatan'];
        }
    }
    $rhkIdsG = array_values(array_filter(array_map('intval', $g['rhk_ids'])));
    $rhkIdCap = isset($rhkIdsG[0]) ? (int)$rhkIdsG[0] : 0;
    $capaParts = [];
    foreach ($rhkIdsG as $ridI) {
        $txtCap = isset($capaianMap[$ridI]) ? (string)$capaianMap[$ridI] : '';
        if (trim($txtCap) !== '' && !in_array($txtCap, $capaParts, true)) {
            $capaParts[] = $txtCap;
        }
    }
    $capaianRHK = count($capaParts) > 0 ? implode("\n\n", $capaParts) : null;
    $adaOutput = $capaianRHK !== null && trim($capaianRHK) !== '';
    $_onclickPdfRhk = '';
    if ($rhkIdCap > 0) {
        $_pdfUrlRhk = 'cetak_pdf.php?bulan=' . $bulan . '&tahun=' . $tahun . '&rhk=' . $rhkIdCap;
        $_subPdfRhk = 'Periode: ' . $labelBulan . ($g['no'] ? ' · RHK #' . $g['no'] : '');
        $_onclickPdfRhk = 'return openPreviewLaporan(' . json_encode($_pdfUrlRhk, JSON_UNESCAPED_UNICODE) . ',' . json_encode($_subPdfRhk, JSON_UNESCAPED_UNICODE) . ')';
    }
?>
<section class="rk-rhk" id="rhk-section-<?= $noRHK ?>">
    <?php if ($rhkIdCap > 0): ?><span id="rhk-<?= $rhkIdCap ?>"></span><?php endif; ?>
    <?php
    $jmlFoto = 0;
    foreach ($g['rencana_aksi'] as $igF) {
        foreach ($igF['items'] as $itF) {
            $jmlFoto += count($buktiMap[(int)$itF['id']] ?? []);
        }
    }
    /* Tetap terbuka setelah menyimpan Output untuk RHK ini. */
    $terbuka = in_array((int)($_POST['rhk_id'] ?? 0), $rhkIdsG, true);
    ?>
    <div class="rk-rhk__head">
        <h3 class="rk-rhk__judul">
            <button type="button" class="rk-lipat" aria-expanded="<?= $terbuka ? 'true' : 'false' ?>" aria-controls="rk-isi-<?= $noRHK ?>">
                <span class="rk-lipat__panah" aria-hidden="true"></span>
                <span class="rk-lipat__teks">
                    <span class="rk-lipat__nama"><span class="rk-rhk__no">RHK<?= $g['no'] ? ' #' . (int)$g['no'] : '' ?></span><?= htmlspecialchars($g['nama']) ?></span>
                    <small><?= $n ?> kegiatan · <?= count($g['rencana_aksi']) ?> rencana aksi · volume <?= (int)$sumQty ?> · <?= $jmlFoto ?> foto</small>
                </span>
            </button>
        </h3>
        <div class="rk-rhk__aksi">
            <?php if ($_onclickPdfRhk !== ''): ?>
                <a href="#" class="rk-ikon" title="Cetak RHK" aria-label="Cetak RHK" data-cetak="rhk"
                   onclick='<?= htmlspecialchars($_onclickPdfRhk, ENT_QUOTES, 'UTF-8') ?>'>
                    <i class="bi bi-printer" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
            <?php
            /* Tautan Drive tersimpan setelah laporan RHK ini pernah dikirim. */
            $kirimRhk = $rhkIdCap > 0 ? asn_drive_kiriman($mysqli, $uid, asn_drive_kunci($_pdfUrlRhk)) : null;
            $tautanRhk = (string)($kirimRhk['tautan'] ?? '');
            $judulTautan = $tautanRhk !== '' ? 'Salin link Google Drive' : 'Belum dikirim ke Google Drive';
            ?>
            <button type="button" class="rk-ikon rk-ikon--drive" title="<?= $judulTautan ?>" aria-label="<?= $judulTautan ?>"
                    data-salin="<?= htmlspecialchars($tautanRhk, ENT_QUOTES, 'UTF-8') ?>"<?= $tautanRhk === '' ? ' disabled' : '' ?>>
                <i class="bi bi-link-45deg" aria-hidden="true"></i>
            </button>
            <button type="button" class="rk-ikon" title="<?= $adaOutput ? 'Edit Output' : 'Tambah Output' ?>" aria-label="<?= $adaOutput ? 'Edit Output' : 'Tambah Output' ?>"
                    data-bs-toggle="modal" data-bs-target="#modalCapaianRHK"
                    data-rhk-id="<?= $rhkIdCap ?>"
                    data-nama-rhk="<?= htmlspecialchars($g['nama'], ENT_QUOTES) ?>"
                    data-bulan="<?= $bulan ?>" data-tahun="<?= $tahun ?>"
                    data-output="<?= $adaOutput ? htmlspecialchars($capaianRHK, ENT_QUOTES, 'UTF-8') : '' ?>">
                <i class="bi bi-<?= $adaOutput ? 'pencil-square' : 'plus-circle' ?>" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div class="rk-isi" id="rk-isi-<?= $noRHK ?>"<?= $terbuka ? '' : ' hidden' ?>>
    <?php if ($adaOutput): ?>
    <div class="rk-output"><strong>Output:</strong> <?= nl2br(htmlspecialchars($capaianRHK)) ?></div>
    <?php endif; ?>

    <?php foreach ($g['rencana_aksi'] as $ig):
        $itemsRA = is_array($ig['items']) ? $ig['items'] : [];
        usort($itemsRA, function ($a, $b) {
            $cmp = strcmp((string)($a['tanggal'] ?? ''), (string)($b['tanggal'] ?? ''));
            if ($cmp !== 0) return $cmp;
            return strcmp((string)($a['jam_mulai'] ?? ''), (string)($b['jam_mulai'] ?? ''));
        });
    ?>
    <div class="rk-aksi">
        <h4><?= htmlspecialchars($ig['name']) ?></h4>
        <?php if (!$itemsRA): ?>
            <p class="rk-kosong">Belum ada laporan.</p>
        <?php else: ?>
        <ul class="rk-list">
            <?php foreach ($itemsRA as $row):
                $mulai = substr((string)($row['jam_mulai'] ?? ''), 0, 5);
                $selesai = substr((string)($row['jam_selesai'] ?? ''), 0, 5);
                $tglObj = DateTime::createFromFormat('Y-m-d', (string)$row['tanggal']);
            ?>
            <li>
                <span class="rk-list__tgl"><?= $tglObj ? $tglObj->format('d') . ' ' . substr($namaBulan[(int)$tglObj->format('n')], 0, 3) : htmlspecialchars((string)$row['tanggal']) ?></span>
                <span class="rk-list__uraian"><?= nl2br(htmlspecialchars($row['uraian_kegiatan'] ?? '')) ?></span>
                <span class="rk-list__jam">
                    <?= htmlspecialchars($mulai . '–' . $selesai) ?>
                    <?php if ((int)$row['jumlah_kegiatan'] > 1): ?> · <?= (int)$row['jumlah_kegiatan'] ?>×<?php endif; ?>
                </span>
                <?php $listFoto = $buktiMap[(int)$row['id']] ?? []; ?>
                <span class="rk-list__foto">
                    <?php foreach ($listFoto as $bk): $src = htmlspecialchars($bk['path_file']); ?>
                    <a href="<?= $src ?>" target="_blank" rel="noopener" title="<?= htmlspecialchars($bk['nama_file']) ?>">
                        <img src="<?= $src ?>" alt="Dokumentasi <?= htmlspecialchars($bk['nama_file']) ?>" loading="lazy">
                    </a>
                    <?php endforeach; ?>
                </span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    </div>
</section>
<?php $noRHK++; endforeach; ?>

<?php endif; ?>

<script>
(function () {
    function atur(tombol, buka) {
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        document.getElementById(tombol.getAttribute('aria-controls')).hidden = !buka;
    }
    document.querySelectorAll('.rk-lipat').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            atur(tombol, tombol.getAttribute('aria-expanded') !== 'true');
        });
    });
    /* Cetak ditahan selama Output RHK belum diisi. */
    function belumAdaOutput(kartu) {
        var t = kartu.querySelector('[data-bs-target="#modalCapaianRHK"]');
        return !!t && Number(t.getAttribute('data-rhk-id')) > 0 && !(t.getAttribute('data-output') || '').trim();
    }
    document.addEventListener('click', function (e) {
        var cetak = e.target.closest && e.target.closest('[data-cetak]');
        if (!cetak) return;
        var kartu = cetak.getAttribute('data-cetak') === 'rhk'
            ? [cetak.closest('.rk-rhk')]
            : Array.prototype.slice.call(document.querySelectorAll('.rk-rhk'));
        var kurang = kartu.filter(belumAdaOutput);
        if (!kurang.length) return;
        e.preventDefault();
        e.stopPropagation(); /* pratinjau tidak dibuka */
        var nomor = kurang.map(function (k) { return k.querySelector('.rk-rhk__no').textContent.trim(); });
        window.alert('Output belum ditambahkan untuk ' + nomor.join(', ') + '. Tekan tombol Tambah Output (ikon +) terlebih dahulu, lalu cetak kembali.');
        kurang[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        kurang[0].querySelector('[data-bs-target="#modalCapaianRHK"]').focus({ preventScroll: true });
    }, true);

    /* Salin link Google Drive; ikon berubah centang sebentar sebagai tanda berhasil. */
    document.querySelectorAll('[data-salin]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var tautan = tombol.getAttribute('data-salin');
            var ikon = tombol.querySelector('i');
            var manual = function () { window.prompt('Salin link berikut:', tautan); };
            if (!navigator.clipboard) return manual();
            navigator.clipboard.writeText(tautan).then(function () {
                ikon.className = 'bi bi-check2';
                setTimeout(function () { ikon.className = 'bi bi-link-45deg'; }, 1500);
            }, manual);
        });
    });

    /* Tautan #rhk-<id> (mis. kembali dari cetak) langsung membuka RHK tersebut. */
    var jangkar = /^#rhk-\d+$/.test(window.location.hash) && document.querySelector(window.location.hash);
    if (jangkar) {
        var t = jangkar.closest('.rk-rhk').querySelector('.rk-lipat');
        if (t) atur(t, true);
    }
})();
</script>

<!-- ============================================================
     MODAL GLOBAL: Tambah / Edit Output/Hasil PER RHK PER BULAN
     ============================================================ -->
<div class="modal fade md-modal" id="modalCapaianRHK" tabindex="-1" aria-labelledby="modalCapaianLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable md-modal__dialog md-modal__dialog--md">
        <div class="modal-content md-modal__content">
            <form method="POST" action="" id="formCapaianRHK" data-guard-submit>
                <input type="hidden" name="aksi" value="simpan_capaian_rhk">
                <input type="hidden" name="rhk_id" id="cap_rhk_id" value="">
                <input type="hidden" name="bulan"  id="cap_bulan" value="">
                <input type="hidden" name="tahun"  id="cap_tahun" value="">
                <div class="modal-header md-modal__header">
                    <div>
                        <h5 class="md-modal__title" id="modalCapaianLabel">Output / Hasil Rencana Hasil Kerja (RHK)</h5>
                        <p class="md-modal__subtitle" id="cap_subtitle">Periode</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body md-modal__body">
                    <div class="md-form-section">
                        <div class="md-form-section__title"><i class="bi bi-trophy" aria-hidden="true"></i> Capaian RHK</div>
                        <div class="md-field">
                            <label class="md-label md-label--req" for="cap_output">Isi Output / Hasil Capaian RHK</label>
                            <textarea name="output_hasil" id="cap_output" rows="7"
                                      class="md-textarea"
                                      placeholder="Output bulan ini"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer md-modal__footer">
                    <button type="button" class="md-btn md-btn--ghost" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle" aria-hidden="true"></i> Batal
                    </button>
                    <button type="submit" class="md-btn md-btn--primary">
                        <i class="bi bi-save" aria-hidden="true"></i> Simpan Capaian RHK
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var mdl = document.getElementById('modalCapaianRHK');
    if (!mdl) return;
    var fRhk   = document.getElementById('cap_rhk_id');
    var fBln   = document.getElementById('cap_bulan');
    var fThn   = document.getElementById('cap_tahun');
    var fOut   = document.getElementById('cap_output');
    var lbl    = document.getElementById('modalCapaianLabel');
    var sub    = document.getElementById('cap_subtitle');
    var bulanNama = <?= json_encode($namaBulan, JSON_UNESCAPED_UNICODE) ?>;

    mdl.addEventListener('show.bs.modal', function (ev) {
        var btn = ev.relatedTarget;
        if (!btn) return;
        var rhkId = btn.getAttribute('data-rhk-id');
        var nama  = btn.getAttribute('data-nama-rhk') || 'RHK';
        var bln   = parseInt(btn.getAttribute('data-bulan') || '0', 10);
        var thn   = parseInt(btn.getAttribute('data-tahun') || '0', 10);
        var out   = btn.getAttribute('data-output') || '';

        fRhk.value = rhkId || '';
        fBln.value = isNaN(bln) ? '' : bln;
        fThn.value = isNaN(thn) ? '' : thn;
        fOut.value = out.replace(/\\n/g, '\n');
        lbl.textContent = 'Output / Hasil: ' + nama;
        sub.textContent = 'Periode: ' + (bulanNama[bln] || '') + ' ' + (thn || '');
    });
    mdl.addEventListener('shown.bs.modal', function () { try { fOut.focus(); } catch(e) {} });
})();
</script>

<?php
/* Opsi Rencana Aksi untuk modal "Tambah Data Laporan Harian" (periode bulan/tahun aktif) */
$today = (new DateTime())->format('Y-m-d');
$listRHK = [];
$listRHK = function_exists('ra_options_for_period')
    ? ra_options_for_period($mysqli, $uid, $bulan, $tahun)
    : [];

require __DIR__ . '/../Views/partial/modal_tambah_laporan.php';
?>
<?php endif; ?>

<?php require_once __DIR__ . '/../Views/layouts/footer.php'; ?>
<?php if (!$isPreviewMode): ?>
<script>
/* Siapkan foto laporan di latar belakang agar tombol Cetak terasa cepat. */
window.addEventListener('load', function () {
    setTimeout(function () { fetch('siapkan_foto.php?bulan=<?= (int)$bulan ?>&tahun=<?= (int)$tahun ?>', { credentials: 'same-origin' }).catch(function () {}); }, 400);
});
</script>
<script>
(function () {
    /* Modal Tambah Laporan di halaman rekap: sinkronkan Rencana Aksi mengikuti tanggal */
    var updater = window.__updateRHKSelectByTanggal || null;
    var mdlEl = document.getElementById('tambahLaporanModal');
    var mT = document.getElementById('mdTanggal');
    var mR = document.getElementById('mdRHK');
    var mEmpty = document.getElementById('mdRHKEmpty');
    var mEmptyLink = document.getElementById('mdRHKEmptyLink');
    function mTrigger() { if (updater && mT && mR) return updater(mT, mR, mEmpty, mEmptyLink); return Promise.resolve(false); }
    if (mT && mR) {
        mT.addEventListener('change', function () { mTrigger(); });
        mT.addEventListener('blur', function () { mTrigger(); });
    }
    if (mdlEl && typeof bootstrap !== 'undefined' && bootstrap && bootstrap.Modal) {
        mdlEl.addEventListener('shown.bs.modal', function () {
            setTimeout(function () { mTrigger(); }, 60);
        });
        mdlEl.addEventListener('hide.bs.modal', function () {
            if (mT) {
                var dft = mT.getAttribute('data-default');
                if (dft) { mT.value = dft; }
            }
            if (mR) { mR.selectedIndex = 0; }
        });
    }
})();
</script>
<script>
    // app.js dimuat di footer, jadi inisialisasi pratinjau foto menunggu DOM siap.
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof setupImagePreview === 'function') {
            setupImagePreview('bukti_input_modal', 'bukti_preview_modal', 5);
        }
    });
</script>
<?php endif; ?>
