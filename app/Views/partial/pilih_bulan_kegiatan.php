<?php
/* Halaman pilihan bulan aktif untuk menu Kegiatan.
   Dipakai oleh: laporan_harian.php (dibuka tanpa ?bulan dan ?tanggal).
   Membutuhkan: $mysqli, $uid, $today, $namaBulan. */
require_once __DIR__ . '/../../helpers/bkn_status.php';

$pbBulanAktif = array_keys(ra_bulan_aktif($mysqli, $uid));
rsort($pbBulanAktif); // terbaru di atas
$pbBulanIni = substr($today, 0, 7);

/* Ringkasan per bulan: jumlah laporan, kegiatan, dan status submit BKN. */
$pbRingkas = [];
foreach ($pbBulanAktif as $kode) {
    $pbRingkas[$kode] = ['laporan' => 0, 'kegiatan' => 0, 'sudah' => 0];
}
$pbBknGagal = false;
if ($pbBulanAktif) {
    $pbAwal = end($pbBulanAktif) . '-01';
    $pbAkhir = DateTime::createFromFormat('!Y-m-d', reset($pbBulanAktif) . '-01')->format('Y-m-t');
    $stmtPb = $mysqli->prepare('SELECT tanggal, jumlah_kegiatan FROM laporan_harian WHERE user_id = ? AND tanggal BETWEEN ? AND ?');
    if ($stmtPb) {
        $stmtPb->bind_param('iss', $uid, $pbAwal, $pbAkhir);
        if ($stmtPb->execute()) {
            $resPb = $stmtPb->get_result();
            while ($r = $resPb->fetch_assoc()) {
                $kode = substr((string)$r['tanggal'], 0, 7);
                if (isset($pbRingkas[$kode])) {
                    $pbRingkas[$kode]['laporan']++;
                    $pbRingkas[$kode]['kegiatan'] += (int)$r['jumlah_kegiatan'];
                }
            }
        }
        $stmtPb->close();
    }
    $pbBkn = asn_bkn_status($mysqli, $uid, $pbAwal, $pbAkhir);
    if ($pbBkn === null) {
        $pbBknGagal = true;
    } else {
        foreach ($pbBkn as $info) {
            $kode = substr($info['tanggal'], 0, 7);
            if (isset($pbRingkas[$kode])) {
                $pbRingkas[$kode]['sudah']++;
            }
        }
    }
}

$pbPerTahun = [];
foreach ($pbBulanAktif as $kode) {
    $pbPerTahun[substr($kode, 0, 4)][] = $kode;
}
?>
<div class="md-page-header">
    <div>
        <h2 class="md-page-header__title"><i class="bi bi-journal-text"></i>Kegiatan</h2>
        <p class="pb-sub">Pilih bulan aktif untuk membuka dan mengisi laporan harian.</p>
    </div>
</div>

<?php if ($pbBknGagal): ?>
<div class="md-alert md-alert--warning md-alert--sm md-sp-4" role="alert">
    <span class="md-alert__icon"><i class="bi bi-exclamation-triangle"></i></span>
    <div><div class="md-alert__text">Status submit BKN gagal dibaca. Jumlah "sudah disubmit" tidak ditampilkan.</div></div>
</div>
<?php endif; ?>

<?php if (!$pbBulanAktif): ?>
<div class="md-empty">
    <div class="md-empty__icon"><i class="bi bi-calendar-x"></i></div>
    <h5 class="md-empty__title">Belum ada bulan aktif</h5>
    <p class="pb-sub">Bulan menjadi aktif setelah Rencana Aksi bulan tersebut diisi.</p>
    <a href="rhk.php" class="md-btn md-btn--primary"><i class="bi bi-plus-lg"></i>Atur Rencana Aksi</a>
</div>
<?php else: ?>

