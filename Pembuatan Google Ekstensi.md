Perbarui `manifest.json`, `content-ekin.js`, dan `popup.js` pada ekstensi Chrome **Bridge E-Kin ke E-Kinerja BKN** agar tetap stabil, tidak gagal diam-diam, dan memberikan pesan status yang jelas ketika halaman `https://ekin-candra.vercel.app/laporan_harian.php` sedang dalam kondisi *logout* atau ter-*redirect* ke halaman login.

### 1. Pembaruan `manifest.json`
- Pastikan `content_scripts` untuk domain sumber menggunakan pola wildcard seluruh domain (`"https://ekin-candra.vercel.app/*"`), bukan hanya satu path spesifik (`laporan_harian.php`), agar *content script* tetap terpasang saat terjadi *redirect* ke halaman login atau rute lain.
- Pertahankan `manifest_version: 3` dan izin `storage`, `activeTab`, `scripting`.

### 2. Penanganan Kondisi *Logout* & Error di `content-ekin.js`
- Bungkus logika listener pesan `SCRAPE_EKIN` di dalam blok `try { ... } catch (err) { ... }` agar error DOM tidak memutus respons pesan.
- Tambahkan fungsi deteksi kondisi *logout* / belum login sebelum mengambil data tabel, misalnya:
  - Cek apakah URL mengarah ke halaman login (misalnya mengandung `login` di `location.pathname` atau `location.search`).
  - Cek apakah terdapat form login atau input `input[type="password"]` di halaman.
  - Cek apakah elemen tabel/daftar data kinerja (`table tbody tr` atau selektor data utama di `laporan_harian.php`) tidak ditemukan.
- Jika terdeteksi sedang *logout* atau data tidak tersedia:
  - Jangan menimpa antrean lama tanpa sengaja atau kembalikan status eksplisit `{ status: "LOGGED_OUT", message: "Halaman dalam posisi logout atau belum login. Silakan login terlebih dahulu di ekin-candra.vercel.app.", total: 0 }`.
- Jika terjadi exception:
  - Kembalikan `{ status: "ERROR", message: err.message || "Terjadi kesalahan saat membaca halaman." }`.
- Selalu kembalikan `true` pada listener pesan jika respons dikirim secara asinkron.

### 3. Penanganan `chrome.runtime.lastError` & Status di `popup.js`
- Pada setiap pemanggilan `chrome.tabs.sendMessage`, periksa `chrome.runtime.lastError` terlebih dahulu sebelum membaca objek respons.
- Jika `chrome.runtime.lastError` ada atau respons bernilai `undefined` (misalnya tab baru saja *reload* setelah *logout*, sedang berpindah halaman, atau *content script* belum siap):
  - Tampilkan pesan yang jelas di area status popup, misalnya: `"Koneksi ke halaman terputus atau halaman sedang memuat ulang/logout. Periksa tab ekin-candra.vercel.app lalu coba lagi."`
- Tangani status respons dari `content-ekin.js`:
  - `status === "OK"`: tampilkan jumlah data yang tersimpan (`Tersimpan ${res.total} item.`).
  - `status === "LOGGED_OUT"`: tampilkan peringatan bahwa sesi sedang *logout* / perlu login ulang.
  - `status === "ERROR"`: tampilkan pesan error dari `res.message`.

### 4. Keluaran yang Diharapkan
- Berikan kode lengkap atau bagian yang diperbarui untuk `manifest.json`, `content-ekin.js`, dan `popup.js`.
- Sertakan komentar singkat di bagian deteksi elemen *logout* dan tabel agar mudah disesuaikan dengan struktur HTML asli `laporan_harian.php` dan halaman login di `ekin-candra.vercel.app`.