<?php
/**
 * Template tunggal untuk SELURUH laporan (harian & bulanan).
 *
 * Variabel dari pemanggil:
 *   $tpl = [
 *     'fileName' => string, 'title' => string, 'subtitle' => string (opsional),
 *     'bulanan'  => bool,  // true: NO | TANGGAL | KEGIATAN + halaman lampiran foto
 *     'intro'    => string[],          // butir Dasar Hukum (opsional)
 *     'rows'     => [                  // isi tabel, berurutan
 *         // harian
 *         ['type' => 'item', 'no' => int, 'heading' => string, 'text' => string, 'qty' => int,
 *          'images' => [['img' => array, 'name' => string]]],
 *         // bulanan
 *         ['type' => 'group',    'text' => string],   // judul RHK
 *         ['type' => 'subgroup', 'text' => string],   // judul rencana aksi
 *         ['type' => 'item', 'no' => int, 'date' => string, 'text' => string],
 *         ['type' => 'note',     'text' => string],   // baris keterangan kosong
 *         ['type' => 'output',   'text' => string],   // output RHK
 *     ],
 *     'lampiran' => [['date' => string, 'img' => array, 'name' => string]],  // bulanan
 *     'periode'  => string,                                                 // bulanan
 *     'backUrl'  => string,
 *   ];
 *   $user, $logoKiriSrc, $logoKananSrc, $ttdSrc, $ttdTanggal, $renderPdf, $embeddedViewer
 */
$bulanan = !empty($tpl['bulanan']);
$widths = $bulanan ? [7, 18, 75] : [8, 50, 42];
$headings = $bulanan ? ['NO', 'TANGGAL', 'KEGIATAN'] : ['NO', 'KEGIATAN', 'DOKUMENTASI'];

