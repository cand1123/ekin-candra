<?php
/*
 * Pindahkan "Login dengan Google" milik akun yang sedang masuk ke akun Google lain.
 * Data aplikasi tidak disentuh karena terikat pada ID pengguna.
 */
require_once dirname(__DIR__) . '/helpers/session.php';
require_once dirname(__DIR__, 2) . '/app/Config/database.php';
require_once dirname(__DIR__) . '/Config/app.php';
require_once dirname(__DIR__, 2) . '/public/google_verify.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function akun_balas($kode, $data)
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_logged_in()) {
    akun_balas(403, ['ok' => false, 'error' => 'Sesi berakhir. Silakan masuk ulang.']);
}
// Header khusus ini tidak bisa dikirim formulir dari situs lain (perlindungan CSRF).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'asn-akun') {
    akun_balas(400, ['ok' => false, 'error' => 'Permintaan tidak valid.']);
}

$uid = (int)current_user_id();

$stmt = $mysqli->prepare('SELECT id, password, auth_provider FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $uid);
$stmt->execute();
$saya = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$saya) {
    akun_balas(404, ['ok' => false, 'error' => 'Akun tidak ditemukan.']);
}

/* Akun berpassword wajib mengulang password, agar sesi yang ditinggal terbuka tidak bisa diambil alih. */
if (($saya['auth_provider'] ?? 'local') !== 'google' && !empty($saya['password'])) {
    if (!password_verify((string)($_POST['password'] ?? ''), $saya['password'])) {
        akun_balas(422, ['ok' => false, 'error' => 'Password saat ini salah.']);
    }
}

$payload = google_verify_id_token(trim((string)($_POST['credential'] ?? '')), GOOGLE_CLIENT_ID);
if (!$payload) {
    akun_balas(422, ['ok' => false, 'error' => 'Verifikasi Google gagal. Silakan coba lagi.']);
}
$googleId = (string)($payload['sub'] ?? '');
$email = strtolower(trim((string)($payload['email'] ?? '')));
$terverifikasi = $payload['email_verified'] ?? false;
if ($googleId === '' || $email === '' || !($terverifikasi === true || $terverifikasi === 'true')) {
    akun_balas(422, ['ok' => false, 'error' => 'Email Google tidak lengkap atau belum terverifikasi.']);
}

/* Cek apakah akun Google ini sudah menempel pada pengguna lain. */
$stmt = $mysqli->prepare('SELECT id FROM users WHERE (google_id = ? OR LOWER(email) = ?) AND id <> ?');
$stmt->bind_param('ssi', $googleId, $email, $uid);
$stmt->execute();
$res = $stmt->get_result();
$lain = [];
while ($row = $res->fetch_assoc()) {
    $lain[] = (int)$row['id'];
}
$stmt->close();

foreach ($lain as $idLain) {
    $jumlah = 0;
    foreach (['laporan_harian', 'rencana_hasil_kerja'] as $tabel) {
        $c = $mysqli->prepare("SELECT COUNT(*) AS n FROM {$tabel} WHERE user_id = ?");
        if (!$c) {
            akun_balas(500, ['ok' => false, 'error' => 'Gagal memeriksa akun lain.']);
        }
        $c->bind_param('i', $idLain);
        if (!$c->execute()) {
            akun_balas(500, ['ok' => false, 'error' => 'Gagal memeriksa akun lain.']);
        }
        $r = $c->get_result()->fetch_assoc();
        $jumlah += (int)($r['n'] ?? 0);
        $c->close();
    }
    if ($jumlah > 0) {
        akun_balas(409, ['ok' => false, 'error' => 'Email ' . $email . ' sudah dipakai akun lain yang berisi data. Pilih email lain, atau kosongkan akun tersebut lebih dulu.']);
    }
}

$mysqli->begin_transaction();
$berhasil = true;
/* Akun lain yang kosong (mis. terbentuk karena pernah login sekali) dilepas dari email ini, tidak dihapus. */
foreach ($lain as $idLain) {
    $u = $mysqli->prepare('UPDATE users SET email = NULL, google_id = NULL WHERE id = ?');
    $u->bind_param('i', $idLain);
    $berhasil = $berhasil && $u->execute();
    $u->close();
}
if ($berhasil) {
    $u = $mysqli->prepare('UPDATE users SET email = ?, google_id = ? WHERE id = ?');
    $u->bind_param('ssi', $email, $googleId, $uid);
    $berhasil = $u->execute();
    $u->close();
}
if (!$berhasil) {
    $mysqli->rollback();
    akun_balas(500, ['ok' => false, 'error' => 'Gagal menyimpan akun Google baru.']);
}
$mysqli->commit();

akun_balas(200, ['ok' => true, 'email' => $email, 'dilepas' => count($lain)]);
