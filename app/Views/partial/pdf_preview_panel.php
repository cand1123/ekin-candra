<?php
/**
 * Partial: panel pratinjau PDF terintegrasi (tanpa modal pop-up).
 *
 * Viewer  : PDF.js (lokal di public/assets/vendor/pdfjs) — menyediakan kontrol
 *           navigasi halaman dan zoom yang benar-benar terhubung ke dokumen.
 * Fallback: bila PDF.js tidak tersedia, panel memakai viewer PDF bawaan browser
 *           melalui <iframe> dan menyembunyikan kontrol yang tidak dapat dikendalikan.
 *
 * Parameter: $pdfPreview = [
 *   'active' => bool, 'title' => string, 'subtitle' => string,
 *   'viewer_url' => string, 'download_url' => string, 'print_url' => string
 * ]
 */
$pdfPreview = array_merge([
    'active'       => false,
    'title'        => 'Preview Dokumen',
    'subtitle'     => '',
    'viewer_url'   => '',
    'download_url' => '',
    'print_url'    => '',
], is_array($pdfPreview ?? null) ? $pdfPreview : []);

if (empty($pdfPreview['active'])) {
    return;
}

$__pdfViewerUrl   = trim((string)$pdfPreview['viewer_url']);
$__pdfDownloadUrl = trim((string)$pdfPreview['download_url']);
$__pdfPrintUrl    = trim((string)$pdfPreview['print_url']);
if ($__pdfDownloadUrl === '') {
    $__pdfDownloadUrl = $__pdfViewerUrl;
}
if ($__pdfPrintUrl === '') {
    $__pdfPrintUrl = $__pdfViewerUrl;
}

/*
 * Tujuan di Google Drive, di bawah folder utama pilihan pengguna (menu Setting Drive):
 *   <tahun>/<bulan>/Laporan Bulanan            laporan bulanan
 *   <tahun>/<bulan>/Laporan Bulanan/RHK <no>   laporan per RHK (nomor = kolom NO di Pengaturan)
 *   <tahun>/<bulan>/Laporan Harian/<dd bulan>  laporan harian
 * Untuk per RHK dan harian, yang disimpan link foldernya: kirim ulang setelah
 * perbaikan tidak mengubah link.
 */
$__driveClientId = defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : '';
$__driveQuery = [];
parse_str((string)parse_url($__pdfViewerUrl, PHP_URL_QUERY), $__driveQuery);
$__driveBulanan = strpos($__pdfViewerUrl, 'cetak_pdf.php') === 0 || !empty($__driveQuery['bulan']);
$__driveTanggal = (string)($__driveQuery['tanggal'] ?? '');
/* Laporan harian yang dibuka per id: ambil tanggalnya agar masuk folder yang benar. */
if (!empty($__driveQuery['id']) && isset($mysqli) && function_exists('current_user_id')) {
    $__stmt = $mysqli->prepare('SELECT tanggal FROM laporan_harian WHERE id = ? AND user_id = ?');
    if ($__stmt) {
        $__id = (int)$__driveQuery['id'];
        $__uid = (int)current_user_id();
        $__stmt->bind_param('ii', $__id, $__uid);
        if ($__stmt->execute()) {
            $__driveTanggal = (string)($__stmt->get_result()->fetch_assoc()['tanggal'] ?? '');
        }
        $__stmt->close();
    }
}
$__driveBulan = (int)($__driveQuery['bulan'] ?? 0);
$__driveTahun = (int)($__driveQuery['tahun'] ?? 0);
$__driveHari = 0;
if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $__driveTanggal, $__m)) {
    $__driveTahun = (int)$__m[1];
    $__driveBulan = (int)$__m[2];
    $__driveHari = (int)$__m[3];
}
if ($__driveBulan < 1 || $__driveBulan > 12 || $__driveTahun < 2000) {
    $__driveBulan = (int)date('n');
    $__driveTahun = (int)date('Y');
}
$__driveNamaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$__driveFolder = [(string)$__driveTahun, $__driveNamaBulan[$__driveBulan], $__driveBulanan ? 'Laporan Bulanan' : 'Laporan Harian'];
$__driveLinkFolder = false;
if (!$__driveBulanan && $__driveHari >= 1 && $__driveHari <= 31) {
    $__driveFolder[] = sprintf('%02d', $__driveHari) . ' ' . $__driveNamaBulan[$__driveBulan];
    $__driveLinkFolder = true;
}
if (!empty($__driveQuery['rhk']) && isset($mysqli) && function_exists('current_user_id')) {
    require_once __DIR__ . '/../../helpers/rencana_aksi.php';
    $__driveNoRhk = ra_nomor_rhk($mysqli, current_user_id())[(int)$__driveQuery['rhk']] ?? 0;
    if ($__driveNoRhk) {
        $__driveFolder[] = 'RHK ' . $__driveNoRhk;
        $__driveLinkFolder = true;
    }
}

