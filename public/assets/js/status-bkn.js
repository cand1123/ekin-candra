/* Status submit E-Kinerja BKN pada kartu Laporan Harian: filter, ubah manual, dan sinkron dari ekstensi. */
(function () {
    'use strict';

    var KUNCI_FILTER = 'asnFilterBkn';
    var tombolFilter = Array.prototype.slice.call(document.querySelectorAll('[data-bkn-filter]'));
    var filter = 'semua';
    try { filter = localStorage.getItem(KUNCI_FILTER) || 'semua'; } catch (e) {}

    function kartu() {
        return Array.prototype.slice.call(document.querySelectorAll('.mg-kartu[data-bkn-id]'));
    }

    function terapkan() {
        var semua = kartu();
        var jumlah = { semua: semua.length, belum: 0, sudah: 0 };
        semua.forEach(function (k) {
            var status = k.getAttribute('data-bkn');
            jumlah[status]++;
            k.hidden = filter !== 'semua' && status !== filter;
        });
        tombolFilter.forEach(function (t) {
            var nama = t.getAttribute('data-bkn-filter');
            t.setAttribute('aria-pressed', String(nama === filter));
            var angka = t.querySelector('[data-bkn-jumlah]');
            if (angka) angka.textContent = jumlah[nama];
        });
    }

    function pasang(k, sudah, waktu) {
        k.setAttribute('data-bkn', sudah ? 'sudah' : 'belum');
        var label = k.querySelector('[data-bkn-label]');
        if (label) {
            label.textContent = sudah ? 'Sudah disubmit BKN' : 'Belum disubmit BKN';
            if (sudah && waktu) label.title = 'Dicatat ' + waktu;
            else label.removeAttribute('title');
        }
        var tanpaDrive = k.querySelector('[data-bkn-tanpa-drive]');
        if (tanpaDrive) tanpaDrive.hidden = sudah;
        var tombol = k.querySelector('[data-bkn-ubah]');
        if (tombol) tombol.textContent = sudah ? 'Batalkan status' : 'Tandai sudah disubmit';
    }

    tombolFilter.forEach(function (t) {
        t.addEventListener('click', function () {
            filter = t.getAttribute('data-bkn-filter');
            try { localStorage.setItem(KUNCI_FILTER, filter); } catch (e) {}
            terapkan();
        });
    });

    document.addEventListener('click', function (event) {
        var tombol = event.target.closest('[data-bkn-ubah]');
        if (!tombol) return;
        var k = tombol.closest('[data-bkn-id]');
        var id = Number(k.getAttribute('data-bkn-id'));
        var sudah = k.getAttribute('data-bkn') !== 'sudah';
        var tanya = sudah
            ? 'Tandai laporan ini sudah disubmit ke BKN?'
            : 'Tandai laporan ini belum disubmit? Laporan dapat terisi lagi ke BKN.';
        if (!window.confirm(tanya)) return;

        var data = new FormData();
        data.append('laporan_id', id);
        data.append('sudah', sudah ? '1' : '0');
        tombol.disabled = true;
        fetch('status_bkn.php', {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'asn-bkn' }
        })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j || !j.ok) throw new Error((j && j.error) || 'Gagal menyimpan status.');
                pasang(k, sudah, j.disubmit_pada);
                terapkan();
                /* Antrean ekstensi disamakan oleh content-ekin.js. */
                document.dispatchEvent(new CustomEvent('ekin:bkn-diubah', {
                    detail: JSON.stringify({ id: id, sudah: sudah, disubmitPada: j.disubmit_pada })
                }));
            })
            .catch(function (err) { window.alert(err.message || 'Gagal menyimpan status.'); })
            .then(function () { tombol.disabled = false; });
    });

    /* Dikirim ekstensi setelah konfirmasi dari popup tersimpan di server. */
    document.addEventListener('ekin:bkn-sinkron', function (event) {
        var d;
        try { d = JSON.parse(event.detail); } catch (e) { return; }
        var k = document.querySelector('.mg-kartu[data-bkn-id="' + Number(d.id) + '"]');
        if (!k) return;
        pasang(k, !!d.sudah, d.disubmitPada);
        terapkan();
    });

    terapkan();
})();
