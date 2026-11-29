/* Ganti akun Google untuk login (halaman Profil). */
(function () {
    'use strict';

    var akar = document.querySelector('[data-akun-google]');
    if (!akar) return;

    var mulai = akar.querySelector('[data-mulai]');
    var langkah = akar.querySelector('[data-langkah]');
    var wadah = akar.querySelector('[data-tombol-google]');
    var kotak = akar.querySelector('[data-pesan]');
    var dimuat = false;
    var sibuk = false;

    function pesan(jenis, teks) {
        kotak.style.display = teks ? 'flex' : 'none';
        kotak.className = 'md-alert md-alert--sm md-sp-4 md-alert--' + jenis;
        kotak.querySelector('.md-alert__text').textContent = teks || '';
    }

    function terima(respons) {
        if (sibuk) return;
        var kolom = akar.querySelector('#gPassword');
        if (kolom && !kolom.value) {
            pesan('danger', 'Isi password saat ini terlebih dahulu, lalu pilih akun Google lagi.');
            kolom.focus();
            return;
        }
        if (!window.confirm('Ganti akun Google untuk login ke akun ini? Email Google lama tidak bisa lagi dipakai.')) return;

        sibuk = true;
        pesan('info', 'Memeriksa akun Google...');
        var data = new FormData();
        data.append('credential', respons.credential);
        data.append('password', kolom ? kolom.value : '');
        fetch('ganti_google.php', {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'asn-akun' }
        })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j || !j.ok) throw new Error((j && j.error) || 'Gagal mengganti akun Google.');
                akar.querySelector('[data-email]').textContent = j.email;
                langkah.hidden = true;
                mulai.hidden = false;
                if (kolom) kolom.value = '';
                pesan('success', 'Berhasil. Login dengan Google sekarang memakai ' + j.email + '.');
            })
            .catch(function (err) { pesan('danger', err.message || 'Gagal mengganti akun Google.'); })
            .then(function () { sibuk = false; });
    }

    function tampilkanTombol() {
        google.accounts.id.initialize({
            client_id: akar.getAttribute('data-client-id'),
            callback: terima,
            auto_select: false
        });
        google.accounts.id.renderButton(wadah, { theme: 'outline', size: 'large', text: 'continue_with', locale: 'id' });
    }

    mulai.addEventListener('click', function () {
        pesan('info', '');
        mulai.hidden = true;
        langkah.hidden = false;
        if (dimuat) return;
        dimuat = true;
        var s = document.createElement('script');
        s.src = 'https://accounts.google.com/gsi/client';
        s.async = true;
        s.onload = tampilkanTombol;
        s.onerror = function () {
            dimuat = false;
            mulai.hidden = false;
            langkah.hidden = true;
            pesan('danger', 'Layanan Google tidak dapat dimuat. Periksa koneksi internet.');
        };
        document.head.appendChild(s);
    });
})();
