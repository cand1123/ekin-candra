<?php
/**
 * Pelacakan laporan harian yang sudah disubmit ke E-Kinerja BKN.
 * Ada baris di bkn_submit = sudah disubmit; tidak ada = belum.
 * Kuncinya laporan_id, jadi status ikut terhapus bersama laporannya.
 */

/** Dibuat saat status pertama kali dicatat. */
function asn_bkn_ensure_table($mysqli)
{
    $ok = $mysqli->query('CREATE TABLE IF NOT EXISTS bkn_submit (
        laporan_id BIGINT PRIMARY KEY REFERENCES laporan_harian (id) ON DELETE CASCADE,
        disubmit_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    if ($ok !== false) {
        // Supabase membuka skema public lewat REST API: kunci tabel dari akses anon.
        $mysqli->query('ALTER TABLE bkn_submit ENABLE ROW LEVEL SECURITY');
    }
    return $ok !== false;
}

/**
 * [laporan_id => ['tanggal' => 'Y-m-d', 'disubmit_pada' => '...']] untuk laporan pada rentang tanggal.
 * Array kosong bila belum ada yang dicatat; null bila gagal dibaca, agar tidak dianggap "belum disubmit".
 */
function asn_bkn_status($mysqli, $uid, $awal, $akhir)
{
    $cek = $mysqli->query("SELECT to_regclass('public.bkn_submit') AS tabel");
    if (!$cek) {
        return null;
    }
    $row = $cek->fetch_assoc();
    if (empty($row['tabel'])) {
        return [];
    }
    $stmt = $mysqli->prepare('SELECT bs.laporan_id, bs.disubmit_pada, lh.tanggal
        FROM bkn_submit bs
        INNER JOIN laporan_harian lh ON lh.id = bs.laporan_id
        WHERE lh.user_id = ? AND lh.tanggal BETWEEN ? AND ?');
    if (!$stmt) {
        return null;
    }
    $uid = (int)$uid;
    if (!$stmt->bind_param('iss', $uid, $awal, $akhir) || !$stmt->execute()) {
        return null;
    }
    $out = [];
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $out[(int)$row['laporan_id']] = [
            'tanggal' => (string)$row['tanggal'],
            'disubmit_pada' => substr((string)$row['disubmit_pada'], 0, 19),
        ];
    }
    $stmt->close();
    return $out;
}
