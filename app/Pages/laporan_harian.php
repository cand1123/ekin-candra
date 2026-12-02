<?php
ob_start(); // kirim halaman utuh sekaligus (tidak tampil setengah jadi)
$pageTitle = 'Laporan Harian - Sistem Laporan ASN';

/* Jalur lama `?aksi=tambah` dialihkan ke modal di halaman daftar. */
if (isset($_GET['aksi']) && $_GET['aksi'] === 'tambah') {
    $qsTambah = ['tambah' => 1];
    if (isset($_GET['error'])) {
        $qsTambah['error'] = (int)$_GET['error'];
    }
    header('Location: laporan_harian.php?' . http_build_query($qsTambah));
    exit;
}

function laporan_harian_clean_preview_text($text, $maxLength = 180)
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string)$text)));
    if ($text === '') {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength);
    }
    return substr($text, 0, $maxLength);
}

function laporan_harian_append_query($url, array $extraParams)
{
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

function laporan_harian_build_preview_url($rawUrl)
{
    $parts = parse_url(trim((string)$rawUrl));
    if ($parts === false || empty($parts['path'])) {
        return '';
    }

    $script = basename($parts['path']);
    $allowed = ['cetak_laporan_harian.php', 'cetak_pdf.php'];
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

function laporan_harian_format_durasi($detik)
{
    $detik = max(0, (int)$detik);
    $jam = (int)floor($detik / 3600);
    $mnt = (int)floor(($detik - ($jam * 3600)) / 60);
    if ($jam === 0 && $mnt === 0) {
        return '0 menit';
    }
    if ($jam === 0) {
        return $mnt . ' menit';
    }
    if ($mnt === 0) {
        return $jam . ' jam';
    }
    return $jam . ' jam ' . $mnt . ' menit';
}

function laporan_harian_label_rencana(array $row)
{
    foreach (['label_rencana_aksi', 'indikator', 'nama_rhk'] as $key) {
        $label = trim((string)($row[$key] ?? ''));
        if ($label !== '') {
            return $label;
        }
    }
    return '-';
}

function ensure_rhk_schema_ready($mysqli)
{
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
        @$mysqli->query('ALTER TABLE rencana_hasil_kerja ADD INDEX idx_rhk_bulan_tahun (user_id, bulan, tahun)');
    }

    $raColsRes = $mysqli->query('DESCRIBE rencana_aksi');
    if ($raColsRes) {
        $raColsRes->free();
        return;
    }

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

function fetch_rhk_options_for_period($mysqli, $uid, $bulanRHK, $tahunRHK)
{
    if (!function_exists('ra_options_for_period')) {
        return [];
    }
    return ra_options_for_period($mysqli, $uid, $bulanRHK, $tahunRHK);
}

$previewSourceUrl = laporan_harian_build_preview_url($_GET['preview'] ?? '');
$previewSubtitle = laporan_harian_clean_preview_text($_GET['preview_subtitle'] ?? '');
$isPreviewMode = $previewSourceUrl !== '';
$bodyClass = '';
if ($isPreviewMode) {
    $pageTitle = 'Preview PDF - Sistem Laporan ASN';
    $bodyClass = 'pdf-preview-mode';
}

require_once __DIR__ . '/../Views/layouts/header.php';

if ($isPreviewMode) {
    /* Pratinjau hanya butuh panel viewer: lewati query daftar agar PDF segera dimuat. */
    $pdfPreview = [
        'active' => true,
        'title' => 'Pratinjau Laporan',
        'subtitle' => $previewSubtitle,
        'viewer_url' => laporan_harian_append_query($previewSourceUrl, ['output' => 'pdf']),
        'download_url' => laporan_harian_append_query($previewSourceUrl, ['output' => 'pdf', 'download' => 1]),
        'print_url' => laporan_harian_append_query($previewSourceUrl, ['viewer' => 1]),
    ];
    require __DIR__ . '/../Views/partial/pdf_preview_panel.php';
    require_once __DIR__ . '/../Views/layouts/footer.php';
    return;
}

$uid = current_user_id();
ensure_rhk_schema_ready($mysqli);

$today = (new DateTime())->format('Y-m-d');
$namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/* Alur: Menu Kegiatan > pilih bulan aktif > masuk ke bulan tersebut.
   ?bulan=YYYY-MM membuka bulan itu; ?tanggal=YYYY-MM-DD membuka bulan dari tanggal tersebut.
   Tanpa keduanya, halaman menampilkan pilihan bulan aktif. */
$paramBulan = trim((string)($_GET['bulan'] ?? ''));
$filter_tanggal = trim((string)($_GET['tanggal'] ?? ''));
if ($filter_tanggal === '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $paramBulan)) {
    $filter_tanggal = substr($today, 0, 7) === $paramBulan ? $today : $paramBulan . '-01';
}
if ($filter_tanggal === '') {
    require __DIR__ . '/../Views/partial/pilih_bulan_kegiatan.php';
    require_once __DIR__ . '/../Views/layouts/footer.php';
    return;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_tanggal)) {
    $filter_tanggal = $today;
} else {
    $dt = DateTime::createFromFormat('Y-m-d', $filter_tanggal);
    if (!$dt || $dt->format('Y-m-d') !== $filter_tanggal) {
        $filter_tanggal = $today;
    }
}

$filterMode = 'tanggal';
$filter_bulan = (int)DateTime::createFromFormat('Y-m-d', $filter_tanggal)->format('m');
$filter_tahun = (int)DateTime::createFromFormat('Y-m-d', $filter_tanggal)->format('Y');
$tanggalDefault = $filter_tanggal;
$startDate = $filter_tanggal;
$endDate = $filter_tanggal;

$listRHK = fetch_rhk_options_for_period($mysqli, $uid, $filter_bulan, $filter_tahun);

/* Minggu (Senin–Minggu) yang memuat tanggal terpilih. */
$dtSenin = DateTime::createFromFormat('!Y-m-d', $filter_tanggal);
$dtSenin->modify('-' . ((int)$dtSenin->format('N') - 1) . ' days');
$dtMinggu = clone $dtSenin;
$dtMinggu->modify('+6 days');
$startDate = $dtSenin->format('Y-m-d');
$endDate = $dtMinggu->format('Y-m-d');

$whereClause = 'lh.user_id = ? AND lh.tanggal BETWEEN ? AND ?';
$types = 'iss';
$params = [$uid, $startDate, $endDate];

$sql = "SELECT lh.id, lh.tanggal, lh.uraian_kegiatan, lh.jam_mulai, lh.jam_selesai, lh.jumlah_kegiatan, lh.hasil,
               r.nama_rhk, r.indikator,
               COALESCE(NULLIF(ra.indikator, ''), NULLIF(r.indikator, ''), r.nama_rhk) AS label_rencana_aksi,
               (SELECT COUNT(*) FROM bukti_kegiatan bk WHERE bk.laporan_id = lh.id) AS jml_bukti
        FROM laporan_harian lh
        LEFT JOIN rencana_hasil_kerja r ON lh.rhk_id = r.id
        LEFT JOIN rencana_aksi ra ON ra.id = lh.rencana_aksi_id
        WHERE {$whereClause}
        ORDER BY lh.tanggal ASC, lh.jam_mulai ASC, lh.id ASC";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

/* Ringkasan minggu dihitung dari hasil query di atas (tanpa query tambahan ke database). */
$totalLaporan = 0;
$totalKegiatan = 0;
$totalDetikDurasi = 0;
$daftarLaporan = [];
while ($row = $result->fetch_assoc()) {
    $daftarLaporan[] = $row;
    $totalLaporan++;
    $totalKegiatan += (int)$row['jumlah_kegiatan'];
    if (
        preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', trim((string)$row['jam_mulai']), $mm)
        && preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', trim((string)$row['jam_selesai']), $ms)
    ) {
        $detikA = ((int)$mm[1] * 3600) + ((int)$mm[2] * 60) + ((int)($mm[3] ?? 0));
        $detikB = ((int)$ms[1] * 3600) + ((int)$ms[2] * 60) + ((int)($ms[3] ?? 0));
        if ($detikB > $detikA) {
            $totalDetikDurasi += ($detikB - $detikA);
        }
    }
}
$result->data_seek(0);

$labelDurasi = laporan_harian_format_durasi($totalDetikDurasi);

/* Status submit BKN; null = gagal dibaca, sehingga label dan tombolnya disembunyikan. */
require_once __DIR__ . '/../helpers/bkn_status.php';
require_once __DIR__ . '/../helpers/drive_folder.php';
$statusBkn = asn_bkn_status($mysqli, $uid, $startDate, $endDate);
$tautanDrive = asn_drive_tautan_harian($mysqli, $uid, $daftarLaporan);

$dtLap = DateTime::createFromFormat('Y-m-d', $tanggalDefault);

/* Bulan terpilih: hanya tanggal di bulan ini yang dapat diisi dan dituju. */
$awalBulan = $dtLap->format('Y-m-01');
$akhirBulan = $dtLap->format('Y-m-t');
$kodeBulan = $dtLap->format('Y-m');
$labelBulanPilih = $namaBulan[(int)$dtLap->format('n')] . ' ' . $dtLap->format('Y');
$hariIniDiBulan = ($today >= $awalBulan && $today <= $akhirBulan);
$adaMingguPrev = $startDate > $awalBulan;
$adaMingguNext = $endDate < $akhirBulan;

$dtPrev = clone $dtLap;
$dtPrev->modify('-7 days');
$dtNext = clone $dtLap;
$dtNext->modify('+7 days');
$tanggalPrev = max($dtPrev->format('Y-m-d'), $awalBulan);
$tanggalNext = min($dtNext->format('Y-m-d'), $akhirBulan);
$dtPrev = DateTime::createFromFormat('Y-m-d', $tanggalPrev);
$dtNext = DateTime::createFromFormat('Y-m-d', $tanggalNext);
$urlHariPrev = 'laporan_harian.php?tanggal=' . rawurlencode($tanggalPrev);
$urlHariNext = 'laporan_harian.php?tanggal=' . rawurlencode($tanggalNext);
$labelHariPrev = nama_hari($tanggalPrev) . ', ' . (int)$dtPrev->format('d') . ' ' . $namaBulan[(int)$dtPrev->format('m')];
$labelHariNext = nama_hari($tanggalNext) . ', ' . (int)$dtNext->format('d') . ' ' . $namaBulan[(int)$dtNext->format('m')];
$labelHariAktif = nama_hari($tanggalDefault);
$labelTanggalAktif = (int)$dtLap->format('d') . ' ' . $namaBulan[(int)$dtLap->format('m')] . ' ' . $dtLap->format('Y');
$isHariIni = ($today >= $startDate && $today <= $endDate) && $hariIniDiBulan; // minggu berjalan
$labelMinggu = (int)$dtSenin->format('d')
    . ($dtSenin->format('Y-m') === $dtMinggu->format('Y-m') ? '' : ' ' . $namaBulan[(int)$dtSenin->format('m')]
        . ($dtSenin->format('Y') === $dtMinggu->format('Y') ? '' : ' ' . $dtSenin->format('Y')))
    . ' – ' . (int)$dtMinggu->format('d') . ' ' . $namaBulan[(int)$dtMinggu->format('m')] . ' ' . $dtMinggu->format('Y');
$sectionTitle = 'Data Laporan Tanggal ' . $labelHariAktif . ', ' . $labelTanggalAktif;
$hdrUrl = 'cetak_laporan_harian.php?tanggal=' . rawurlencode($tanggalDefault);
$hdrSubtitle = 'Tanggal Laporan: ' . $labelHariAktif . ', ' . $labelTanggalAktif;
$hdrOnclick = 'return openPreviewLaporan(' . json_encode($hdrUrl, JSON_UNESCAPED_UNICODE) . ',' . json_encode($hdrSubtitle, JSON_UNESCAPED_UNICODE) . ')';

$previewViewerUrl = $isPreviewMode ? laporan_harian_append_query($previewSourceUrl, ['output' => 'pdf']) : '';
$previewDownloadUrl = $isPreviewMode ? laporan_harian_append_query($previewSourceUrl, ['output' => 'pdf', 'download' => 1]) : '';
$previewPrintUrl = $isPreviewMode ? laporan_harian_append_query($previewSourceUrl, ['viewer' => 1]) : '';

$up_ok = (int)($_GET['up_ok'] ?? 0);
$up_warn = (int)($_GET['up_warn'] ?? 0);
$up_msg = trim((string)($_GET['up_msg'] ?? ''));
$err_msg = trim((string)($_GET['msg'] ?? ''));
$statusFlash = (string)($_GET['status'] ?? '');
?>

<?php if ($isPreviewMode): ?>
<?php
$pdfPreview = [
    'active' => true,
    'title' => 'Pratinjau Laporan',
    'subtitle' => $previewSubtitle,
    'viewer_url' => $previewViewerUrl,
    'download_url' => $previewDownloadUrl,
    'print_url' => $previewPrintUrl,
];
require __DIR__ . '/../Views/partial/pdf_preview_panel.php';
?>
<?php else: ?>
<div class="md-page-header">
    <div>
        <a href="laporan_harian.php" class="pb-kembali"><i class="bi bi-arrow-left"></i>Pilih bulan</a>
        <h2 class="md-page-header__title"><i class="bi bi-journal-text"></i>Laporan Harian · <?= htmlspecialchars($labelBulanPilih) ?></h2>
    </div>
    <div class="md-filter-bar__group">
        <button type="button" class="md-btn md-btn--primary" data-bs-toggle="modal" data-bs-target="#tambahLaporanModal" data-tambah-tanggal="<?= htmlspecialchars($hariIniDiBulan ? $today : $awalBulan) ?>">
            <i class="bi bi-plus-lg"></i>Tambah Laporan
        </button>
    </div>
</div>

<?php if ($statusFlash === 'sukses'): ?>
    <div class="md-alert md-alert--success md-sp-6" role="alert">
        <span class="md-alert__icon"><i class="bi bi-check-circle"></i></span>
        <div>
            <div class="md-alert__title">Berhasil</div>
            <div class="md-alert__text">
                Laporan berhasil disimpan.
                <?php if ($up_ok > 0): ?>
                    <span class="md-badge md-badge--success ms-2">
                        <i class="bi bi-image"></i><?= $up_ok ?> foto diunggah
                    </span>
                <?php endif; ?>
            </div>
            <?php if ($up_warn && $up_msg): ?>
                <div class="md-alert__actions">
                    <div class="md-alert md-alert--warning md-alert--sm md-mb-0" style="box-shadow:none;">
                        <span class="md-alert__icon"><i class="bi bi-exclamation-triangle"></i></span>
                        <div>
                            <div class="md-alert__title">Peringatan Upload</div>
                            <div class="md-alert__text"><?= htmlspecialchars($up_msg) ?></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($statusFlash === 'hapus'): ?>
    <div class="md-alert md-alert--success md-sp-6" role="alert">
        <span class="md-alert__icon"><i class="bi bi-trash"></i></span>
        <div>
            <div class="md-alert__title">Berhasil</div>
            <div class="md-alert__text">Laporan berhasil dihapus.</div>
        </div>
    </div>
<?php elseif (isset($_GET['error']) && (int)$_GET['error'] === 2): ?>
    <div class="md-alert md-alert--danger md-sp-6" role="alert">
        <span class="md-alert__icon"><i class="bi bi-exclamation-triangle"></i></span>
        <div>
            <div class="md-alert__title">Gagal</div>
            <div class="md-alert__text">
                Terjadi kesalahan saat menyimpan laporan.
                <?php if ($err_msg !== ''): ?>
                    <div class="md-mt-2 small text-break">Detail: <?= htmlspecialchars($err_msg) ?></div>
                <?php endif; ?>
                <?php if ($up_warn && $up_msg): ?>
                    <div class="md-alert md-alert--info md-alert--sm md-mt-3 md-mb-0" style="box-shadow:none;">
                        <span class="md-alert__icon"><i class="bi bi-info-circle"></i></span>
                        <div>
                            <div class="md-alert__title">Info Upload</div>
                            <div class="md-alert__text"><?= htmlspecialchars($up_msg) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="md-filter-bar md-filter-bar--day">
    <form method="GET" action="" id="filterForm" class="md-filter-form md-filter-form--date-only">
        <div class="md-day-picker" role="navigation" aria-label="Navigasi minggu laporan">
            <a href="<?= htmlspecialchars($urlHariPrev, ENT_QUOTES, 'UTF-8') ?>"
               class="md-day-picker__nav<?= $adaMingguPrev ? '' : ' is-disabled' ?>"<?= $adaMingguPrev ? '' : ' aria-disabled="true" tabindex="-1"' ?>
               title="Minggu sebelumnya: <?= htmlspecialchars($labelHariPrev, ENT_QUOTES, 'UTF-8') ?>"
               aria-label="Minggu sebelumnya: <?= htmlspecialchars($labelHariPrev, ENT_QUOTES, 'UTF-8') ?>">
                <i class="bi bi-chevron-left"></i>
            </a>

            <button type="button" class="md-day-picker__main" id="filter-tanggal-btn"
                    aria-haspopup="dialog" aria-expanded="false" aria-controls="filter-tanggal-cal"
                    aria-label="Pilih tanggal laporan">
                <span class="md-day-picker__icon" aria-hidden="true"><i class="bi bi-calendar3"></i></span>
                <span class="md-day-picker__copy">
                    <span class="md-day-picker__eyebrow">
                        Laporan mingguan
                        <?php if ($isHariIni): ?>
                            <span class="md-day-picker__pill">Minggu ini</span>
                        <?php endif; ?>
                    </span>
                    <span class="md-day-picker__day"><?= htmlspecialchars($labelMinggu) ?></span>
                </span>
            </button>

            <a href="<?= htmlspecialchars($urlHariNext, ENT_QUOTES, 'UTF-8') ?>"
               class="md-day-picker__nav<?= $adaMingguNext ? '' : ' is-disabled' ?>"<?= $adaMingguNext ? '' : ' aria-disabled="true" tabindex="-1"' ?>
               title="Minggu berikutnya: <?= htmlspecialchars($labelHariNext, ENT_QUOTES, 'UTF-8') ?>"
               aria-label="Minggu berikutnya: <?= htmlspecialchars($labelHariNext, ENT_QUOTES, 'UTF-8') ?>">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
        <input type="hidden" name="tanggal" id="filter-tanggal" value="<?= htmlspecialchars($tanggalDefault) ?>">
        <div class="md-id-cal" id="filter-tanggal-cal" hidden role="dialog" aria-label="Kalender"
             data-awal="<?= htmlspecialchars($awalBulan) ?>" data-akhir="<?= htmlspecialchars($akhirBulan) ?>"></div>

        <?php if (!$isHariIni && $hariIniDiBulan): ?>
            <div class="md-filter-form__actions">
                <a href="laporan_harian.php?tanggal=<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>" class="md-btn md-btn--secondary md-btn--sm">
                    <i class="bi bi-lightning-charge"></i>Minggu Ini
                </a>
            </div>
        <?php endif; ?>
    </form>
</div>
<script>
(function () {
    var fTanggal = document.getElementById('filter-tanggal');
    var fBtn = document.getElementById('filter-tanggal-btn');
    var fCal = document.getElementById('filter-tanggal-cal');
    var fForm = document.getElementById('filterForm');
    if (!fTanggal || !fBtn || !fCal || !fForm) return;

    var bulanNama = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var hariNama = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    var view = parseTanggal(fTanggal.value) || new Date();
    var batasAwal = fCal.getAttribute('data-awal');
    var batasAkhir = fCal.getAttribute('data-akhir');
    function diBulan(t) { return iso(t) >= batasAwal && iso(t) <= batasAkhir; }

    function pad(n) { return n < 10 ? '0' + n : String(n); }
    function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function parseTanggal(v) {
        var m = String(v || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (!m) return null;
        return new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
    }
    function samaHari(a, b) {
        return a && b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
    }

    function render() {
        var tahun = view.getFullYear();
        var bulan = view.getMonth();
        var awal = new Date(tahun, bulan, 1);
        var offset = (awal.getDay() + 6) % 7;
        var mulai = new Date(tahun, bulan, 1 - offset);
        var dipilih = parseTanggal(fTanggal.value);
        var hariIni = new Date();
        /* Hanya bulan terpilih: tanpa tombol pindah bulan. */
        var html = '<div class="md-id-cal__head">'
            + '<div class="md-id-cal__title">' + bulanNama[bulan] + ' ' + tahun + '</div>'
            + '</div><div class="md-id-cal__grid">';
        for (var h = 0; h < 7; h++) {
            html += '<div class="md-id-cal__dow' + (h >= 5 ? ' is-weekend' : '') + '">' + hariNama[h] + '</div>';
        }
        for (var i = 0; i < 42; i++) {
            var tgl = new Date(mulai.getFullYear(), mulai.getMonth(), mulai.getDate() + i);
            var cls = 'md-id-cal__day';
            if (tgl.getMonth() !== bulan) cls += ' is-muted';
            if (tgl.getDay() === 0 || tgl.getDay() === 6) cls += ' is-weekend';
            if (samaHari(tgl, hariIni)) cls += ' is-today';
            if (samaHari(tgl, dipilih)) cls += ' is-selected';
            if (!diBulan(tgl)) {
                html += '<button type="button" class="' + cls + ' is-luar" disabled aria-hidden="true" tabindex="-1">' + tgl.getDate() + '</button>';
                continue;
            }
            html += '<button type="button" class="' + cls + '" data-date="' + iso(tgl) + '">' + tgl.getDate() + '</button>';
        }
        html += '</div>';
        if (diBulan(hariIni)) html += '<button type="button" class="md-id-cal__today" data-cal="today">Hari ini</button>';
        fCal.innerHTML = html;
    }

    function tempatkan() {
        var kotak = fBtn.getBoundingClientRect();
        var lebar = 292;
        var kiri = Math.min(kotak.right - lebar, window.innerWidth - lebar - 8);
        fCal.style.top = (kotak.bottom + 6) + 'px';
        fCal.style.left = Math.max(8, kiri) + 'px';
    }

    function buka() {
        view = parseTanggal(fTanggal.value) || new Date();
        render();
        fCal.hidden = false;
        fBtn.setAttribute('aria-expanded', 'true');
        tempatkan();
    }

    function tutup() {
        fCal.hidden = true;
        fBtn.setAttribute('aria-expanded', 'false');
    }

    fBtn.addEventListener('click', function (e) {
        e.preventDefault();
        if (fCal.hidden) buka();
        else tutup();
    });

    fCal.addEventListener('click', function (e) {
        var tombol = e.target.closest('button');
        if (!tombol || tombol.disabled) return;
        var arah = tombol.getAttribute('data-cal');
        if (arah === 'prev' || arah === 'next') {
            view = new Date(view.getFullYear(), view.getMonth() + (arah === 'next' ? 1 : -1), 1);
            render();
            return;
        }
        if (arah === 'today') {
            var sekarang = new Date();
            fTanggal.value = iso(sekarang);
            fForm.submit();
            return;
        }
        var tanggal = tombol.getAttribute('data-date');
        if (!tanggal) return;
        fTanggal.value = tanggal;
        fForm.submit();
    });

    document.addEventListener('click', function (e) {
        if (fCal.hidden) return;
        if (fCal.contains(e.target) || fBtn.contains(e.target)) return;
        tutup();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') tutup();
    });
    window.addEventListener('resize', function () {
        if (!fCal.hidden) tempatkan();
    });
})();
</script>

<?php
$perHari = [];
while ($row = $result->fetch_assoc()) {
    $perHari[(string)$row['tanggal']][] = $row;
}
?>
<p class="mg-ringkas">
    <?= (int)$totalLaporan ?> laporan · <?= (int)$totalKegiatan ?> kegiatan · Total durasi: <?= htmlspecialchars($labelDurasi) ?>
</p>

<?php
$bulanAktif = ra_bulan_aktif($mysqli, $uid);
$bulanBelum = [];
if (!isset($bulanAktif[$kodeBulan])) {
    $bulanBelum[$kodeBulan] = $labelBulanPilih;
}
?>
<?php if ($bulanBelum): ?>
<div class="md-alert md-alert--warning md-alert--sm md-sp-4" role="alert">
    <span class="md-alert__icon"><i class="bi bi-lock"></i></span>
    <div><div class="md-alert__text">
        <?= htmlspecialchars(implode(' dan ', $bulanBelum)) ?> terkunci karena belum ada Rencana Aksi.
        <a href="rhk.php">Atur Rencana Aksi</a>
    </div></div>
</div>
<?php endif; ?>
<?php if ($statusBkn === null): ?>
<div class="md-alert md-alert--warning md-alert--sm md-sp-4" role="alert">
    <span class="md-alert__icon"><i class="bi bi-exclamation-triangle"></i></span>
    <div><div class="md-alert__text">Status submit BKN gagal dibaca. Muat ulang halaman sebelum mengisi ke BKN.</div></div>
</div>
<?php elseif ($totalLaporan > 0): ?>
<?php $jmlSudahBkn = count($statusBkn); ?>
<div class="bkn-filter" role="group" aria-label="Filter status BKN">
    <button type="button" data-bkn-filter="semua" aria-pressed="true">Semua (<span data-bkn-jumlah="semua"><?= (int)$totalLaporan ?></span>)</button>
    <button type="button" data-bkn-filter="belum" aria-pressed="false">Belum disubmit BKN (<span data-bkn-jumlah="belum"><?= (int)($totalLaporan - $jmlSudahBkn) ?></span>)</button>
    <button type="button" data-bkn-filter="sudah" aria-pressed="false">Sudah disubmit (<span data-bkn-jumlah="sudah"><?= (int)$jmlSudahBkn ?></span>)</button>
</div>
<?php endif; ?>
<div class="mg-minggu">
<?php for ($i = 0; $i < 7; $i++):
    $dtHari = clone $dtSenin;
    $dtHari->modify('+' . $i . ' days');
    $tglHari = $dtHari->format('Y-m-d');
    $daftar = $perHari[$tglHari] ?? [];
    $namaHari = nama_hari($tglHari);
    $namaTgl = $namaHari . ', ' . (int)$dtHari->format('d') . ' ' . $namaBulan[(int)$dtHari->format('m')];
    $urlCetak = 'cetak_laporan_harian.php?tanggal=' . rawurlencode($tglHari);
    $klikCetak = 'return openPreviewLaporan(' . json_encode($urlCetak, JSON_UNESCAPED_UNICODE) . ','
        . json_encode('Tanggal Laporan: ' . $namaTgl . ' ' . $dtHari->format('Y'), JSON_UNESCAPED_UNICODE) . ')';
    $akhirPekan = (int)$dtHari->format('N') >= 6; // Sabtu & Minggu
    $bulanKunci = !isset($bulanAktif[$dtHari->format('Y-m')]); // belum ada Rencana Aksi
    $luarBulan = $dtHari->format('Y-m') !== $kodeBulan; // hanya bulan terpilih yang dapat diisi
?>
<section class="mg-hari<?= $akhirPekan ? ' mg-hari--libur' : '' ?><?= $bulanKunci ? ' mg-hari--kunci' : '' ?><?= $luarBulan ? ' mg-hari--luar' : '' ?><?= $tglHari === $today ? ' mg-hari--ini' : '' ?>">
    <header class="mg-hari__head">
        <h3><?= htmlspecialchars($namaHari) ?></h3>
        <span class="mg-hari__tgl"><?= (int)$dtHari->format('d') ?></span>
        <small><?= htmlspecialchars($namaBulan[(int)$dtHari->format('m')]) ?></small>
    </header>

    <div class="mg-hari__isi">
        <?php if (!$daftar): ?>
            <p class="mg-kosong">Belum ada laporan</p>
        <?php endif; ?>
        <?php foreach ($daftar as $row):
            $uraianFull = trim((string)$row['uraian_kegiatan']);
            $jmlBukti = (int)$row['jml_bukti'];
            $idLap = (int)$row['id'];
            $sudahBkn = isset($statusBkn[$idLap]);
            $adaDrive = (bool)preg_match('#^https://(drive|docs)\.google\.com/[^\s"<>]+$#', $tautanDrive[$idLap] ?? '');
        ?>
        <article class="mg-kartu"<?php if ($statusBkn !== null): ?> data-bkn-id="<?= $idLap ?>" data-bkn="<?= $sudahBkn ? 'sudah' : 'belum' ?>"<?php endif; ?>>
            <span class="mg-kartu__jam"><?= htmlspecialchars(substr((string)$row['jam_mulai'], 0, 5)) ?>–<?= htmlspecialchars(substr((string)$row['jam_selesai'], 0, 5)) ?></span>
            <strong><?= htmlspecialchars(laporan_harian_label_rencana($row)) ?></strong>
            <?php if ($uraianFull !== ''): ?><p title="<?= htmlspecialchars($uraianFull) ?>"><?= htmlspecialchars($uraianFull) ?></p><?php endif; ?>
            <small>
                <?= (int)$row['jumlah_kegiatan'] ?> kegiatan ·
                <?php if ($jmlBukti > 0): ?>
                    <a href="get_bukti.php?id=<?= (int)$row['id'] ?>" class="md-list__meta-link"
                       data-bs-toggle="modal" data-bs-target="#buktiModal"
                       onclick="loadBukti(<?= (int)$row['id'] ?>); return false;"><?= $jmlBukti ?> bukti</a>
                <?php else: ?>
                    Tanpa bukti
                <?php endif; ?>
            </small>
            <?php if ($statusBkn !== null): ?>
            <span class="bkn-label" data-bkn-label
                  <?= $sudahBkn ? 'title="Dicatat ' . htmlspecialchars($statusBkn[$idLap]['disubmit_pada']) . '"' : '' ?>><?= $sudahBkn ? 'Sudah disubmit BKN' : 'Belum disubmit BKN' ?></span>
            <?php if (!$sudahBkn && !$adaDrive): ?>
            <span class="bkn-label bkn-label--tolak" data-bkn-tanpa-drive
                  title="Pengiriman ke BKN akan ditolak. Kirim laporan ini ke Google Drive lewat tombol Cetak dan Generate Drive.">Tanpa link Drive</span>
            <?php endif; ?>
            <button type="button" class="bkn-tombol" data-bkn-ubah><?= $sudahBkn ? 'Batalkan status' : 'Tandai sudah disubmit' ?></button>
            <?php endif; ?>
            <div class="mg-kartu__aksi">
                <a href="edit_laporan.php?id=<?= (int)$row['id'] ?>" title="Edit" aria-label="Edit"
                   onclick="return typeof openEditLaporan === 'function' ? openEditLaporan(<?= (int)$row['id'] ?>) : true;">
                    <i class="bi bi-pencil-square"></i>
                </a>
                <button type="button" class="is-hapus" title="Hapus" aria-label="Hapus"
                        onclick="confirmDelete('hapus_laporan.php?id=<?= (int)$row['id'] ?>')">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

    <footer class="mg-hari__aksi">
        <?php if ($luarBulan): ?>
        <span class="mg-kunci" title="Di luar bulan <?= htmlspecialchars($labelBulanPilih) ?>. Pilih bulan <?= htmlspecialchars($namaBulan[(int)$dtHari->format('n')]) ?> untuk mengisi."><i class="bi bi-lock-fill"></i>Di luar bulan</span>
        <?php elseif ($akhirPekan || $bulanKunci): ?>
        <span class="mg-kunci" title="<?= $bulanKunci ? 'Belum ada Rencana Aksi untuk bulan ini' : 'Sabtu dan Minggu tidak dapat diisi laporan' ?>"><i class="bi bi-lock-fill"></i>Terkunci</span>
        <?php else: ?>
        <button type="button" data-bs-toggle="modal" data-bs-target="#tambahLaporanModal"
                data-tambah-tanggal="<?= $tglHari ?>" aria-label="Tambah laporan <?= htmlspecialchars($namaTgl) ?>">
            <i class="bi bi-plus-lg"></i>Tambah
        </button>
        <?php endif; ?>
        <?php if ($daftar): ?>
        <a href="<?= htmlspecialchars($urlCetak, ENT_QUOTES, 'UTF-8') ?>" aria-label="Cetak dan Generate Drive laporan <?= htmlspecialchars($namaTgl) ?>"
           onclick='<?= htmlspecialchars($klikCetak, ENT_QUOTES, 'UTF-8') ?>'>
            <i class="bi bi-printer"></i><span>Cetak dan Generate Drive</span>
        </a>
        <?php endif; ?>
    </footer>
</section>
<?php endfor; ?>
</div>

<script>
/* Tombol "Tambah" per hari: isi tanggal modal sebelum pop-up terbuka. */
document.querySelectorAll('[data-tambah-tanggal]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        var kolom = document.getElementById('mdTanggal');
        if (kolom) kolom.value = tombol.getAttribute('data-tambah-tanggal');
    }, true);
});

