/* Pengaturan folder Google Drive: pilih folder lewat Google Picker lalu simpan ID & namanya. */
(function () {
    'use strict';

    var SCOPE = 'https://www.googleapis.com/auth/drive.file';
    var akar = document.querySelector('[data-drive-settings]');
    if (!akar) return;

    var kotakError = akar.querySelector('[data-drive-error]');
    var token = null;
    var tokenHabis = 0;
    var pickerSiap = false;

    function tampilError(pesan) {
        kotakError.style.display = pesan ? 'flex' : 'none';
        kotakError.querySelector('.md-alert__text').textContent = pesan || '';
        if (pesan) kotakError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function muat(src, siap) {
        var s = document.createElement('script');
        s.src = src;
        s.async = true;
        s.onload = siap || null;
        s.onerror = function () { tampilError('Layanan Google tidak dapat dimuat. Periksa koneksi internet.'); };
        document.head.appendChild(s);
    }

    if (akar.getAttribute('data-api-key')) {
        muat('https://accounts.google.com/gsi/client');
        muat('https://apis.google.com/js/api.js', function () {
            window.gapi.load('picker', function () { pickerSiap = true; });
        });
    }

    function mintaToken() {
        return new Promise(function (resolve, reject) {
            if (token && Date.now() < tokenHabis) { resolve(token); return; }
            if (!window.google || !google.accounts || !google.accounts.oauth2 || !pickerSiap) {
                reject(new Error('Layanan Google belum siap. Tunggu sebentar lalu tekan lagi.'));
                return;
            }
            google.accounts.oauth2.initTokenClient({
                client_id: akar.getAttribute('data-client-id'),
                scope: SCOPE,
                callback: function (r) {
                    if (!r || !r.access_token || !google.accounts.oauth2.hasGrantedAllScopes(r, SCOPE)) {
                        reject(new Error('Izin Google Drive tidak diberikan.'));
                        return;
                    }
                    token = r.access_token;
                    tokenHabis = Date.now() + (Number(r.expires_in || 3600) - 60) * 1000;
                    resolve(token);
                },
                error_callback: function () { reject(new Error('Jendela Google ditutup atau diblokir browser.')); }
            }).requestAccessToken();
        });
    }

    /* Mengembalikan {id, name} atau null bila dibatalkan. */
    function pilihFolder(judul) {
        return new Promise(function (resolve) {
            function tampilan(sharedDrive) {
                var v = new google.picker.DocsView(google.picker.ViewId.FOLDERS)
                    .setIncludeFolders(true)
                    .setSelectFolderEnabled(true)
                    .setMimeTypes('application/vnd.google-apps.folder')
                    .setMode(google.picker.DocsViewMode.LIST); // daftar rapi, bukan kotak pratinjau
                if (sharedDrive) v.setEnableDrives(true);
                else v.setParent('root');
                return v;
            }
            var picker = new google.picker.PickerBuilder()
                .setTitle(judul)
                .setSize(Math.min(window.innerWidth - 32, 900), Math.min(window.innerHeight - 32, 600))
                .setLocale('id')
                .setAppId(akar.getAttribute('data-app-id'))
                .setDeveloperKey(akar.getAttribute('data-api-key'))
                .setOAuthToken(token)
                .setOrigin(window.location.protocol + '//' + window.location.host)
                .enableFeature(google.picker.Feature.SUPPORT_DRIVES)
                .addView(tampilan(false))
                .addView(tampilan(true))
                .setCallback(function (data) {
                    if (data.action === google.picker.Action.PICKED) {
                        var d = data.docs[0];
                        tutup();
                        resolve({ id: d.id, name: d.name });
                    } else if (data.action === google.picker.Action.CANCEL) {
                        tutup();
                        resolve(null);
                    }
                })
                .build();
            function tutup() {
                picker.setVisible(false);
                document.body.classList.remove('drive-picker-open');
            }
            document.body.classList.add('drive-picker-open');
            picker.setVisible(true);
        });
    }

    function simpan(bulan, folder) {
        var data = new FormData();
        data.append('jenis', akar.getAttribute('data-jenis'));
        data.append('tahun', akar.getAttribute('data-tahun'));
        data.append('bulan', bulan);
        data.append('folder_id', folder ? folder.id : '');
        data.append('folder_name', folder ? folder.name : '');
        return fetch('simpan_folder_drive.php', {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'asn-drive' }
        })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j || !j.ok) throw new Error((j && j.error) || 'Gagal menyimpan.');
            });
    }

    function perbarui(baris, folder) {
        var nama = baris.querySelector('[data-nama]');
        nama.textContent = folder ? folder.name : 'Belum dipilih';
        nama.classList.toggle('is-set', !!folder);
        baris.querySelector('[data-pilih] span').textContent = folder ? 'Ganti' : 'Pilih';
        baris.querySelector('[data-hapus]').hidden = !folder;
    }

    akar.addEventListener('click', function (e) {
        var tombol = e.target.closest('[data-pilih], [data-hapus]');
        if (!tombol) return;
        var baris = tombol.closest('[data-bulan]');
        var bulan = baris.getAttribute('data-bulan');
        var namaBulan = baris.querySelector('.drive-folder__bulan').textContent.trim();
        var hapus = tombol.hasAttribute('data-hapus');
        tampilError('');

        var proses = hapus
            ? Promise.resolve(null)
            : mintaToken().then(function () { return pilihFolder('Folder untuk ' + namaBulan); });

        proses.then(function (folder) {
            if (!hapus && !folder) return null; // dibatalkan
            tombol.disabled = true;
            return simpan(bulan, folder).then(function () { perbarui(baris, folder); });
        })
            .catch(function (err) { tampilError(err && err.message ? err.message : 'Gagal menyimpan folder.'); })
            .then(function () { tombol.disabled = false; });
    });
})();
