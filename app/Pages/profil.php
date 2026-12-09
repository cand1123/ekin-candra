<?php
$pageTitle = 'Profil';
require_once __DIR__ . '/../Views/layouts/header.php';

$uid = current_user_id();
$msg = '';
$msgType = '';

/* Helper: cek keberadaan tabel (skema dapat berbeda antar instalasi) */
if (!function_exists('profil_tabel_ada')) {
    function profil_tabel_ada($mysqli, $namaTabel) {
        $res = @$mysqli->query("SHOW TABLES LIKE '" . $mysqli->real_escape_string($namaTabel) . "'");
        $ada = $res && $res->num_rows > 0;
        if ($res) { $res->free(); }
        return $ada;
    }
}
if (!function_exists('profil_hitung')) {
    function profil_hitung($mysqli, $sql, $uid) {
        $stmt = @$mysqli->prepare($sql);
        if (!$stmt) { return 0; }
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $total = 0;
        $res = $stmt->get_result();
        if ($res) { $row = $res->fetch_row(); $total = $row ? (int)$row[0] : 0; $res->free(); }
        $stmt->close();
        return $total;
    }
}

if (function_exists('asn_schema_is_current') && asn_schema_is_current()) {
    $adaTabelRencanaAksi = true;
    $adaTabelCapaian = true;
} else {
    $adaTabelRencanaAksi = profil_tabel_ada($mysqli, 'rencana_aksi');
    $adaTabelCapaian = profil_tabel_ada($mysqli, 'rhk_bulanan_capaian');
}