<?php foreach ($pbPerTahun as $tahun => $daftarKode): ?>
<section class="pb-tahun" aria-label="Tahun <?= (int)$tahun ?>">
    <h3 class="pb-tahun__judul">Tahun <?= (int)$tahun ?></h3>
    <div class="pb-daftar">
    <?php foreach ($daftarKode as $kode):
        $dtAwal = DateTime::createFromFormat('!Y-m-d', $kode . '-01');
        $nama = $namaBulan[(int)$dtAwal->format('n')];
        $tahunLabel = $dtAwal->format('Y');
        $periode = '1 ' . $nama . ' ' . $tahunLabel . ' s/d ' . $dtAwal->format('t') . ' ' . $nama . ' ' . $tahunLabel;
        $rk = $pbRingkas[$kode];
        $belum = max(0, $rk['laporan'] - $rk['sudah']);
        $persen = $rk['laporan'] > 0 ? (int)round($rk['sudah'] * 100 / $rk['laporan']) : 0;
        $berjalan = $kode === $pbBulanIni;
        $lewat = $kode < $pbBulanIni;
    ?>
        <article class="pb-kartu<?= $berjalan ? ' pb-kartu--ini' : '' ?>">
            <header class="pb-kartu__kepala">
                <span class="pb-kartu__ikon" aria-hidden="true">
                    <small><?= htmlspecialchars(substr($nama, 0, 3)) ?></small>
                    <b><?= (int)$dtAwal->format('n') ?></b>
                </span>
                <div class="pb-kartu__judul">
                    <div class="pb-kartu__nama"><h4><?= htmlspecialchars($nama) ?></h4>
                    <?php if ($berjalan): ?>
                        <span class="pb-status pb-status--ini">Bulan berjalan</span>
                    <?php elseif ($lewat && $rk['laporan'] > 0 && $belum === 0 && !$pbBknGagal): ?>
                        <span class="pb-status pb-status--tuntas"><i class="bi bi-check2"></i>Tuntas</span>
                    <?php elseif (!$lewat): ?>
                        <span class="pb-status">Akan datang</span>
                    <?php endif; ?></div>
                    <p><?= htmlspecialchars($periode) ?></p>
                </div>
            </header>

            <dl class="pb-angka">
                <div><dt>Laporan</dt><dd><?= (int)$rk['laporan'] ?></dd></div>
                <div><dt>Kegiatan</dt><dd><?= (int)$rk['kegiatan'] ?></dd></div>
                <?php if (!$pbBknGagal): ?>
                <div class="is-sudah"><dt>Sudah BKN</dt><dd><?= (int)$rk['sudah'] ?></dd></div>
                <div class="is-belum"><dt>Belum BKN</dt><dd><?= (int)$belum ?></dd></div>
                <?php endif; ?>
            </dl>

            <?php if (!$pbBknGagal && $rk['laporan'] > 0): ?>
            <div class="pb-progres" title="<?= $persen ?>% laporan sudah disubmit ke BKN">
                <span style="width: <?= $persen ?>%"></span>
            </div>
            <?php endif; ?>

            <footer class="pb-kartu__aksi">
                <?php /* ?tanggal= dipakai (bukan ?bulan=) karena ekstensi membaca minggu dari parameter tanggal. */ ?>
                <a href="laporan_harian.php?tanggal=<?= htmlspecialchars($berjalan ? $today : $kode . '-01') ?>" class="md-btn md-btn--primary">
                    <i class="bi bi-box-arrow-in-right"></i>Buka <?= htmlspecialchars($nama) ?>
                </a>
                <a href="rekap_bulanan.php?bulan=<?= (int)$dtAwal->format('n') ?>&amp;tahun=<?= (int)$tahunLabel ?>" class="md-btn md-btn--secondary">
                    <i class="bi bi-bar-chart-line"></i>Rekap
                </a>
            </footer>
        </article>
    <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>

<p class="pb-catatan">
    <i class="bi bi-info-circle"></i>
    Bulan yang tidak tampil belum aktif karena belum memiliki Rencana Aksi.
    <a href="rhk.php">Atur Rencana Aksi</a>
</p>
<?php endif; ?>