/* Kotak maksimum foto: kolom DOKUMENTASI harian (42%) dan lampiran bulanan (75%). */
$docImgMaxWmm = $bulanan ? 124 : 71;
$docImgMaxHmm = $bulanan ? 52 : 54;
/* Dompdf tidak dapat memecah satu baris ke dua halaman: batasi foto per baris (harian). */
$maxFotoPerBaris = 3;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tpl['fileName']) ?></title>
    <style>
        @page { size: A4 portrait; margin: 15mm 15mm 18mm 15mm; }
        @media print {
            .no-print { display: none !important; }
            html, body { width: 100%; margin: 0; padding: 0; }
            thead { display: table-header-group; }
        }
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; box-sizing: border-box; }
        html, body { width: 100%; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10pt; color: #000; line-height: 1.35; margin: 0; padding: 0; background: #fff; }

        /* Kop laporan */
        .header-container { text-align: center; margin: 0 0 12px 0; width: 100%; page-break-inside: avoid; }
        /* Blok dua warna: abu muda (logo + judul), abu tua (instansi). */
        .header-top { background-color: #d7d7d7; padding: 10px 0 12px 0; }
        .header-instansi { background-color: #c8c8c8; padding: 8px 0 9px 0; }
        .header-logos { text-align: center; margin: 0 0 6px 0; padding: 0 12px; }
        .logo-instansi { height: 52px; width: auto; max-width: 70px; display: inline-block; margin: 0 8px; vertical-align: middle; }
        .instansi-line { font-size: 11pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px; line-height: 1.3; padding: 0 12px; }
        .unitkerja-line { font-size: 9.5pt; margin: 3px 0 0 0; text-transform: uppercase; line-height: 1.3; padding: 0 12px; }
        .title-laporan { font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.2px; line-height: 1.3; margin: 0; padding: 0 8px; }
        .periode-laporan { font-size: 9.5pt; margin-top: 3px; line-height: 1.3; padding: 0 12px; }

        /* Biodata */
        .table-biodata { margin: 12px 0; width: 100%; border-collapse: collapse; border-spacing: 0; font-size: 10.5pt; border: 1px solid #000; }
        .table-biodata td { padding: 2px 6px; vertical-align: top; line-height: 1.3; border: none; }
        .table-biodata td.label { width: 120px; padding-right: 2px; padding-left: 8px; white-space: nowrap; }
        .table-biodata td.separator { width: 12px; text-align: center; padding-left: 0; padding-right: 6px; }
        .table-biodata tr:first-child td { padding-top: 5px; }
        .table-biodata tr:last-child td { padding-bottom: 5px; }

        /* Dasar hukum (laporan bulanan) */
        .dasar { margin: 0 0 12px 0; font-size: 9.5pt; }
        .dasar__title { font-weight: bold; margin-bottom: 4px; }
        .dasar table { width: 100%; border-collapse: collapse; }
        .dasar td { vertical-align: top; padding: 1px 0; line-height: 1.35; }
        .dasar td.num { width: 22px; }
        .dasar td.txt { text-align: justify; }

        /* Tabel kegiatan */
        .table-data { width: 100%; table-layout: fixed; border-collapse: collapse; border-spacing: 0; margin: 5px 0 0 0; font-size: 9.5pt; }
        .table-data thead { display: table-header-group; }
        .table-data th, .table-data td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; word-wrap: break-word; overflow-wrap: break-word; }
        .table-data th { font-weight: bold; text-align: center; vertical-align: middle; text-transform: uppercase; background-color: #f3f4f6; white-space: nowrap; padding-left: 4px; padding-right: 4px; }
        .table-data td.col-center { text-align: center; padding-left: 3px; padding-right: 3px; }
        .table-data td.col-doc { padding: 4px; text-align: center; }
        .table-data tr.row-note td { text-align: center; padding: 14px; color: #555; }
        .td-semibold { font-weight: bold; }
        .table-data tr.row-group td { font-weight: bold; font-size: 10.5pt; background-color: #f3f4f6; padding-top: 8px; padding-bottom: 8px; }
        .table-data tr.row-subgroup td { font-weight: bold; background-color: #f8fafc; }
        .table-data tr.row-item-bulanan td.col-center { font-weight: bold; vertical-align: middle; }
        .table-data tr.row-output td { padding-top: 8px; padding-bottom: 8px; }
        .page-break { page-break-before: always; }
        .judul-lampiran { text-align: center; font-weight: bold; font-size: 12pt; margin: 0 0 3px 0; }
        .periode-lampiran { text-align: center; font-size: 9.5pt; margin: 0 0 8px 0; }
        .doc-item { margin: 0 0 4px 0; text-align: center; page-break-inside: avoid; }
        .doc-item--last { margin-bottom: 0; }
        /* Ukuran foto dikunci per gambar lewat atribut style (rasio asli). */
        .doc-img { display: block; margin: 0 auto; }

        /* Tanda tangan */
        .ttd-container { width: 100%; margin-top: 32px; page-break-inside: avoid; }
        .ttd-box { float: right; width: 240px; font-size: 10pt; line-height: 1.35; padding: 0; text-align: left; }
        .ttd-ruang { height: 80px; padding: 8px 0; }
        /* Sejajar rata kiri dengan teks, jarak atas dan bawah sama. */
        .ttd-img { display: block; height: 80px; width: auto; max-width: 180px; margin: 0; padding: 0; }
        .clear { clear: both; }

        .no-print { margin: 12px 0 20px 0; padding: 10px; background: #F5F7FA; border: 1px solid #cbd5e1; text-align: center; width: 100%; }
        .btn-print, .btn-back { background-color: #0284c7; color: #fff; border: none; padding: 7px 16px; font-size: 9.5pt; cursor: pointer; }
        .btn-back { background-color: #64748b; margin-right: 8px; }
    </style>
    <script>
        function windowFocusAndPrint() {
            window.focus();
            setTimeout(function () { window.print(); }, 350);
        }
    </script>
</head>
<body<?= (!$renderPdf && !$embeddedViewer) ? ' onload="windowFocusAndPrint()"' : '' ?>>
<div class="page">
    <?php if (!$renderPdf && !$embeddedViewer): ?>
    <div class="no-print">
        <button class="btn-back" onclick="window.location.href='<?= htmlspecialchars($tpl['backUrl'], ENT_QUOTES, 'UTF-8') ?>'">&larr; Kembali</button>
        <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
    <?php endif; ?>

    <div class="header-container">
        <div class="header-top">
            <div class="header-logos">
                <?php if ($logoKiriSrc): ?><img src="<?= $logoKiriSrc ?>" alt="Logo Sekolah Rakyat" class="logo-instansi"><?php endif; ?>
                <?php if ($logoKananSrc): ?><img src="<?= $logoKananSrc ?>" alt="Logo Kementerian Sosial" class="logo-instansi"><?php endif; ?>
            </div>
            <div class="title-laporan"><?= htmlspecialchars($tpl['title']) ?></div>
            <?php if (!empty($tpl['subtitle'])): ?>
                <div class="periode-laporan"><?= htmlspecialchars($tpl['subtitle']) ?></div>
            <?php endif; ?>
        </div>
        <div class="header-instansi">
            <div class="instansi-line"><?= htmlspecialchars($user['instansi'] ?? '-') ?></div>
            <div class="unitkerja-line"><?= htmlspecialchars($user['unit_kerja'] ?? '-') ?></div>
        </div>
    </div>

    <table class="table-biodata" cellpadding="0" cellspacing="0">
        <?php foreach (['Nama' => 'nama', 'NIP' => 'nip', 'Jabatan' => 'jabatan', 'Unit Kerja' => 'unit_kerja'] as $label => $field): ?>
        <tr>
            <td class="label"><?= $label ?></td>
            <td class="separator">:</td>
            <td><?= htmlspecialchars($user[$field] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <?php if (!empty($tpl['intro'])): ?>
    <div class="dasar">
        <div class="dasar__title">Dasar Hukum</div>
        <table cellpadding="0" cellspacing="0">
            <?php foreach (array_values($tpl['intro']) as $i => $butir): ?>
            <tr><td class="num"><?= $i + 1 ?>.</td><td class="txt"><?= htmlspecialchars($butir) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>

    <table class="table-data">
        <thead>
            <tr>
                <?php foreach ($headings as $i => $heading): ?>
                <th width="<?= $widths[$i] ?>%" style="width:<?= $widths[$i] ?>%"><?= $heading ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($tpl['rows'])): ?>
            <tr class="row-note"><td colspan="<?= $colCount ?>">Tidak ada data laporan pada periode yang dipilih.</td></tr>
            <?php endif; ?>

            <?php foreach ($tpl['rows'] as $row): ?>
                <?php if (in_array($row['type'], ['group', 'subgroup', 'note'], true)): ?>
                <tr class="row-<?= $row['type'] ?>">
                    <td colspan="3"><?= nl2br(htmlspecialchars($row['text'])) ?></td>
                </tr>
                <?php elseif ($row['type'] === 'output'): ?>
                <tr class="row-output">
                    <td colspan="3"><strong>Output:</strong> <?= $row['text'] !== '' ? nl2br(htmlspecialchars($row['text'])) : '-' ?></td>
                </tr>
                <?php elseif ($bulanan): ?>
                <tr class="row-item-bulanan">
                    <td class="col-center" width="<?= $widths[0] ?>%"><?= (int)$row['no'] ?></td>
                    <td class="col-center" width="<?= $widths[1] ?>%"><?= htmlspecialchars($row['date']) ?></td>
                    <td width="<?= $widths[2] ?>%"><?= nl2br(htmlspecialchars($row['text'])) ?></td>
                </tr>
                <?php else: ?>
                    <?php
                    $potongan = array_chunk($row['images'], $maxFotoPerBaris);
                    if (!$potongan) {
                        $potongan = [[]];
                    }
                    foreach ($potongan as $bagian => $fotoList):
                        $lanjutan = $bagian > 0;
                    ?>
                    <tr>
                        <td class="col-center" width="<?= $widths[0] ?>%"><?= $lanjutan ? '' : (int)$row['no'] ?></td>
                        <td width="<?= $widths[1] ?>%">
                            <?php if (!$lanjutan): ?>
                                <?php if ($row['heading'] !== ''): ?><div class="td-semibold"><?= htmlspecialchars($row['heading']) ?></div><?php endif; ?>
                                <?= nl2br(htmlspecialchars($row['text'])) ?>
                                <?php if ($row['qty'] > 1): ?><br><small>Jumlah: <?= (int)$row['qty'] ?> kegiatan</small><?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="col-doc" width="<?= $widths[2] ?>%">
                            <?php if (!$fotoList): ?>-<?php endif; ?>
                            <?php foreach ($fotoList as $i => $foto): ?>
                                <div class="doc-item<?= $i === count($fotoList) - 1 ? ' doc-item--last' : '' ?>">
                                    <?= asn_report_img_tag($foto['img'], $docImgMaxWmm, $docImgMaxHmm, 'doc-img', $foto['name']) ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="ttd-container">
        <div class="ttd-box">
            <div>Singkawang, <?= htmlspecialchars($ttdTanggal) ?></div>
            <div class="ttd-ruang">
                <?php if ($ttdSrc): ?><img src="<?= $ttdSrc ?>" alt="Tanda Tangan" class="ttd-img"><?php endif; ?>
            </div>
            <div><strong><?= htmlspecialchars($user['nama']) ?></strong></div>
            <div>NIP. <?= htmlspecialchars($user['nip']) ?></div>
        </div>
        <div class="clear"></div>
    </div>

    <?php if ($bulanan && !empty($tpl['lampiran'])): ?>
    <div class="page-break"></div>
    <div class="judul-lampiran">LAMPIRAN DOKUMENTASI KEGIATAN</div>
    <div class="periode-lampiran"><?= htmlspecialchars($tpl['periode']) ?></div>
    <table class="table-data">
        <thead>
            <tr>
                <th width="22%" style="width:22%">TANGGAL</th>
                <th width="78%" style="width:78%">DOKUMENTASI</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tpl['lampiran'] as $foto): ?>
            <tr>
                <td class="col-center" width="22%"><?= htmlspecialchars($foto['date']) ?></td>
                <td class="col-doc" width="78%">
                    <?= asn_report_img_tag($foto['img'], $docImgMaxWmm, $docImgMaxHmm, 'doc-img', $foto['name']) ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
</body>
</html>