/* Laporan baru hanya boleh bertanggal di bulan terpilih. Laporan lama yang diedit
   (punya data-asal) tetap boleh di tanggalnya sendiri. */
(function () {
    var kolom = document.getElementById('mdTanggal');
    var modal = document.getElementById('tambahLaporanModal');
    if (!kolom) return;
    var awal = <?= json_encode($awalBulan) ?>;
    var akhir = <?= json_encode($akhirBulan) ?>;
    var bawaan = <?= json_encode($hariIniDiBulan ? $today : $awalBulan) ?>;
    kolom.setAttribute('data-default', bawaan);
    if (kolom.value < awal || kolom.value > akhir) kolom.value = bawaan;
    function sesuaikan() {
        if (kolom.hasAttribute('data-asal')) {
            kolom.removeAttribute('min');
            kolom.removeAttribute('max');
        } else {
            kolom.min = awal;
            kolom.max = akhir;
        }
    }
    sesuaikan();
    kolom.addEventListener('input', sesuaikan);
    if (modal) modal.addEventListener('show.bs.modal', sesuaikan);
})();
</script>

<script src="<?= asn_asset_href('assets/js/status-bkn.js') ?>" defer></script>

<?php require __DIR__ . '/../Views/partial/modal_tambah_laporan.php'; ?>