$stmt = $mysqli->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
$stmt->bind_param('i', $uid); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['simpan_profil'])) {
        $nama = trim($_POST['nama'] ?? '');
        $nip = trim($_POST['nip'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $unit_kerja = trim($_POST['unit_kerja'] ?? '');
        $instansi = trim($_POST['instansi'] ?? '');
        $username = trim($_POST['username'] ?? '');

        if (empty($nama) || empty($username)) {
            $msg = 'Nama dan Username tidak boleh kosong.'; $msgType = 'danger';
        } else {
            $fotoPath = $user['foto'];
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $tmp = $_FILES['foto']['tmp_name'];
                $type = mime_content_type($tmp);
                $size = $_FILES['foto']['size'];
                $allowed = ['image/jpeg' => 'jpg', 'image/jpg' => 'jpg', 'image/png' => 'png'];
                if (isset($allowed[$type]) && $size <= 2 * 1024 * 1024) {
                    $ext = $allowed[$type];
                    $namaBaru = 'profil_' . $uid . '_' . time() . '.' . $ext;
                    $stored = asn_store_upload($tmp, 'assets/images/' . $namaBaru, $type);
                    if ($stored !== false) {
                        if ($fotoPath && $fotoPath !== $stored) {
                            asn_delete_stored($fotoPath);
                        }
                        $fotoPath = $stored;
                    }
                }
            }

            $stmtUpd = $mysqli->prepare('UPDATE users SET nama=?, nip=?, jabatan=?, unit_kerja=?, instansi=?, username=?, foto=? WHERE id=?');
            $stmtUpd->bind_param('sssssssi', $nama, $nip, $jabatan, $unit_kerja, $instansi, $username, $fotoPath, $uid);
            $ok = $stmtUpd->execute();
            $stmtUpd->close();
            $msg = $ok ? 'Profil berhasil diperbarui.' : 'Gagal memperbarui profil. Username mungkin sudah digunakan.';
            $msgType = $ok ? 'success' : 'danger';

            $stmt = $mysqli->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
            $stmt->bind_param('i', $uid); $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($ok && is_array($user)) {
                $_SESSION['asn_user'] = [
                    'id' => (int)$uid,
                    'nama' => (string)($user['nama'] ?? ''),
                    'nip' => (string)($user['nip'] ?? ''),
                    'jabatan' => (string)($user['jabatan'] ?? ''),
                ];
                $_SESSION['username'] = (string)($user['username'] ?? '');
            }
        }
    } elseif (isset($_POST['ubah_password'])) {
        $old = $_POST['password_lama'] ?? '';
        $baru = $_POST['password_baru'] ?? '';
        $konf = $_POST['password_konfirmasi'] ?? '';
        if (!password_verify($old, $user['password'])) {
            $msg = 'Password lama salah.'; $msgType = 'danger';
        } elseif (strlen($baru) < 6) {
            $msg = 'Password baru minimal 6 karakter.'; $msgType = 'danger';
        } elseif ($baru !== $konf) {
            $msg = 'Konfirmasi password tidak sesuai.'; $msgType = 'danger';
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $stmtP = $mysqli->prepare('UPDATE users SET password=? WHERE id=?');
            $stmtP->bind_param('si', $hash, $uid);
            $ok = $stmtP->execute(); $stmtP->close();
            $msg = $ok ? 'Password berhasil diubah.' : 'Gagal mengubah password.';
            $msgType = $ok ? 'success' : 'danger';
        }
    } elseif (isset($_POST['hapus_semua'])) {
        $sukses = true;

        /* 1) Hapus berkas bukti kegiatan dari disk */
        $stmtB = $mysqli->prepare('SELECT path_file FROM bukti_kegiatan WHERE user_id = ?');
        if ($stmtB) {
            $stmtB->bind_param('i', $uid); $stmtB->execute();
            $resB = $stmtB->get_result();
            while ($rB = $resB->fetch_assoc()) {
                if (!empty($rB['path_file'])) { asn_delete_stored($rB['path_file']); }
            }
            $stmtB->close();
        }

        /* 2) Hapus data anak terlebih dahulu agar tidak terganjal foreign key */
        $stmt = $mysqli->prepare('DELETE FROM bukti_kegiatan WHERE user_id = ?');
        if ($stmt) { $stmt->bind_param('i', $uid); if (!$stmt->execute()) { $sukses = false; } $stmt->close(); }

        $stmt = $mysqli->prepare('DELETE FROM laporan_harian WHERE user_id = ?');
        if ($stmt) { $stmt->bind_param('i', $uid); if (!$stmt->execute()) { $sukses = false; } $stmt->close(); }

        if ($adaTabelRencanaAksi) {
            $stmt = $mysqli->prepare('DELETE ra FROM rencana_aksi ra INNER JOIN rencana_hasil_kerja r ON ra.rhk_id = r.id WHERE r.user_id = ?');
            if ($stmt) { $stmt->bind_param('i', $uid); if (!$stmt->execute()) { $sukses = false; } $stmt->close(); }
        }

        if ($adaTabelCapaian) {
            $stmt = $mysqli->prepare('DELETE FROM rhk_bulanan_capaian WHERE user_id = ?');
            if ($stmt) { $stmt->bind_param('i', $uid); if (!$stmt->execute()) { $sukses = false; } $stmt->close(); }
        }

        $stmt = $mysqli->prepare('DELETE FROM rencana_hasil_kerja WHERE user_id = ?');
        if ($stmt) { $stmt->bind_param('i', $uid); if (!$stmt->execute()) { $sukses = false; } $stmt->close(); }

        $msg = $sukses
            ? 'Semua data berhasil dihapus. Sistem kembali ke kondisi awal.'
            : 'Sebagian data gagal dihapus. Silakan coba lagi.';
        $msgType = $sukses ? 'success' : 'danger';
    }
}

/* Ringkasan jumlah data untuk modal konfirmasi (dihitung setelah proses POST) */
$totalLaporan = profil_hitung($mysqli, 'SELECT COUNT(*) FROM laporan_harian WHERE user_id = ?', $uid);
$totalBukti   = profil_hitung($mysqli, 'SELECT COUNT(*) FROM bukti_kegiatan WHERE user_id = ?', $uid);
$totalRHK     = profil_hitung($mysqli, 'SELECT COUNT(*) FROM rencana_hasil_kerja WHERE user_id = ?', $uid);
$totalAksi    = $adaTabelRencanaAksi
    ? profil_hitung($mysqli, 'SELECT COUNT(*) FROM rencana_aksi ra INNER JOIN rencana_hasil_kerja r ON ra.rhk_id = r.id WHERE r.user_id = ?', $uid)
    : 0;
$totalCapaian = $adaTabelCapaian
    ? profil_hitung($mysqli, 'SELECT COUNT(*) FROM rhk_bulanan_capaian WHERE user_id = ?', $uid)
    : 0;
$totalSemuaData = $totalLaporan + $totalBukti + $totalRHK + $totalAksi + $totalCapaian;
?>

