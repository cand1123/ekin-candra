<?php
require_once __DIR__ . '/../../helpers/bootstrap.php';
require_login();

$uid = current_user_id();
$cachedUser = $_SESSION['asn_user'] ?? null;
if (is_array($cachedUser) && (int)($cachedUser['id'] ?? 0) === (int)$uid && isset($cachedUser['nama'])) {
    $currUser = $cachedUser;
} else {
    $stmt = $mysqli->prepare('SELECT id, nama, nip, jabatan FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $currUser = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    $currUser = [
        'id' => (int)($currUser['id'] ?? $uid),
        'nama' => (string)($currUser['nama'] ?? 'User'),
        'nip' => (string)($currUser['nip'] ?? ''),
        'jabatan' => (string)($currUser['jabatan'] ?? 'ASN'),
    ];
    $_SESSION['asn_user'] = $currUser;
}

$currPage = basename((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
if ($currPage === '' || $currPage === 'index.php') {
    $currPage = basename($_SERVER['PHP_SELF']);
}
$_namaUser = e($currUser['nama'] ?? 'User');
$_inisialUser = get_inisial($_namaUser);
$_jabatan = e($currUser['jabatan'] ?? 'ASN');

$_activePage = function ($p) use ($currPage) {
    if (is_array($p)) return in_array($currPage, $p, true) ? 'active' : '';
    return $currPage === $p ? 'active' : '';
};

$_mobileTitles = [
    'dashboard.php' => 'Beranda',
    'rekap_bulanan.php' => 'Rekap Kegiatan',
    'laporan_harian.php' => 'Kegiatan',
    'edit_laporan.php' => 'Edit Laporan',
    'rhk.php' => 'Rencana Aksi',
    'pengaturan.php' => 'Setting RHK',
    'pengaturan_drive.php' => 'Setting Drive',
    'profil.php' => 'Profil',
];
$_mobileTitle = $_mobileTitles[$currPage] ?? 'Laporan ASN';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#C4E2F5">
    <title><?= $pageTitle ?? 'Sistem Laporan ASN' ?></title>
    <link rel="icon" type="image/png" href="<?= asn_asset_href('assets/images/favicon-64.png') ?>">
    <link rel="apple-touch-icon" href="<?= asn_asset_href('assets/images/apple-touch-icon.png') ?>">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= asn_asset_href('assets/css/legacy.css') ?>" rel="stylesheet">
    <link href="<?= asn_asset_href('assets/css/style.css') ?>" rel="stylesheet">
    <link href="<?= asn_asset_href('assets/css/responsive.css') ?>" rel="stylesheet">
    <?php if (strpos((string)($bodyClass ?? ''), 'pdf-preview-mode') !== false): ?>
    <link href="<?= asn_asset_href('assets/css/pdf-preview.css') ?>" rel="stylesheet">
    <?php endif; ?>
    <link href="<?= asn_asset_href('assets/css/mobile.css') ?>" rel="stylesheet">
    <link href="<?= asn_asset_href('assets/css/halaman.css') ?>" rel="stylesheet">
</head>
<body class="<?= htmlspecialchars($bodyClass ?? '', ENT_QUOTES, 'UTF-8') ?>">
<script>
    // Terapkan status sembunyi sidebar sebelum render agar tidak berkedip
    (function () {
        try {
            if (localStorage.getItem('asnSidebarHidden') === '1') {
                document.body.classList.add('sidebar-hidden');
            }
        } catch (e) {}
    })();
</script>

<div class="app-wrapper" id="appWrapper">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebarNav" aria-label="Sidebar Navigasi">
        <div class="sidebar__brand">
            <span class="sidebar__logo brand-img" aria-hidden="true"><img src="<?= asn_asset_href('assets/images/logo-kinerjaku.png') ?>" alt=""></span>
            <span>
                <span class="sidebar__brand-title">Sistem Laporan ASN</span>
                <span class="sidebar__brand-sub">Pelaporan Kinerja Harian</span>
            </span>
        </div>
        <div class="sidebar-section-label">Menu Utama</div>
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="nav-link <?= $_activePage('dashboard.php') ?>">
                    <i class="bi bi-grid-1x2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="rekap_bulanan.php" class="nav-link <?= $_activePage(['rekap_bulanan.php', 'cetak_pdf.php']) ?>">
                    <i class="bi bi-calendar-month"></i>
                    <span>Rekap Kegiatan</span>
                </a>
            </li>
            <li>
                <a href="laporan_harian.php" class="nav-link <?= $_activePage(['laporan_harian.php', 'edit_laporan.php', 'simpan_laporan.php', 'cetak_laporan_harian.php']) ?>">
                    <i class="bi bi-journal-text"></i>
                    <span>Kegiatan</span>
                </a>
            </li>
            <li>
                <a href="perjadin.php" class="nav-link <?= $_activePage('perjadin.php') ?>">
                    <i class="bi bi-signpost-2"></i>
                    <span>Perjalanan Dinas</span>
                </a>
            </li>
            <li>
                <a href="rhk.php" class="nav-link <?= $_activePage('rhk.php') ?>">
                    <i class="bi bi-list-check"></i>
                    <span>Rencana Aksi</span>
                </a>
            </li>
            <li>
                <?php $_grupSetting = $_activePage(['pengaturan.php', 'pengaturan_drive.php']) === 'active'; ?>
                <details class="nav-group<?= $_grupSetting ? ' is-current' : '' ?>"<?= $_grupSetting ? ' open' : '' ?>>
                    <summary class="nav-link">
                        <i class="bi bi-gear"></i>
                        <span>Setting</span>
                        <span class="nav-group__panah" aria-hidden="true"></span>
                    </summary>
                    <ul class="nav-group__menu">
                        <li>
                            <a href="pengaturan.php" class="nav-link <?= $_activePage('pengaturan.php') ?>">
                                <span>Setting RHK</span>
                            </a>
                        </li>
                        <li>
                            <a href="pengaturan_drive.php" class="nav-link <?= $_activePage('pengaturan_drive.php') ?>">
                                <span>Setting Drive</span>
                            </a>
                        </li>
                    </ul>
                </details>
            </li>
        </ul>
        <div class="sidebar__user">
            <a href="profil.php" class="sidebar__user-info<?= $_activePage('profil.php') === 'active' ? ' is-active' : '' ?>" title="Profil Saya">
                <span class="sidebar__user-avatar" aria-hidden="true"><?= $_inisialUser ?></span>
                <span class="sidebar__user-teks">
                    <strong><?= $_namaUser ?></strong>
                    <small><?= $_jabatan ?></small>
                </span>
            </a>
            <a href="logout.php" class="sidebar__keluar" title="Keluar" aria-label="Keluar" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </aside>

    <div id="sidebarBackdrop"></div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="topbar-hide" id="sidebarHideBtn" aria-label="Sembunyikan Sidebar" title="Sembunyikan Sidebar">
                    <i class="bi bi-layout-sidebar-inset"></i>
                </button>
                <a class="m-brand" href="dashboard.php">
                    <span class="m-brand__mark brand-img" aria-hidden="true"><img src="<?= asn_asset_href('assets/images/logo-kinerjaku.png') ?>" alt=""></span>
                    <span class="m-brand__copy">
                        <strong><?= e($_mobileTitle) ?></strong>
                        <small>Sistem Laporan ASN</small>
                    </span>
                </a>
            </div>
            <div class="topbar-right">
                <button type="button" class="topbar-notif" aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                    <span class="notif-dot" aria-hidden="true"></span>
                </button>
                <div class="dropdown">
                    <button type="button" class="topbar-user" data-bs-toggle="dropdown" aria-expanded="false" id="userDropdownBtn">
                        <div class="avatar" aria-hidden="true"><?= $_inisialUser ?></div>
                        <div class="user-text">
                            <strong><?= $_namaUser ?></strong>
                            <small><?= $_jabatan ?></small>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdownBtn">
                        <li>
                            <a class="dropdown-item" href="profil.php">
                                <i class="bi bi-person-gear"></i>
                                <span>Profil Saya</span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="logout.php">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Keluar</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="page-content" id="pageContent">
