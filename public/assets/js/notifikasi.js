/* Kartu "Notifikasi" di Profil: daftar/berhenti push notification untuk perangkat ini.
   Pasangan server: push_langganan.php, kirim_pengingat.php, sw.js. */
(function () {
    var kartu = document.getElementById('kartuNotif');
    if (!kartu) return;

    var kunci = kartu.getAttribute('data-vapid') || '';
    var status = document.getElementById('notifStatus');
    var tombol = document.getElementById('notifToggle');
    var tombolUji = document.getElementById('notifUji');

    function tulis(teks, jenis) {
        status.textContent = teks;
        status.className = 'md-hint notif-status' + (jenis ? ' notif-status--' + jenis : '');
    }

    function b64ke8(b64) {
        var pad = '='.repeat((4 - b64.length % 4) % 4);
        var raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        var out = new Uint8Array(raw.length);
        for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
        return out;
    }

    function keB64(buf) {
        var s = String.fromCharCode.apply(null, new Uint8Array(buf));
        return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    function kirim(data) {
        var body = new URLSearchParams(data);
        return fetch('push_langganan.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'asn-push' },
            body: body
        }).then(function (r) {
            return r.json().catch(function () { return { ok: false, error: 'Respons server tidak valid.' }; });
        }).then(function (j) {
            if (!j.ok) throw new Error(j.error || 'Gagal.');
            return j;
        });
    }

    var iOS = /iphone|ipad|ipod/i.test(navigator.userAgent);
    var terpasang = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

    if (!kunci) {
        tulis('Notifikasi belum diaktifkan oleh admin server.', 'warn');
        return;
    }
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        tulis(iOS && !terpasang
            ? 'Di iPhone/iPad, pasang Kinerjaku ke Layar Utama dulu (Bagikan → Tambahkan ke Layar Utama), lalu buka dari ikonnya.'
            : 'Browser ini tidak mendukung push notification.', 'warn');
        return;
    }

    var registrasi = navigator.serviceWorker.register('sw.js').then(function () {
        return navigator.serviceWorker.ready;
    });

    function tampilkan(sub) {
        tombol.disabled = false;
        if (Notification.permission === 'denied') {
            tombol.disabled = true;
            tombol.textContent = 'Diblokir';
            tombolUji.hidden = true;
            tulis('Izin notifikasi diblokir. Buka pengaturan situs/aplikasi di ponsel untuk mengizinkannya.', 'warn');
            return;
        }
        if (sub) {
            tombol.textContent = 'Matikan';
            tombol.className = 'md-btn md-btn--secondary';
            tombolUji.hidden = false;
            tulis('Aktif di perangkat ini. Pengingat dikirim Senin–Jumat pukul 15.00 bila belum ada kegiatan hari itu.', 'ok');
        } else {
            tombol.textContent = 'Aktifkan';
            tombol.className = 'md-btn md-btn--primary';
            tombolUji.hidden = true;
            tulis('Belum aktif di perangkat ini.');
        }
    }

    function sinkron() {
        return registrasi.then(function (reg) {
            return reg.pushManager.getSubscription();
        }).then(function (sub) {
            // Daftarkan ulang ke server agar langganan lama tetap tercatat untuk akun ini.
            if (sub && Notification.permission === 'granted') {
                var j = sub.toJSON();
                kirim({ aksi: 'simpan', endpoint: j.endpoint, p256dh: j.keys.p256dh, auth: j.keys.auth }).catch(function () {});
            }
            tampilkan(sub);
            return sub;
        });
    }

    function aktifkan() {
        return Notification.requestPermission().then(function (izin) {
            if (izin !== 'granted') throw new Error('Izin notifikasi tidak diberikan.');
            return registrasi;
        }).then(function (reg) {
            return reg.pushManager.getSubscription().then(function (lama) {
                return lama || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ke8(kunci) });
            });
        }).then(function (sub) {
            return kirim({
                aksi: 'simpan',
                endpoint: sub.endpoint,
                p256dh: keB64(sub.getKey('p256dh')),
                auth: keB64(sub.getKey('auth'))
            }).then(function () { return sub; });
        });
    }

    function matikan() {
        return registrasi.then(function (reg) {
            return reg.pushManager.getSubscription();
        }).then(function (sub) {
            if (!sub) return null;
            var endpoint = sub.endpoint;
            return sub.unsubscribe().then(function () {
                return kirim({ aksi: 'hapus', endpoint: endpoint });
            }).then(function () { return null; });
        });
    }

    tombol.addEventListener('click', function () {
        var nyala = tombol.textContent.trim() === 'Matikan';
        tombol.disabled = true;
        tulis(nyala ? 'Mematikan…' : 'Mengaktifkan…');
        (nyala ? matikan() : aktifkan()).then(tampilkan, function (err) {
            sinkron().then(function () { tulis(err.message || 'Gagal.', 'warn'); });
        });
    });

    tombolUji.addEventListener('click', function () {
        tombolUji.disabled = true;
        registrasi.then(function (reg) {
            return reg.pushManager.getSubscription();
        }).then(function (sub) {
            if (!sub) throw new Error('Perangkat ini belum berlangganan.');
            return kirim({ aksi: 'uji', endpoint: sub.endpoint });
        }).then(function () {
            tulis('Notifikasi uji dikirim. Seharusnya muncul dalam beberapa detik.', 'ok');
        }, function (err) {
            tulis(err.message || 'Gagal mengirim notifikasi uji.', 'warn');
        }).then(function () {
            tombolUji.disabled = false;
        });
    });

    sinkron().catch(function () {
        tulis('Service worker gagal dimuat. Muat ulang halaman.', 'warn');
    });
})();
