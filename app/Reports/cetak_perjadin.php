<?php
/*
 * Unduhan PDF Laporan Perjalanan Dinas. Dipanggil dari app/Pages/perjadin.php
 * setelah data formulir diproses (variabel dokumen sudah tersedia).
 * Halaman ini publik: semua teks sudah di-escape/disanitasi, foto divalidasi,
 * dan Dompdf tidak diizinkan mengambil sumber dari jaringan.
 */
if (!isset($dokumentasi_list)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../helpers/report_images.php';
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
@ini_set('memory_limit', '512M');

/* Foto kiriman peramban: hanya data-URI JPEG yang valid, maksimal 60 buah. */
$foto_pdf = [];
$jumlahFoto = 0;
$kiriman = isset($_POST['foto']) && is_array($_POST['foto']) ? $_POST['foto'] : [];
foreach ($dokumentasi_list as $dok) {
    $daftar = isset($kiriman[$dok['iso']]) && is_array($kiriman[$dok['iso']]) ? $kiriman[$dok['iso']] : [];
    foreach ($daftar as $src) {
        if ($jumlahFoto >= 60 || !is_string($src) || strpos($src, 'data:image/jpeg;base64,') !== 0) {
            continue;
        }
        $biner = base64_decode(substr($src, 23), true);
        $info = $biner ? @getimagesizefromstring($biner) : false;
        if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] > 3000 || $info[1] > 3000) {
            continue;
        }
        $foto_pdf[$dok['iso']][] = [
            'src' => 'data:image/jpeg;base64,' . base64_encode($biner),
            'w' => $info[0], 'h' => $info[1], 'ow' => $info[0], 'oh' => $info[1],
        ];
        $jumlahFoto++;
    }
}

/* Kop surat: diratakan ke latar putih & diperkecil agar Dompdf cepat. */
$kopFile = dirname(__DIR__, 2) . '/public/assets/images/Screenshot 2026-10-27 230102.png';
$kop_src = '';
if (is_file($kopFile)) {
    $kopInfo = getimagesize($kopFile);
    $kop = asn_report_process_bytes((string)file_get_contents($kopFile), 'image/png', min(1400, $kopInfo[0] - 1), 95);
    $kop_src = 'data:' . $kop['mime'] . ';base64,' . base64_encode($kop['data']);
}

$untukPdf = true;
ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Perjalanan Dinas</title>
<style>
    @page { size: A4 portrait; margin: 15mm 20mm 18mm 20mm; }
    body { margin: 0; font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.35; color: #111827; }
    .letterhead { margin-bottom: 10px; }
    .letterhead__image { display: block; width: 170mm; height: auto; }
    .report-header { margin-bottom: 14px; text-align: center; background: #d7d7d7; }
    .report-header__top { padding: 12px 18px 14px 18px; }
    .report-header__title { font-weight: bold; white-space: pre-line; text-transform: uppercase; margin-bottom: 12px; color: #000; }
    .report-header__date { font-weight: bold; color: #000; }
    .report-header__instansi { white-space: pre-line; font-weight: bold; color: #000; padding: 8px 18px; background: #c8c8c8; }
    p { margin: 0 0 6px 0; }
    .doc-intro { font-weight: bold; margin-bottom: 10px; }
    .doc-section { margin-top: 8px; }
    .sec-title { font-weight: bold; margin: 0 0 5px 0; page-break-after: avoid; }
    .sec-title__number { display: inline-block; width: 36px; position: relative; top: 4px; }
    .sec-body { margin-left: 36px; }
    p.doc-p { text-align: justify; text-indent: 24px; }
    p.doc-intro { text-indent: 0; text-align: left; }
    .sec-list { margin: 0 0 6px 36px; padding-left: 18px; }
    .sec-list li { text-align: justify; margin-bottom: 2px; }
    .rich { text-align: justify; text-indent: 24px; }
    .rich p { margin: 3px 0 6px 0; }
    .rich ul, .rich ol { margin: 3px 0 6px 0; padding-left: 20px; }
    .rich ul, .rich ol, .rich li, .rich li p, .rich li div, .rich .rich__heading { text-indent: 0; }
    .sec-table-wrap { margin-left: 36px; }
    table { border-collapse: collapse; }
    .tbl-petugas { width: 100%; table-layout: fixed; }
    .tbl-petugas th, .tbl-petugas td { border: 1px solid #6b7280; padding: 5px 7px; font-size: 10pt; vertical-align: middle; word-wrap: break-word; }
    .tbl-petugas td { height: 0.9cm; }
    .tbl-petugas th { background: #eceff3; text-align: center; }
    .signature-table { width: 100%; table-layout: fixed; margin-top: 18px; <?= count($petugas_list) <= 8 ? 'page-break-inside: avoid;' : '' ?> }
    .signature-table tr { page-break-inside: avoid; }
    .signature-table td { width: 50%; vertical-align: top; line-height: 1.2; padding: 0 0 8px 0; }
    .signature-table td.signature-table__left { padding-left: 36px; padding-right: 12px; }
    .signature-table td.signature-table__right { padding-left: 12px; }
    .signature-space { height: 52px; }
    .sign-name { font-weight: bold; }
    .paper--lampiran { page-break-before: always; }
    .lampiran-title { font-weight: bold; text-align: center; text-transform: uppercase; margin-bottom: 10px; }
    .tbl-lampiran { width: 100%; table-layout: fixed; }
    .tbl-lampiran th, .tbl-lampiran td { border: 1px solid #6b7280; font-size: 10pt; padding: 6px; vertical-align: top; }
    .tbl-lampiran th { background: #eceff3; text-align: center; }
    .tbl-lampiran .tbl-lampiran__tanggal { width: 28%; }
    .lampiran-gallery__empty { font-style: italic; color: #64748b; }
    .lampiran-pdf__image { display: inline-block; vertical-align: top; margin-right: 6px; }
</style>
</head>
<body>
<?php require __DIR__ . '/../Views/partial/perjadin_dokumen.php'; ?>
</body>
</html>
<?php
$html = ob_get_clean();

$options = new \Dompdf\Options();
$options->set('isRemoteEnabled', false);
$options->set('isPhpEnabled', false);
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'Times-Roman');

$dompdf = new \Dompdf\Dompdf($options);
$dompdf->setPaper('A4', 'portrait');
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->render();

$namaFile = 'Laporan_Perjalanan_Dinas' . ($dokumentasi_list ? '_' . $dokumentasi_list[0]['iso'] : '') . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo $dompdf->output();