<div class="modal fade md-modal" id="buktiModal" tabindex="-1">
    <div class="modal-dialog modal-lg md-modal__dialog">
        <div class="modal-content">
            <div class="modal-header">
                <span class="md-icon-tile md-icon-tile--primary"><i class="bi bi-images"></i></span>
                <div>
                    <h5 class="md-modal__title">Bukti Kegiatan</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="buktiModalBody">
                <div class="text-center text-muted py-5">
                    <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                    Memuat...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="md-btn md-btn--ghost" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php $stmt->close(); require_once __DIR__ . '/../Views/layouts/footer.php'; ?>
<script>
/* Siapkan foto laporan di latar belakang agar tombol Cetak terasa cepat. */
window.addEventListener('load', function () {
    setTimeout(function () { fetch('siapkan_foto.php?tanggal=<?= rawurlencode($filter_tanggal) ?>', { credentials: 'same-origin' }).catch(function () {}); }, 400);
});
</script>
<?php if (!$isPreviewMode): ?>
<script>
(function () {
    var updater = window.__updateRHKSelectByTanggal || null;
    var mdlEl = document.getElementById('tambahLaporanModal');
    var mT = document.getElementById('mdTanggal');
    var mR = document.getElementById('mdRHK');
    var mEmpty = document.getElementById('mdRHKEmpty');
    var mEmptyLink = document.getElementById('mdRHKEmptyLink');

    function mTrigger() {
        if (updater && mT && mR) return updater(mT, mR, mEmpty, mEmptyLink);
        return Promise.resolve(false);
    }

    if (mT && mR) {
        mT.addEventListener('change', function () { mTrigger(); });
    }

    if (mdlEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        mdlEl.addEventListener('shown.bs.modal', function () {
            /* Mode edit mengisi opsi Rencana Aksi sendiri (termasuk aksi lama). */
            if (mdlEl.getAttribute('data-mode') === 'edit') return;
            setTimeout(function () {
                mTrigger().then(function () {
                    if (!mR) return;
                    mR.classList.remove('is-loading');
                    mR.disabled = false;
                    var firstInput = mdlEl.querySelector('input[name="tanggal"]');
                    if (firstInput) {
                        try { firstInput.focus(); } catch (e) {}
                    }
                });
            }, 60);
        });

        mdlEl.addEventListener('hide.bs.modal', function () {
            if (mT) {
                mT.value = mT.getAttribute('data-default') || new Date().toISOString().slice(0, 10);
            }
            if (mR) mR.selectedIndex = 0;
        });

        if (/[?&]tambah=1(&|$)/.test(window.location.search)) {
            bootstrap.Modal.getOrCreateInstance(mdlEl).show();
        }
    }
})();

document.addEventListener('DOMContentLoaded', function () {
    if (typeof setupImagePreview === 'function') {
        setupImagePreview('bukti_input_modal', 'bukti_preview_modal', 5);
    }
});
</script>
<?php endif; ?>
