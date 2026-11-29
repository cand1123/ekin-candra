        </main>
        <footer class="app-footer">
            <small>&copy; 2026 Sistem Laporan ASN. Hak Cipta Dilindungi.</small>
            <div class="footer-links" aria-label="Link Footer">
                <a href="#" title="Kebijakan Privasi">Privasi</a>
                <span class="footer-sep" aria-hidden="true"></span>
                <a href="#" title="Ketentuan Layanan">Ketentuan</a>
                <span class="footer-sep" aria-hidden="true"></span>
                <a href="#" title="Pusat Bantuan">Bantuan</a>
            </div>
        </footer>
    </div>
</div>

<?php
$_mHome = $_activePage('dashboard.php') === 'active';
$_mKegiatan = $_activePage(['laporan_harian.php', 'edit_laporan.php']) === 'active';
$_mRekap = $_activePage('rekap_bulanan.php') === 'active';
$_mRencana = $_activePage('rhk.php') === 'active';
$_mMenu = $_activePage(['pengaturan.php', 'pengaturan_drive.php', 'profil.php', 'perjadin.php']) === 'active';
?>
<nav class="m-tabbar" aria-label="Navigasi utama">
    <a href="dashboard.php" class="m-tabbar__item<?= $_mHome ? ' is-active' : '' ?>"<?= $_mHome ? ' aria-current="page"' : '' ?>>
        <i class="bi bi-house-door"></i><span>Beranda</span>
    </a>
    <a href="laporan_harian.php" class="m-tabbar__item<?= $_mKegiatan ? ' is-active' : '' ?>"<?= $_mKegiatan ? ' aria-current="page"' : '' ?>>
        <i class="bi bi-journal-text"></i><span>Kegiatan</span>
    </a>
    <a href="rekap_bulanan.php" class="m-tabbar__item<?= $_mRekap ? ' is-active' : '' ?>"<?= $_mRekap ? ' aria-current="page"' : '' ?>>
        <i class="bi bi-calendar-month"></i><span>Rekap</span>
    </a>
    <a href="rhk.php" class="m-tabbar__item<?= $_mRencana ? ' is-active' : '' ?>"<?= $_mRencana ? ' aria-current="page"' : '' ?>>
        <i class="bi bi-list-check"></i><span>Rencana</span>
    </a>
    <button type="button" class="m-tabbar__item<?= $_mMenu ? ' is-active' : '' ?>" id="mMenuBtn" aria-expanded="false" aria-controls="mMenuSheet">
        <i class="bi bi-grid"></i><span>Menu</span>
    </button>
</nav>

<div class="m-sheet" id="mMenuSheet" hidden>
    <button type="button" class="m-sheet__backdrop" data-m-close aria-label="Tutup menu"></button>
    <div class="m-sheet__panel" role="dialog" aria-modal="true" aria-labelledby="mMenuTitle">
        <div class="m-sheet__handle" aria-hidden="true"></div>
        <div class="m-sheet__head">
            <div class="m-sheet__who">
                <span class="m-sheet__avatar" aria-hidden="true"><?= $_inisialUser ?></span>
                <span>
                    <strong id="mMenuTitle"><?= $_namaUser ?></strong>
                    <small><?= $_jabatan ?></small>
                </span>
            </div>
            <button type="button" class="m-sheet__close" data-m-close aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="m-sheet__list">
            <a class="m-sheet__link<?= $_activePage('perjadin.php') === 'active' ? ' is-active' : '' ?>" href="perjadin.php">
                <i class="bi bi-signpost-2"></i><span>Perjalanan Dinas</span>
            </a>
            <div class="m-sheet__group"><i class="bi bi-gear"></i><span>Setting</span></div>
            <a class="m-sheet__link m-sheet__link--sub<?= $_activePage('pengaturan.php') === 'active' ? ' is-active' : '' ?>" href="pengaturan.php">
                <i class="bi bi-list-check"></i><span>Setting RHK</span>
            </a>
            <a class="m-sheet__link m-sheet__link--sub<?= $_activePage('pengaturan_drive.php') === 'active' ? ' is-active' : '' ?>" href="pengaturan_drive.php">
                <i class="bi bi-cloud"></i><span>Setting Drive</span>
            </a>
            <a class="m-sheet__link<?= $_activePage('profil.php') === 'active' ? ' is-active' : '' ?>" href="profil.php">
                <i class="bi bi-person-gear"></i><span>Profil Saya</span>
            </a>
            <a class="m-sheet__link m-sheet__link--danger" href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
                <i class="bi bi-box-arrow-right"></i><span>Keluar</span>
            </a>
        </div>
    </div>
</div>
<script>
(function () {
    var btn = document.getElementById('mMenuBtn');
    var sheet = document.getElementById('mMenuSheet');
    if (!btn || !sheet) return;

    function openSheet() {
        sheet.hidden = false;
        document.body.classList.add('m-sheet-open');
        btn.setAttribute('aria-expanded', 'true');
    }

    function closeSheet() {
        sheet.hidden = true;
        document.body.classList.remove('m-sheet-open');
        btn.setAttribute('aria-expanded', 'false');
    }

    btn.addEventListener('click', function () {
        if (sheet.hidden) openSheet();
        else closeSheet();
    });

    sheet.querySelectorAll('[data-m-close]').forEach(function (el) {
        el.addEventListener('click', closeSheet);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !sheet.hidden) closeSheet();
    });
})();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asn_asset_href('assets/js/app.js') ?>"></script>
<script src="<?= asn_asset_href('assets/js/validation.js') ?>"></script>
</body>
</html>
