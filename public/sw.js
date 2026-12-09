/* Service worker minimal untuk pemasangan aplikasi.
   Sengaja tidak menyimpan cache: halaman berisi data pribadi dan harus selalu terbaru. */
self.addEventListener('fetch', function (event) {
    if (event.request.mode !== 'navigate' || event.request.method !== 'GET') return;
    event.respondWith(fetch(event.request).catch(function () {
        return new Response(
            '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">' +
            '<title>Tidak ada koneksi</title><body style="font-family:sans-serif;text-align:center;padding:48px 24px">' +
            '<h1 style="font-size:20px">Tidak ada koneksi internet</h1><p>Sambungkan perangkat lalu muat ulang halaman.</p>',
            { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        );
    }));
});

/* Push notification dari server (app/helpers/web_push.php). */
self.addEventListener('push', function (event) {
    var data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data ? event.data.text() : '' }; }
    event.waitUntil(self.registration.showNotification(data.title || 'Kinerjaku', {
        body: data.body || '',
        icon: 'assets/images/pwa-192.png',
        badge: 'assets/images/pwa-192.png',
        tag: data.tag || 'kinerjaku',
        lang: 'id',
        data: { url: data.url || 'dashboard.php' }
    }));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    var target = new URL((event.notification.data && event.notification.data.url) || 'dashboard.php', self.registration.scope).href;
    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (list) {
        for (var i = 0; i < list.length; i++) {
            if ('navigate' in list[i]) {
                return list[i].focus().then(function (c) { return c.navigate(target); });
            }
        }
        return self.clients.openWindow(target);
    }));
});