<?php
$fotoUrl = (string)($user['foto'] ?? '');
$fotoAda = $fotoUrl !== '' && (
    preg_match('#^https?://#i', $fotoUrl)
    || is_file(dirname(__DIR__, 2) . '/public/' . $fotoUrl)
);
/* Tab yang dibuka setelah formulir dikirim. */
$tabAktif = isset($_POST['ubah_password']) ? 'keamanan' : (isset($_POST['hapus_semua']) ? 'lainnya' : 'diri');
$tabs = ['diri' => 'Data Diri', 'keamanan' => 'Keamanan', 'drive' => 'Google Drive', 'lainnya' => 'Lainnya'];
$ringkasData = [
    'Laporan Harian'      => $totalLaporan . ' data',
    'Bukti Kegiatan'      => $totalBukti . ' berkas',
    'Rencana Hasil Kerja' => $totalRHK . ' data',
    'Rencana Aksi'        => $totalAksi . ' data',
    'Capaian Bulanan'     => $totalCapaian . ' data',
];
?>

<div class="pf">
<header class="pf-kepala">
    <?php if ($fotoAda): ?>
        <img src="<?= htmlspecialchars($fotoUrl) ?>" alt="Foto Profil" class="pf-foto">
    <?php else: ?>
        <span class="pf-foto" aria-hidden="true"><i class="bi bi-person"></i></span>
    <?php endif; ?>
    <div class="pf-kepala__teks">
        <h2><?= htmlspecialchars((string)$user['nama']) ?></h2>
        <p><?= htmlspecialchars(implode(' · ', array_filter([(string)($user['jabatan'] ?? ''), (string)($user['unit_kerja'] ?? '')]))) ?></p>
    </div>
</header>

<?php if ($msg): ?>
    <div class="md-alert md-alert--<?= $msgType === 'success' ? 'success' : 'danger' ?> md-sp-4" role="alert">
        <span class="md-alert__icon" aria-hidden="true">
            <i class="bi bi-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
        </span>
        <div><div class="md-alert__text"><?= htmlspecialchars($msg) ?></div></div>
    </div>
<?php endif; ?>

<div class="pf-tabs" role="tablist" aria-label="Bagian profil">
    <?php foreach ($tabs as $id => $judul): ?>
        <button type="button" class="pf-tab<?= $id === $tabAktif ? ' active' : '' ?>" role="tab" id="tab-<?= $id ?>"
                data-bs-toggle="tab" data-bs-target="#panel-<?= $id ?>" aria-controls="panel-<?= $id ?>"
                aria-selected="<?= $id === $tabAktif ? 'true' : 'false' ?>"><?= $judul ?></button>
    <?php endforeach; ?>
</div>