/* Folder utama pilihan pengguna (menu Setting Drive). */
$__drivePilihan = null;
$__driveKunci = '';
$__driveKirim = null;
if (isset($mysqli) && function_exists('current_user_id')) {
    require_once __DIR__ . '/../../helpers/drive_folder.php';
    $__drivePilihan = asn_drive_utama($mysqli, current_user_id());
    /* Laporan yang pernah dikirim: tautannya tetap tampil setelah halaman dimuat ulang. */
    $__driveKunci = asn_drive_kunci($__pdfViewerUrl);
    $__driveKirim = asn_drive_kiriman($mysqli, current_user_id(), $__driveKunci);
}
?>
<section class="pdf-preview-page"
         data-pdf-preview
         data-pdf-url="<?= htmlspecialchars($__pdfViewerUrl, ENT_QUOTES, 'UTF-8') ?>"
         data-pdf-print-url="<?= htmlspecialchars($__pdfPrintUrl, ENT_QUOTES, 'UTF-8') ?>">
    <div class="pdf-preview-toolbar" role="toolbar" aria-label="Toolbar pratinjau dokumen">
        <div class="pdf-preview-toolbar__meta">
            <span class="pdf-preview-toolbar__icon" aria-hidden="true">
                <i class="bi bi-file-earmark-pdf"></i>
            </span>
            <div class="pdf-preview-toolbar__text">
                <h1 class="pdf-preview-toolbar__title"><?= htmlspecialchars($pdfPreview['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if ($pdfPreview['subtitle'] !== ''): ?>
                    <p class="pdf-preview-toolbar__subtitle"><?= htmlspecialchars($pdfPreview['subtitle'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="pdf-preview-toolbar__actions" data-pdf-controls hidden>
            <div class="pdf-preview-cluster" role="group" aria-label="Navigasi halaman">
                <button type="button" class="pdf-preview-btn pdf-preview-btn--icon"
                        data-pdf-action="prev" title="Halaman sebelumnya" aria-label="Halaman sebelumnya" disabled>
                    <i class="bi bi-chevron-left"></i>
                </button>
                <span class="pdf-preview-pager">
                    <span class="pdf-preview-pager__current" data-pdf-page-label>1</span>
                    <span class="pdf-preview-pager__sep">/</span>
                    <span class="pdf-preview-pager__total" data-pdf-page-total>&ndash;</span>
                </span>
                <button type="button" class="pdf-preview-btn pdf-preview-btn--icon"
                        data-pdf-action="next" title="Halaman berikutnya" aria-label="Halaman berikutnya" disabled>
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>

            <div class="pdf-preview-cluster" role="group" aria-label="Zoom">
                <button type="button" class="pdf-preview-btn pdf-preview-btn--icon"
                        data-pdf-action="zoom-out" title="Perkecil" aria-label="Perkecil">
                    <i class="bi bi-dash-lg"></i>
                </button>
                <select class="pdf-preview-zoom" data-pdf-zoom aria-label="Tingkat zoom">
                    <option value="fit" selected>Sesuaikan Lebar</option>
                    <option value="50">50%</option>
                    <option value="75">75%</option>
                    <option value="100">100%</option>
                    <option value="125">125%</option>
                    <option value="150">150%</option>
                    <option value="200">200%</option>
                    <option value="300">300%</option>
                </select>
                <button type="button" class="pdf-preview-btn pdf-preview-btn--icon"
                        data-pdf-action="zoom-in" title="Perbesar" aria-label="Perbesar">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>

            <div class="pdf-preview-cluster">
                <button type="button" class="pdf-preview-btn pdf-preview-btn--icon"
                        data-pdf-action="reload" title="Muat ulang dokumen" aria-label="Muat ulang dokumen">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
                <a class="pdf-preview-btn pdf-preview-btn--icon"
                   href="<?= htmlspecialchars($__pdfDownloadUrl, ENT_QUOTES, 'UTF-8') ?>"
                   title="Unduh PDF" aria-label="Unduh PDF">
                    <i class="bi bi-download"></i>
                </a>
                <?php if ($__driveClientId !== '' && $__pdfViewerUrl !== ''): ?>
                <button type="button" class="pdf-preview-btn pdf-preview-btn--drive"
                        data-drive-copy<?= !empty($__driveKirim['tautan']) ? '' : ' hidden' ?>
                        title="Salin link Google Drive" aria-label="Salin link Google Drive">
                    <i class="bi bi-link-45deg"></i><span>Salin Link</span>
                </button>
                <button type="button" class="pdf-preview-btn pdf-preview-btn--drive"
                        data-drive-send
                        data-client-id="<?= htmlspecialchars($__driveClientId, ENT_QUOTES, 'UTF-8') ?>"
                        data-pdf-url="<?= htmlspecialchars($__pdfViewerUrl, ENT_QUOTES, 'UTF-8') ?>"
                        data-kunci="<?= htmlspecialchars($__driveKunci, ENT_QUOTES, 'UTF-8') ?>"
                        data-sent-link="<?= htmlspecialchars($__driveKirim['tautan'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        data-sent-info="<?= $__driveKirim ? htmlspecialchars('Sudah dikirim ke ' . $__driveKirim['tujuan'] . ' pada ' . date('d-m-Y H:i', strtotime((string)$__driveKirim['dikirim_pada'])) . '.', ENT_QUOTES, 'UTF-8') : '' ?>"
                        data-folder="<?= htmlspecialchars(json_encode($__driveFolder), ENT_QUOTES, 'UTF-8') ?>"
                        data-folder-id="<?= htmlspecialchars($__drivePilihan['id'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        data-link-folder="<?= $__driveLinkFolder ? '1' : '' ?>"
                        data-folder-name="<?= htmlspecialchars($__drivePilihan['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        title="Kirim ke Google Drive" aria-label="Kirim ke Google Drive">
                    <i class="bi bi-cloud-arrow-up"></i><span><?= $__driveKirim ? 'Kirim Ulang' : 'Kirim ke Drive' ?></span>
                </button>
                <?php endif; ?>
                <button type="button" class="pdf-preview-btn pdf-preview-btn--primary"
                        data-pdf-action="print" title="Cetak dokumen" aria-label="Cetak dokumen">
                    <i class="bi bi-printer"></i><span>Cetak</span>
                </button>
            </div>
        </div>
    </div>

    <div class="pdf-preview-drive" data-drive-status role="status" aria-live="polite" hidden></div>

    <div class="pdf-preview-canvas" data-pdf-canvas>
        <?php if ($__pdfViewerUrl !== ''): ?>
            <div class="pdf-preview-loading" data-pdf-loading>
                <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
                <div class="pdf-preview-loading__text">Memuat dokumen...</div>
            </div>
            <div class="pdf-preview-pages" data-pdf-pages></div>
            <div class="pdf-preview-message" data-pdf-error hidden>
                <span class="pdf-preview-message__icon"><i class="bi bi-exclamation-triangle"></i></span>
                <div>
                    <div class="pdf-preview-message__title">Dokumen gagal dimuat</div>
                    <div class="pdf-preview-message__text">Silakan gunakan tombol Muat Ulang, atau tombol Unduh untuk membuka dokumen secara langsung.</div>
                </div>
            </div>
        <?php else: ?>
            <div class="pdf-preview-message">
                <span class="pdf-preview-message__icon"><i class="bi bi-exclamation-triangle"></i></span>
                <div>
                    <div class="pdf-preview-message__title">Preview tidak tersedia</div>
                    <div class="pdf-preview-message__text">Tautan dokumen tidak valid atau sudah tidak dapat dibuka.</div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php if ($__pdfViewerUrl !== ''): ?>
<script defer src="<?= asn_asset_href('assets/vendor/pdfjs/pdf.min.js') ?>"></script>
<script defer src="<?= asn_asset_href('assets/js/drive.js') ?>"></script>
<?php endif; ?>
