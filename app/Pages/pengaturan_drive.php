<?php
/* Setting Drive: folder Google Drive tujuan per jenis laporan, tahun, dan bulan. */
require_once __DIR__ . '/../helpers/session.php';
require_login();
require_once dirname(__DIR__, 2) . '/app/Config/database.php';

$uid = current_user_id();
$pageTitle = 'Setting Drive - Sistem Laporan ASN';
require_once __DIR__ . '/../Views/layouts/header.php';
?>

<div class="md-page-header">
    <div>
        <h2 class="md-page-header__title"><i class="bi bi-cloud"></i>Setting Drive</h2>
    </div>
</div>

<?php require __DIR__ . '/../Views/partial/drive_settings.php'; ?>

<?php require_once __DIR__ . '/../Views/layouts/footer.php'; ?>
