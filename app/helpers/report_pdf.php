<?php
/**
 * Render HTML laporan menjadi PDF dan kirim ke browser.
 * Hasil disimpan di cache berdasarkan isi HTML: selama data laporan tidak berubah,
 * pembukaan berikutnya tidak perlu menjalankan Dompdf lagi. Perubahan apa pun pada
 * data, foto, atau template mengubah HTML sehingga PDF dibuat ulang otomatis.
 */

if (!defined('ASN_REPORT_PDF_VERSION')) {
    define('ASN_REPORT_PDF_VERSION', '2');  // naikkan bila cara render PDF diubah
}

function asn_report_send_pdf($html, $filename, $download)
{
    $dir = asn_report_cache_dir('report_pdf');
    $file = $dir !== '' ? $dir . '/' . hash('sha256', ASN_REPORT_PDF_VERSION . '|' . $html) . '.pdf' : '';
    $pdf = ($file !== '' && is_file($file)) ? (string)@file_get_contents($file) : '';

    if (substr($pdf, 0, 4) !== '%PDF') {
        require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false); // semua gambar sudah disematkan
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        $pdf = $dompdf->output();

        if ($file !== '') {
            // Buang PDF lama (> 7 hari) agar cache tidak menumpuk.
            foreach ((array)glob($dir . '/*.pdf') as $lama) {
                if (@filemtime($lama) < time() - 7 * 86400) {
                    @unlink($lama);
                }
            }
            @file_put_contents($file, $pdf, LOCK_EX);
        }
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    echo $pdf;
    exit;
}