<div class="tab-content">
    <div class="tab-pane<?= $tabAktif === 'diri' ? ' show active' : '' ?>" id="panel-diri" role="tabpanel" aria-labelledby="tab-diri">
        <section class="md-card">
            <div class="md-card__body">
                <form method="POST" action="" enctype="multipart/form-data" data-guard-submit>
                    <div class="row g-3">
                        <?php
                        $isian = [
                            ['nama', 'profilNama', 'Nama Lengkap', true],
                            ['nip', 'profilNip', 'NIP', false],
                            ['jabatan', 'profilJabatan', 'Jabatan', false],
                            ['unit_kerja', 'profilUnit', 'Unit Kerja', false],
                            ['instansi', 'profilInstansi', 'Instansi', false],
                            ['username', 'profilUsername', 'Username', true],
                        ];
                        foreach ($isian as [$kolom, $idIsian, $label, $wajib]): ?>
                        <div class="col-12 col-md-6">
                            <div class="md-field">
                                <label class="md-label<?= $wajib ? ' md-label--req' : '' ?>" for="<?= $idIsian ?>"><?= $label ?></label>
                                <input type="text" name="<?= $kolom ?>" id="<?= $idIsian ?>" class="md-input"<?= $wajib ? ' required' : '' ?> value="<?= htmlspecialchars((string)$user[$kolom]) ?>">
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <div class="col-12">
                            <span class="md-label">Ganti Foto Profil</span>
                            <div class="md-upload pf-unggah" id="uploadAreaProfil" role="button" tabindex="0" data-upload-target="foto_profil" aria-label="Pilih atau seret foto profil">
                                <i class="bi bi-cloud-upload md-upload__icon" aria-hidden="true"></i>
                                <div class="md-upload__text">Seret foto ke sini atau <strong>klik untuk memilih</strong></div>
                                <div class="md-upload__hint">JPG/PNG · maks. 2 MB</div>
                            </div>
                            <input type="file" name="foto" id="foto_profil" accept="image/jpeg,image/png,image/jpg" style="display:none;">
                            <div id="foto_preview" class="md-upload-preview"></div>
                        </div>
                    </div>
                    <div class="pf-aksi">
                        <button type="submit" name="simpan_profil" value="1" class="md-btn md-btn--primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <div class="tab-pane<?= $tabAktif === 'keamanan' ? ' show active' : '' ?>" id="panel-keamanan" role="tabpanel" aria-labelledby="tab-keamanan">
        <section class="md-card">
            <div class="md-card__header"><div><h5 class="md-card__title">Ubah Password</h5></div></div>
            <div class="md-card__body">
                <form method="POST" action="" data-guard-submit>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="md-field">
                                <label class="md-label md-label--req" for="profilPassLama">Password Lama</label>
                                <input type="password" name="password_lama" id="profilPassLama" class="md-input" autocomplete="current-password" required>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="md-field">
                                <label class="md-label md-label--req" for="profilPassBaru">Password Baru</label>
                                <input type="password" name="password_baru" id="profilPassBaru" class="md-input" autocomplete="new-password" required minlength="6">
                                <div class="md-hint">Minimal 6 karakter.</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="md-field">
                                <label class="md-label md-label--req" for="profilPassKonfirmasi">Konfirmasi Password Baru</label>
                                <input type="password" name="password_konfirmasi" id="profilPassKonfirmasi" class="md-input" autocomplete="new-password" required>
                            </div>
                        </div>
                    </div>
                    <div class="pf-aksi">
                        <button type="submit" name="ubah_password" value="1" class="md-btn md-btn--primary">Perbarui Password</button>
                    </div>
                
</form>
                <p class="md-hint">Akun dibuat <?= tanggal_id($user['created_at']) . ' ' . (new DateTime($user['created_at']))->format('Y H:i') ?></p>
            </div>
        </section>
        <?php require __DIR__ . '/../Views/partial/google_account.php'; ?>
    </div>

    <div class="tab-pane<?= $tabAktif === 'drive' ? ' show active' : '' ?>" id="panel-drive" role="tabpanel" aria-labelledby="tab-drive">
        <?php require __DIR__ . '/../Views/partial/drive_settings.php'; ?>
    </div>

    <div class="tab-pane<?= $tabAktif === 'lainnya' ? ' show active' : '' ?>" id="panel-lainnya" role="tabpanel" aria-labelledby="tab-lainnya">
        <?php require_once __DIR__ . '/../helpers/web_push.php'; $_vapid = asn_push_vapid(); ?>
        <section class="md-card" id="kartuNotif" data-vapid="<?= e($_vapid['public'] ?? '') ?>">
            <div class="md-card__header"><div><h5 class="md-card__title">Notifikasi</h5></div></div>
            <div class="md-card__body">
                <p class="md-mb-3">Dapatkan pengingat di ponsel bila belum mencatat kegiatan harian, walau aplikasi sedang ditutup.</p>
                <div class="notif-aksi">
                    <button type="button" class="md-btn md-btn--primary" id="notifToggle" disabled>Aktifkan</button>
                    <button type="button" class="md-btn md-btn--secondary" id="notifUji" hidden>
                        <i class="bi bi-send"></i> Kirim notifikasi uji
                    </button>
                </div>
                <p class="md-hint notif-status" id="notifStatus" role="status">Memeriksa perangkat…</p>
            </div>
        </section>
        <section class="md-card">
            <div class="md-card__header"><div><h5 class="md-card__title">Ekstensi Kinerjaku</h5></div></div>
            <div class="md-card__body">
                <p class="md-mb-3">Ekstensi Chrome untuk memindahkan laporan harian ke form Kinerja Harian BKN, satu per satu.</p>
                <ol class="md-mb-3">
                    <li>Unduh berkas zip dan ekstrak ke folder tetap, misalnya <code>Documents\Kinerjaku</code>.</li>
                    <li>Buka <code>chrome://extensions</code>, nyalakan <strong>Mode pengembang</strong>.</li>
                    <li>Klik <strong>Muat yang belum dibungkus</strong>, lalu pilih folder hasil ekstraksi.</li>
                </ol>
                <a class="md-btn md-btn--secondary" href="downloads/Kinerjaku-0.6.0.zip" download>
                    <i class="bi bi-download"></i> Unduh Kinerjaku (v0.6.0)
                </a>
            </div>
        </section>
        <section class="pf-zona" aria-labelledby="judulZona">
            <h5 class="pf-zona__judul" id="judulZona"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>Zona Berbahaya</h5>
            <div class="pf-zona__kotak">
                <div class="pf-zona__baris">
                    <div>
                        <strong>Hapus semua data</strong>
                        <p>Akun dan profil tetap tersimpan. Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                    <button type="button" class="pf-zona__tombol" data-bs-toggle="modal" data-bs-target="#modalHapusSemua" <?= $totalSemuaData === 0 ? 'disabled' : '' ?>>
                        Hapus Semuanya
                    </button>
                </div>
                <dl class="pf-zona__data">
                    <?php foreach ($ringkasData as $label => $nilai): ?>
                    <div><dt><?= $label ?></dt><dd><?= (int)$nilai ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </div>
        </section>
    </div>
