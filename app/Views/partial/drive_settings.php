<?php
/* Kartu "Folder Google Drive" pada halaman Pengaturan. Memakai $mysqli & $uid halaman pemanggil. */
require_once __DIR__ . '/../../helpers/drive_folder.php';

$dJenis = 'utama';
$dFolder = asn_drive_utama($mysqli, $uid);
$dClientId = defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : '';
$dApiKey = asn_google_api_key();
$dSiap = $dClientId !== '' && $dApiKey !== '';
?>
<section class="md-card md-sp-6" id="folder-drive"
         data-drive-settings
         data-client-id="<?= htmlspecialchars($dClientId, ENT_QUOTES, 'UTF-8') ?>"
         data-api-key="<?= htmlspecialchars($dApiKey, ENT_QUOTES, 'UTF-8') ?>"
         data-app-id="<?= htmlspecialchars((string)strtok($dClientId, '-'), ENT_QUOTES, 'UTF-8') ?>"
         data-jenis="<?= $dJenis ?>">
    <div class="md-card__accent"></div>
    <div class="md-card__header">
        <div>
            <h3 class="md-card__title"><i class="bi bi-folder-symlink me-2"></i>Folder Google Drive</h3>
            <p class="md-card__subtitle">Cukup pilih satu folder, misalnya <strong>EKinerjaku</strong>. Folder tahun, bulan, RHK, dan tanggal dibuat otomatis saat laporan dikirim.</p>
        </div>
    </div>
    <div class="md-card__body">
        <?php if (!$dSiap): ?>
        <div class="md-alert md-alert--warning md-sp-6" role="alert">
            <span class="md-alert__icon"><i class="bi bi-exclamation-triangle"></i></span>
            <div>
                <div class="md-alert__title">Pemilih folder belum aktif</div>
                <div class="md-alert__text">Isi <code>GOOGLE_API_KEY</code> pada berkas <code>.env</code> (atau Environment Variables) dan aktifkan <strong>Google Picker API</strong>.</div>
            </div>
        </div>
        <?php endif; ?>

        <div class="md-alert md-alert--danger md-alert--sm md-sp-6" data-drive-error role="alert" style="display:none;">
            <span class="md-alert__icon"><i class="bi bi-exclamation-triangle"></i></span>
            <div><div class="md-alert__text"></div></div>
        </div>

        <div class="drive-folder">
            <i class="bi bi-folder2 drive-folder__ikon" aria-hidden="true"></i>
            <span class="drive-folder__nama<?= $dFolder ? ' is-set' : '' ?>" data-nama>
                <?= $dFolder ? htmlspecialchars($dFolder['name'], ENT_QUOTES, 'UTF-8') : 'Belum dipilih' ?>
            </span>
            <span class="drive-folder__aksi">
                <button type="button" class="md-btn md-btn--secondary md-btn--sm" data-pilih<?= $dSiap ? '' : ' disabled' ?>>
                    <i class="bi bi-folder2-open"></i><span><?= $dFolder ? 'Ganti' : 'Pilih' ?></span>
                </button>
                <button type="button" class="md-btn-icon md-btn-icon--danger" data-hapus title="Hapus pilihan" aria-label="Hapus pilihan folder"<?= $dFolder ? '' : ' hidden' ?>>
                    <i class="bi bi-x-lg"></i>
                </button>
            </span>
        </div>
<pre class="drive-pohon" aria-label="Susunan folder yang dibuat otomatis">Folder pilihan Anda
└─ <?= date('Y') ?>

   └─ November
      ├─ Laporan Bulanan
      │  ├─ RHK 1
      │  └─ RHK 2
      └─ Laporan Harian
         ├─ 01 November
         └─ 02 November</pre>
    </div>
</section>
<style>
    .drive-folder { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid var(--border); border-radius: var(--radius-md); }
    .drive-folder__ikon { font-size: var(--fs-xl); color: var(--primary); }
    .drive-pohon { margin: 16px 0 0; padding: 14px 16px; border-radius: var(--radius-md); background: var(--bg); font-size: var(--fs-sm); line-height: 1.6; color: var(--text-muted); }
    .drive-folder__nama { flex: 1 1 auto; min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; color: var(--text-muted); }
    .drive-folder__nama.is-set { color: var(--text); font-weight: 600; }
    .drive-folder__aksi { display: flex; align-items: center; gap: 6px; }
    .drive-folder__aksi [hidden] { display: none !important; }
    @media (max-width: 575.98px) {
        .drive-folder { flex-wrap: wrap; row-gap: 8px; }
        .drive-folder__aksi { margin-left: auto; }
    }

    /* Jendela pemilih folder Google: selalu di atas bilah samping/atas, di tengah layar. */
    body.drive-picker-open { overflow: hidden; }
    .picker-dialog-bg { position: fixed !important; inset: 0 !important; width: 100% !important; height: 100% !important; z-index: 20000 !important; }
    .picker-dialog {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        transform: translate(-50%, -50%);
        box-sizing: content-box;
        max-width: calc(100vw - 16px);
        max-height: calc(100vh - 16px);
        z-index: 20001 !important;
    }
    .picker-dialog *, .picker-dialog *::before, .picker-dialog *::after { box-sizing: content-box; }
    .picker-dialog iframe { max-width: 100%; }
    /* Ponsel: jendela memenuhi layar. */
    @media (max-width: 767.98px) {
        .picker-dialog {
            top: 0 !important;
            left: 0 !important;
            transform: none;
            box-sizing: border-box;
            width: 100vw !important;
            height: 100vh !important;
            height: 100dvh !important;
            max-width: 100vw;
            max-height: 100dvh;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            border-radius: 0 !important;
        }
        .picker-dialog-content, .picker-dialog iframe { width: 100% !important; height: 100% !important; }
    }
</style>
<script defer src="<?= asn_asset_href('assets/js/drive-settings.js') ?>"></script>
