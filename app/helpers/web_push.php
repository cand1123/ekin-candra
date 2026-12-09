<?php
/**
 * Web Push tanpa library tambahan: tanda tangan VAPID (ES256) dan enkripsi aes128gcm (RFC 8291).
 * Butuh ekstensi openssl (PHP 7.3+ untuk openssl_pkey_derive) dan curl.
 *
 * Kunci dari environment:
 *   VAPID_PUBLIC_KEY  - titik publik P-256 tanpa kompresi (65 byte), base64url
 *   VAPID_PRIVATE_KEY - skalar privat P-256 (32 byte), base64url
 *   VAPID_SUBJECT     - mailto:... atau https://... (opsional)
 */

const ASN_P256_SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

function asn_b64url_encode($bin)
{
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function asn_b64url_decode($text)
{
    $text = strtr(trim((string)$text), '-_', '+/');
    $pad = strlen($text) % 4;
    if ($pad) {
        $text .= str_repeat('=', 4 - $pad);
    }
    $bin = base64_decode($text, true);
    return $bin === false ? '' : $bin;
}

function asn_push_env($key)
{
    $val = getenv($key);
    return $val === false ? '' : trim((string)$val);
}

/** ['public' => base64url, 'private' => base64url, 'subject' => string] atau null bila belum diatur. */
function asn_push_vapid()
{
    $pub = asn_push_env('VAPID_PUBLIC_KEY');
    $priv = asn_push_env('VAPID_PRIVATE_KEY');
    if (strlen(asn_b64url_decode($pub)) !== 65 || strlen(asn_b64url_decode($priv)) !== 32) {
        return null;
    }
    $subject = asn_push_env('VAPID_SUBJECT');
    if ($subject === '') {
        $host = asn_push_env('VERCEL_PROJECT_PRODUCTION_URL');
        $subject = $host !== '' ? 'https://' . $host : 'mailto:admin@kinerjaku.app';
    }
    return ['public' => $pub, 'private' => $priv, 'subject' => $subject];
}

function asn_der_len($len)
{
    if ($len < 0x80) {
        return chr($len);
    }
    $bytes = ltrim(pack('N', $len), "\0");
    return chr(0x80 | strlen($bytes)) . $bytes;
}

function asn_pem($label, $der)
{
    return "-----BEGIN {$label}-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END {$label}-----\n";
}

function asn_p256_public_pem($point)
{
    return asn_pem('PUBLIC KEY', hex2bin(ASN_P256_SPKI_PREFIX) . $point);
}

/** Kunci privat SEC1 (RFC 5915) dari skalar d dan titik publiknya. */
function asn_p256_private_pem($d, $point)
{
    $body = "\x02\x01\x01"
        . "\x04\x20" . $d
        . "\xa0\x0a\x06\x08" . hex2bin('2a8648ce3d030107')
        . "\xa1\x44\x03\x42\x00" . $point;
    return asn_pem('EC PRIVATE KEY', "\x30" . asn_der_len(strlen($body)) . $body);
}

function asn_p256_point_from_details(array $details)
{
    $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
    $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
    return "\x04" . $x . $y;
}

/** Pasangan kunci P-256 sementara: ['key' => resource, 'public' => 65 byte]. */
function asn_p256_generate()
{
    $opts = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
    $key = @openssl_pkey_new($opts);
    if (!$key) {
        // PHP Windows sering tidak menemukan openssl.cnf.
        foreach ([asn_push_env('OPENSSL_CONF'), dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf'] as $cnf) {
            if ($cnf !== '' && is_file($cnf)) {
                $key = @openssl_pkey_new($opts + ['config' => $cnf]);
                if ($key) {
                    break;
                }
            }
        }
    }
    if (!$key) {
        return null;
    }
    $details = openssl_pkey_get_details($key);
    return ['key' => $key, 'public' => asn_p256_point_from_details($details)];
}

/** Tanda tangan DER ECDSA -> r||s 64 byte (format JWS). */
function asn_ecdsa_der_to_raw($der)
{
    $pos = 2;
    if (ord($der[1]) & 0x80) {
        $pos += ord($der[1]) & 0x7f;
    }
    $out = '';
    for ($i = 0; $i < 2; $i++) {
        $len = ord($der[$pos + 1]);
        $int = substr($der, $pos + 2, $len);
        $out .= str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
        $pos += 2 + $len;
    }
    return $out;
}

function asn_vapid_header($endpoint, array $vapid)
{
    $parts = parse_url($endpoint);
    $aud = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    $head = asn_b64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $claims = asn_b64url_encode(json_encode([
        'aud' => $aud,
        'exp' => time() + 12 * 3600,
        'sub' => $vapid['subject'],
    ], JSON_UNESCAPED_SLASHES));
    $input = $head . '.' . $claims;
    $pem = asn_p256_private_pem(asn_b64url_decode($vapid['private']), asn_b64url_decode($vapid['public']));
    if (!openssl_sign($input, $sig, $pem, OPENSSL_ALGO_SHA256)) {
        return null;
    }
    return 'vapid t=' . $input . '.' . asn_b64url_encode(asn_ecdsa_der_to_raw($sig)) . ', k=' . $vapid['public'];
}

/**
 * Enkripsi isi pesan untuk satu langganan (RFC 8291, aes128gcm, satu record).
 * $ephemeral dan $salt hanya diisi saat pengujian dengan vektor uji.
 */
function asn_push_encrypt($payload, $uaPublic, $authSecret, $ephemeral = null, $salt = null)
{
    if (strlen($uaPublic) !== 65 || strlen($authSecret) !== 16) {
        return null;
    }
    $eph = $ephemeral ?: asn_p256_generate();
    if (!$eph) {
        return null;
    }
    $shared = openssl_pkey_derive(asn_p256_public_pem($uaPublic), $eph['key'], 32);
    if ($shared === false || strlen($shared) !== 32) {
        return null;
    }
    $salt = $salt ?: random_bytes(16);
    $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $eph['public'], $authSecret);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $tag = '';
    $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
    if ($cipher === false) {
        return null;
    }
    return $salt . pack('N', 4096) . chr(65) . $eph['public'] . $cipher . $tag;
}

/**
 * Kirim satu notifikasi. $sub = ['endpoint', 'p256dh', 'auth'] (base64url), $data = array yang dibaca sw.js.
 * Mengembalikan kode HTTP (0 bila gagal sebelum terkirim). 404/410 berarti langganan sudah tidak berlaku.
 */
function asn_push_send(array $sub, array $data, $ttl = 86400)
{
    $vapid = asn_push_vapid();
    $endpoint = (string)($sub['endpoint'] ?? '');
    if (!$vapid || stripos($endpoint, 'https://') !== 0) {
        return 0;
    }
    $body = asn_push_encrypt(
        json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        asn_b64url_decode($sub['p256dh'] ?? ''),
        asn_b64url_decode($sub['auth'] ?? '')
    );
    $auth = asn_vapid_header($endpoint, $vapid);
    if ($body === null || $auth === null) {
        return 0;
    }
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'Authorization: ' . $auth,
            'Content-Type: application/octet-stream',
            'Content-Encoding: aes128gcm',
            'TTL: ' . (int)$ttl,
            'Urgency: normal',
        ],
    ]);
    curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code;
}

function asn_push_ensure_table($mysqli)
{
    $ok = $mysqli->query('CREATE TABLE IF NOT EXISTS push_langganan (
        id BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
        user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
        endpoint TEXT NOT NULL UNIQUE,
        p256dh TEXT NOT NULL,
        auth TEXT NOT NULL,
        pengingat_terakhir DATE NULL,
        dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    if ($ok !== false) {
        // Supabase membuka skema public lewat REST API: kunci tabel dari akses anon.
        $mysqli->query('ALTER TABLE push_langganan ENABLE ROW LEVEL SECURITY');
        $mysqli->query('CREATE INDEX IF NOT EXISTS idx_push_user ON push_langganan (user_id)');
    }
    return $ok !== false;
}

function asn_push_hapus_endpoint($mysqli, $endpoint)
{
    $stmt = $mysqli->prepare('DELETE FROM push_langganan WHERE endpoint = ?');
    if ($stmt && $stmt->bind_param('s', $endpoint)) {
        $stmt->execute();
        $stmt->close();
    }
}
