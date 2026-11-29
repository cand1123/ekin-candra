<?php
/* Kartu "Akun Google" pada halaman Profil. Memakai $user dari halaman pemanggil. */
$gEmail = trim((string)($user['email'] ?? ''));
$gPerluPassword = (($user['auth_provider'] ?? 'local') !== 'google') && !empty($user['password']);
?>
<div class="md-card md-mt-4" id="akun-google" data-akun-google
     data-client-id="<?= htmlspecialchars(GOOGLE_CLIENT_ID, ENT_QUOTES, 'UTF-8') ?>">
    <div class="md-card__accent"></div>
    <div class="md-card__header">
        <div>
            <h5 class="md-card__title"><i class="bi bi-google me-2"></i>Akun Google</h5>
            <p class="md-card__subtitle">
                Email untuk <strong>Login dengan Google</strong>:
                <strong data-email><?= $gEmail !== '' ? htmlspecialchars($gEmail, ENT_QUOTES, 'UTF-8') : 'belum terhubung' ?></strong>
            </p>
        </div>
    </div>
    <div class="md-card__body">
        <div class="md-alert md-alert--sm md-sp-4" data-pesan role="status" style="display:none;">
            <div><div class="md-alert__text"></div></div>
        </div>
        <p class="md-hint">Data laporan, foto, dan RHK tetap berada di akun ini. Setelah diganti, email Google yang lama tidak bisa lagi membuka akun ini.</p>
        <button type="button" class="md-btn md-btn--secondary" data-mulai>
            <i class="bi bi-arrow-left-right"></i> <?= $gEmail !== '' ? 'Ganti akun Google' : 'Hubungkan akun Google' ?>
        </button>
        <div data-langkah hidden>
            <?php if ($gPerluPassword): ?>
            <div class="md-field" style="max-width:360px;">
                <label class="md-label md-label--req" for="gPassword">Password saat ini</label>
                <input type="password" id="gPassword" class="md-input" autocomplete="current-password">
            </div>
            <?php endif; ?>
            <p class="md-hint">Pilih akun Google baru:</p>
            <div data-tombol-google></div>
        </div>
    </div>
</div>
<script defer src="<?= asn_asset_href('assets/js/akun-google.js') ?>"></script>