</div>
</div>

<!-- ============== MODAL KONFIRMASI HAPUS SEMUA ============== -->
<div class="modal fade md-modal" id="modalHapusSemua" tabindex="-1" aria-labelledby="modalHapusSemuaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered md-modal__dialog md-modal__dialog--md">
        <div class="modal-content">
            <form method="POST" action="" data-guard-submit>
                <input type="hidden" name="hapus_semua" value="1">
                <div class="modal-header">
                    <div>
                        <h5 class="md-modal__title" id="modalHapusSemuaLabel">Hapus semua data</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="md-alert md-alert--danger md-alert--sm md-sp-6" role="alert">
                        <span class="md-alert__icon" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></span>
                        <div>
                            <div class="md-alert__title">Data akan hilang permanen</div>
                            <div class="md-alert__text">Seluruh data di bawah ini akan dihapus dan tidak dapat dikembalikan.</div>
                        </div>
                    </div>
                    <div class="md-confirm-list">
                        <div class="md-confirm-list__row">
                            <div class="md-confirm-list__label">Laporan Harian</div>
                            <div class="md-confirm-list__value"><?= (int)$totalLaporan ?> data</div>
                        </div>
                        <div class="md-confirm-list__row">
                            <div class="md-confirm-list__label">Bukti Kegiatan</div>
                            <div class="md-confirm-list__value"><?= (int)$totalBukti ?> berkas</div>
                        </div>
                        <div class="md-confirm-list__row">
                            <div class="md-confirm-list__label">Rencana Hasil Kerja</div>
                            <div class="md-confirm-list__value"><?= (int)$totalRHK ?> data</div>
                        </div>
                        <div class="md-confirm-list__row">
                            <div class="md-confirm-list__label">Rencana Aksi</div>
                            <div class="md-confirm-list__value"><?= (int)$totalAksi ?> data</div>
                        </div>
                        <div class="md-confirm-list__row">
                            <div class="md-confirm-list__label">Capaian Bulanan</div>
                            <div class="md-confirm-list__value"><?= (int)$totalCapaian ?> data</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="md-btn md-btn--ghost" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle" aria-hidden="true"></i> Batal
                    </button>
                    <button type="submit" class="md-btn md-btn--danger">
                        <i class="bi bi-trash3" aria-hidden="true"></i> Hapus Semuanya
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../Views/layouts/footer.php'; ?>
<script src="<?= asn_asset_href('assets/js/notifikasi.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    /* Tautan seperti profil.php#folder-drive membuka tab yang memuatnya. */
    var sasaran = window.location.hash && document.getElementById(window.location.hash.slice(1));
    var panel = sasaran && sasaran.closest('.tab-pane');
    if (panel && window.bootstrap) {
        bootstrap.Tab.getOrCreateInstance(document.querySelector('[data-bs-target="#' + panel.id + '"]')).show();
    }
    if (typeof setupImagePreview === 'function') {
        setupImagePreview('foto_profil', 'foto_preview', 1);
    }
});
</script>
