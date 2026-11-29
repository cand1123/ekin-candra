<?php /* Isi dokumen Laporan Perjalanan Dinas — dipakai pratinjau (perjadin.php) dan unduhan PDF. */ ?>
        <div class="paper">
            <div class="letterhead">
                <img class="letterhead__image" src="<?= $kop_src ?>" alt="Kop surat Sekolah Rakyat Terintegrasi 3 Provinsi Kalimantan Barat">
            </div>

            <div class="report-header">
                <div class="report-header__top">
                    <div class="report-header__title"><?= pj_h($header_judul) ?></div>
                    <div class="report-header__date"><?= pj_h($header_tanggal) ?></div>
                </div>
                <div class="report-header__instansi"><?= pj_h($header_instansi) ?></div>
            </div>

            <p class="doc-p doc-no-indent doc-intro">Kepada Yth.<br>Kepala Pusat Pendidikan, Pelatihan dan Pengembangan Profesi<br>Berikut disampaikan laporan kegiatan:</p>

            <div class="doc-section">
                <div class="sec-title"><span class="sec-title__number">1.</span><span class="sec-title__text">Dasar Pelaksanaan Kegiatan</span></div>
                <p class="doc-p sec-body sec-lead">Yang menjadi dasar dari kegiatan ini adalah:</p>
                <ol class="sec-list">
                    <?php foreach ($dasar_list as $item): ?><li><?= pj_h($item) ?></li><?php endforeach; ?>
                </ol>
            </div>

            <div class="doc-section">
                <div class="sec-title"><span class="sec-title__number">2.</span><span class="sec-title__text">Waktu dan Tempat Pelaksanaan</span></div>
                <?php foreach (preg_split('/\R+/', trim($waktu_tempat)) as $paragraf): ?>
                <p class="doc-p sec-body"><?= pj_h(trim($paragraf)) ?></p>
                <?php endforeach; ?>
            </div>

            <div class="doc-section">
                <div class="sec-title"><span class="sec-title__number">3.</span><span class="sec-title__text">Tujuan Pelaksanaan</span></div>
                <ol class="sec-list">
                    <?php foreach ($tujuan_list as $tujuan): ?><li><?= pj_h($tujuan) ?></li><?php endforeach; ?>
                </ol>
            </div>

            <div class="doc-section">
                <div class="sec-title"><span class="sec-title__number">4.</span><span class="sec-title__text">Petugas Pelaksana</span></div>
                <div class="sec-table-wrap">
                    <table class="tbl-petugas">
                        <thead>
                            <tr><th style="width: 36%;">NAMA</th><th style="width: 27%;">NIP</th><th style="width: 37%;">JABATAN</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($petugas_list as $p): ?>
                            <tr>
                                <td class="tbl-petugas__nama"><b><?= pj_h($p['nama']) ?></b></td>
                                <td style="text-align: center;"><?= pj_h($p['nip']) ?></td>
                                <td class="tbl-petugas__jabatan"><?= pj_h($p['jabatan']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="doc-section">
                <div class="sec-title"><span class="sec-title__number">5.</span><span class="sec-title__text">Hasil Pelaksanaan Kegiatan</span></div>
                <div class="sec-body rich"><?= pj_tandai_subjudul($hasil_html) /* sudah disanitasi */ ?></div>
            </div>

            <div class="doc-section">
                <div class="sec-title"><span class="sec-title__number">6.</span><span class="sec-title__text">Kesimpulan</span></div>
                <div class="sec-body rich"><?= pj_tandai_subjudul($kesimpulan_html) /* sudah disanitasi */ ?></div>
            </div>

            <table class="signature-table">
                <?php foreach (array_values($petugas_list ?: [null]) as $urut => $p): ?>
                <tr>
                    <td class="signature-table__left">
                        <?php if ($urut === 0): ?>
                        <div class="signature-head">Mengetahui<br><?= pj_h($kepala_jabatan) ?></div>
                        <div class="sign-block">
                            <div class="signature-space"></div>
                            <div class="sign-name"><?= pj_h($kepala_nama) ?></div>
                            <div class="sign-nip">NIP. <?= pj_h($kepala_nip) ?></div>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td class="signature-table__right">
                        <?php if ($urut === 0): ?>
                        <div class="signature-head">Yang Melaksanakan Perjalanan Dinas<br>&nbsp;</div>
                        <?php endif; ?>
                        <?php if ($p): ?>
                        <div class="sign-block">
                            <div class="signature-space"></div>
                            <div class="sign-name"><?= pj_h($p['nama']) ?></div>
                            <div class="sign-nip">NIP. <?= pj_h($p['nip']) ?></div>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="paper paper--lampiran">
            <p class="lampiran-title">Lampiran Dokumentasi</p>
            <table class="tbl-lampiran">
                <thead>
                    <tr><th class="tbl-lampiran__tanggal">TANGGAL</th><th>FOTO DOKUMENTASI</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dokumentasi_list as $dok): ?>
                    <?php if (empty($untukPdf)): ?>
                    <tr>
                        <td class="tbl-lampiran__tanggal"><?= pj_h($dok['label']) ?></td>
                        <td data-lampiran="<?= pj_h($dok['iso']) ?>"><div class="lampiran-gallery__empty">Belum ada foto dokumentasi.</div></td>
                    </tr>
                    <?php else: ?>
                    <?php foreach (array_chunk($foto_pdf[$dok['iso']] ?? [], 2) ?: [[]] as $baris => $pasangan): ?>
                    <tr>
                        <td class="tbl-lampiran__tanggal"><?= $baris === 0 ? pj_h($dok['label']) : '' ?></td>
                        <td>
                            <?php if (!$pasangan): ?><div class="lampiran-gallery__empty">Belum ada foto dokumentasi.</div><?php endif; ?>
                            <?php foreach ($pasangan as $foto): ?>
                                <?= asn_report_img_tag($foto, 55, 45, 'lampiran-pdf__image', 'Foto dokumentasi') ?>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
