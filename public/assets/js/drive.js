/*
 * Kirim laporan (PDF yang sama dengan pratinjau) ke Google Drive milik pengguna.
 * - Izin hanya "drive.file": aplikasi cuma bisa melihat file/folder buatannya sendiri.
 * - Token disimpan di memori halaman saja; server tidak pernah menerimanya.
 * - Folder: satu folder utama pilihan pengguna (Profil, tab Google Drive); subfolder tahun,
 *   bulan, "Laporan Bulanan"/"Laporan Harian", lalu RHK atau tanggal mengikuti
 *   susunan dari panel pratinjau (data-folder). Tanpa folder utama, tidak ada yang dikirim.
 * - Untuk per RHK dan harian per tanggal, link yang disimpan adalah link foldernya,
 *   jadi perbaikan cukup dikirim ulang tanpa link baru.
 * - Nama file yang sama di folder yang sama diperbarui, bukan digandakan.
 */
(function () {
    'use strict';

    var SCOPE = 'https://www.googleapis.com/auth/drive.file';
    var API = 'https://www.googleapis.com/drive/v3/files';
    var UPLOAD = 'https://www.googleapis.com/upload/drive/v3/files';
    var FOLDER_MIME = 'application/vnd.google-apps.folder';

    var tombol = document.querySelector('[data-drive-send]');
    if (!tombol) return;

    var kotak = document.querySelector('[data-drive-status]');
    var label = tombol.querySelector('span');
    var token = null;
    var tokenHabis = 0;
    var klien = null;
    var sibuk = false;
    var tombolSalin = document.querySelector('[data-drive-copy]');
    var tautanTerkirim = tombol.getAttribute('data-sent-link') || '';

    /* Bilah pesan hanya untuk kesalahan; proses & hasil terlihat pada tombol di bilah alat. */
    function status(jenis, pesan) {
        if (!kotak) return;
        var tampil = jenis === 'error' && !!pesan;
        kotak.hidden = !tampil;
        kotak.className = 'pdf-preview-drive pdf-preview-drive--error';
        kotak.textContent = '';
        if (!tampil) return;
        var teks = document.createElement('span');
        teks.textContent = pesan;
        kotak.appendChild(teks);
        var tutup = document.createElement('button');
        tutup.type = 'button';
        tutup.setAttribute('aria-label', 'Tutup pesan');
        tutup.textContent = '×';
        tutup.addEventListener('click', function () { kotak.hidden = true; });
        kotak.appendChild(tutup);
    }

    /* Salin teks; cadangan untuk alamat http non-localhost yang tidak punya Clipboard API. */
    function salin(teks) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(teks).catch(function () { return salinManual(teks); });
        }
        return salinManual(teks);
    }
    function salinManual(teks) {
        return new Promise(function (resolve, reject) {
            var area = document.createElement('textarea');
            area.value = teks;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
            area.remove();
            if (ok) resolve(); else reject(new Error('gagal menyalin'));
        });
    }
    function tampilkanSalin(keterangan) {
        if (!tombolSalin) return;
        tombolSalin.hidden = !tautanTerkirim;
        if (keterangan) tombolSalin.title = 'Salin link Google Drive. ' + keterangan;
    }
    if (tombolSalin) {
        var labelSalin = tombolSalin.querySelector('span');
        tombolSalin.addEventListener('click', function () {
            if (!tautanTerkirim) return;
            salin(tautanTerkirim).then(function () {
                labelSalin.textContent = 'Tersalin ✓';
                setTimeout(function () { labelSalin.textContent = 'Salin Link'; }, 2000);
            }).catch(function () {
                window.prompt('Salin link berikut:', tautanTerkirim);
            });
        });
    }

    function setSibuk(nilai) {
        sibuk = nilai;
        tombol.disabled = nilai;
        if (label) label.textContent = nilai ? 'Mengirim...' : (tautanTerkirim ? 'Kirim Ulang' : 'Kirim ke Drive');
    }

    /* Catat tautan di server agar tetap tampil setelah halaman dimuat ulang. */
    function catat(tautan, tujuan) {
        var data = new FormData();
        data.append('kunci', tombol.getAttribute('data-kunci') || '');
        data.append('tautan', tautan);
        data.append('tujuan', tujuan);
        return fetch('simpan_kirim_drive.php', {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'asn-drive' }
        })
            .then(function (r) { return r.json(); })
            .then(function (j) { return !!(j && j.ok); })
            .catch(function () { return false; });
    }

    tampilkanSalin(tombol.getAttribute('data-sent-info') || '');

    function folderUtama() {
        return tombol.getAttribute('data-folder-id') || '';
    }
    function pesanBelumDipilih() {
        return 'Folder utama Google Drive belum dipilih. Pilih dulu di Profil \u2192 Google Drive.';
    }
    tombol.title = folderUtama()
        ? 'Kirim ke folder "' + tombol.getAttribute('data-folder-name') + '"'
        : pesanBelumDipilih();

    /* Pustaka Google dimuat saat halaman dibuka agar jendela izin tidak diblokir saat diklik. */
    var skrip = document.createElement('script');
    skrip.src = 'https://accounts.google.com/gsi/client';
    skrip.async = true;
    skrip.onerror = function () { status('error', 'Layanan Google tidak dapat dimuat. Periksa koneksi internet.'); };
    document.head.appendChild(skrip);

    /* Harus dipanggil langsung dari klik pengguna. */
    function mintaToken() {
        return new Promise(function (resolve, reject) {
            if (token && Date.now() < tokenHabis) { resolve(token); return; }
            if (!window.google || !google.accounts || !google.accounts.oauth2) {
                reject(new Error('Layanan Google belum siap. Tunggu sebentar lalu tekan lagi.'));
                return;
            }
            klien = google.accounts.oauth2.initTokenClient({
                client_id: tombol.getAttribute('data-client-id'),
                scope: SCOPE,
                callback: function (r) {
                    if (!r || r.error || !r.access_token) {
                        reject(new Error('Izin Google Drive tidak diberikan.'));
                        return;
                    }
                    if (!google.accounts.oauth2.hasGrantedAllScopes(r, SCOPE)) {
                        reject(new Error('Centang izin akses Google Drive agar laporan dapat dikirim.'));
                        return;
                    }
                    token = r.access_token;
                    tokenHabis = Date.now() + (Number(r.expires_in || 3600) - 60) * 1000;
                    resolve(token);
                },
                error_callback: function (e) {
                    var tipe = e && e.type;
                    reject(new Error(tipe === 'popup_failed_to_open'
                        ? 'Jendela Google diblokir browser. Izinkan pop-up lalu coba lagi.'
                        : 'Jendela Google ditutup sebelum izin diberikan.'));
                }
            });
            klien.requestAccessToken();
        });
    }

    function panggil(url, opsi) {
        opsi = opsi || {};
        var headers = opsi.headers || {};
        headers.Authorization = 'Bearer ' + token;
        opsi.headers = headers;
        return fetch(url, opsi).then(function (r) {
            if (r.ok) return r;
            if (r.status === 401) token = null;
            return r.json().catch(function () { return {}; }).then(function (j) {
                var pesan = (j.error && j.error.message) || ('HTTP ' + r.status);
                if (r.status === 403 && /has not been used|disabled|accessNotConfigured/i.test(pesan)) {
                    pesan = 'Google Drive API belum diaktifkan di Google Cloud Console.';
                }
                var galat = new Error('Google Drive menolak: ' + pesan);
                galat.kode = r.status;
                throw galat;
            });
        });
    }

    function kutip(teks) {
        return String(teks).replace(/\\/g, '\\\\').replace(/'/g, "\\'");
    }

    function cari(nama, induk, folder) {
        var q = "name = '" + kutip(nama) + "' and '" + induk + "' in parents and trashed = false and mimeType "
            + (folder ? '=' : '!=') + " '" + FOLDER_MIME + "'";
        return panggil(API + '?pageSize=1&fields=files(id)&supportsAllDrives=true&includeItemsFromAllDrives=true&q=' + encodeURIComponent(q))
            .then(function (r) { return r.json(); })
            .then(function (j) { return j.files && j.files[0] ? j.files[0].id : null; });
    }

    function pastikanFolder(daftar, awal) {
        return daftar.reduce(function (janji, nama) {
            return janji.then(function (induk) {
                return cari(nama, induk, true).then(function (id) {
                    if (id) return id;
                    return panggil(API + '?fields=id&supportsAllDrives=true', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ name: nama, mimeType: FOLDER_MIME, parents: [induk] })
                    }).then(function (r) { return r.json(); }).then(function (j) { return j.id; });
                });
            });
        }, Promise.resolve(awal));
    }

    /* Unggahan "resumable": aman untuk PDF besar (lebih dari 5 MB). */
    function unggah(blob, nama, folderId, idLama) {
        var url = UPLOAD + (idLama ? '/' + idLama : '') + '?uploadType=resumable&supportsAllDrives=true&fields=id,webViewLink';
        var meta = idLama ? { name: nama } : { name: nama, parents: [folderId] };
        return panggil(url, {
            method: idLama ? 'PATCH' : 'POST',
            headers: {
                'Content-Type': 'application/json; charset=UTF-8',
                'X-Upload-Content-Type': 'application/pdf'
            },
            body: JSON.stringify(meta)
        }).then(function (r) {
            var sesi = r.headers.get('Location');
            if (!sesi) throw new Error('Google Drive tidak memberikan alamat unggah.');
            return panggil(sesi, { method: 'PUT', headers: { 'Content-Type': 'application/pdf' }, body: blob });
        }).then(function (r) { return r.json(); });
    }

    function ambilPdf() {
        return fetch(tombol.getAttribute('data-pdf-url'), { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) {
                if (!r.ok || (r.headers.get('Content-Type') || '').indexOf('application/pdf') !== 0) {
                    throw new Error('Laporan gagal dibuat. Muat ulang halaman (mungkin sesi Anda sudah berakhir).');
                }
                var m = /filename="?([^";]+)"?/i.exec(r.headers.get('Content-Disposition') || '');
                var nama = m ? m[1] : 'Laporan.pdf';
                return r.blob().then(function (b) { return { blob: b, nama: nama }; });
            });
    }

    tombol.addEventListener('click', function () {
        if (sibuk) return;
        var pilihanId = folderUtama();
        if (!pilihanId) {
            /* Tidak ada folder otomatis: beri tahu pengguna dan berhenti. */
            status('error', pesanBelumDipilih());
            window.alert(pesanBelumDipilih());
            return;
        }
        setSibuk(true);
        status('info', 'Menghubungkan ke Google Drive...');
        var folder = [];
        try { folder = JSON.parse(tombol.getAttribute('data-folder') || '[]'); } catch (e) { folder = []; }
        var tujuan = 'folder "' + tombol.getAttribute('data-folder-name') + '" / ' + folder.join(' / ');

        var pdf;
        mintaToken()
            .then(function () { status('info', 'Menyiapkan laporan...'); return ambilPdf(); })
            .then(function (hasil) { pdf = hasil; status('info', 'Mengunggah ke Google Drive...'); return pastikanFolder(folder, pilihanId); })
            .then(function (folderId) {
                return cari(pdf.nama, folderId, false).then(function (idLama) {
                    return unggah(pdf.blob, pdf.nama, folderId, idLama).then(function (file) {
                        var pesan = (idLama ? 'Diperbarui di ' : 'Terkirim ke ') + tujuan + '.';
                        /* Laporan harian: link folder harinya, tetap sama walau file dikirim ulang. */
                        var tautan = tombol.getAttribute('data-link-folder') === '1'
                            ? 'https://drive.google.com/drive/folders/' + folderId
                            : file.webViewLink;
                        tautanTerkirim = tautan;
                        status('ok', '');
                        tampilkanSalin(pesan);
                        return catat(tautan, tujuan).then(function (tersimpan) {
                            if (!tersimpan) status('error', pesan + ' Salin link sekarang, karena gagal disimpan di aplikasi.');
                        });
                    });
                });
            })
            .catch(function (err) {
                if (pilihanId && err && (err.kode === 404 || err.kode === 403)) {
                    status('error', 'Folder "' + tombol.getAttribute('data-folder-name') + '" tidak dapat diakses akun Google ini. Pakai akun yang sama saat memilih folder, atau pilih ulang di Profil \u2192 Google Drive.');
                    return;
                }
                status('error', err && err.message ? err.message : 'Laporan gagal dikirim.');
            })
            .then(function () { setSibuk(false); });
    });
})();
