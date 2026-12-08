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
