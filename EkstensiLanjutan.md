Audit dan perbarui ekstensi Chrome **Bridge E-Kin ke E-Kinerja BKN** yang sudah saya buat agar seluruh file dan selektornya benar-benar terarah pada domain sumber `https://ekin-candra.vercel.app/` (`dashboard.php` dan `laporan_harian.php`) dan domain target `https://kinerja.bkn.go.id/kinerja_harian/...`.

### 1. Target URL & Cakupan Domain Wajib
- **Sumber data:** `https://ekin-candra.vercel.app/*` (khususnya `https://ekin-candra.vercel.app/dashboard.php` dan `https://ekin-candra.vercel.app/laporan_harian.php`).
- **Target pengisian:** `https://kinerja.bkn.go.id/kinerja_harian/...` (validasi `window.location.pathname.includes("/kinerja_harian/")`).
- Pastikan di `manifest.json`:
  - `host_permissions` hanya berisi `"https://ekin-candra.vercel.app/*"` dan `"https://kinerja.bkn.go.id/*"`.
  - `content_scripts` menggunakan `"matches": ["https://ekin-candra.vercel.app/*"]` untuk `content-ekin.js` dan `"matches": ["https://kinerja.bkn.go.id/*"]` untuk `content-bkn.js`.

### 2. Penyelarasan `content-ekin.js` (`https://ekin-candra.vercel.app/`)
- Tangani pesan `SCRAPE_EKIN` di dalam blok `try { ... } catch (err) { ... }` dan kembalikan `true` untuk respons asinkron.
- **Deteksi sesi *logout* / halaman login:**
  - Cek URL (`pathname` atau `search` mengandung `login`), keberadaan form login / `input[type="password"]`, serta ketiadaan tabel/daftar data kinerja (`table tbody tr` atau selektor utama di `laporan_harian.php` / `dashboard.php`).
  - Jika berada pada posisi *logout* atau tanpa data kinerja, jangan hapus antrean yang sudah ada secara sembarangan dan kembalikan `{ status: "LOGGED_OUT", message: "Halaman dalam posisi logout atau belum login. Silakan login terlebih dahulu di ekin-candra.vercel.app.", total: 0 }`.
- **Ekstraksi baris/item kinerja:**
  - Ambil data dari tabel/daftar (`table tbody tr`, `td`, `a`) dan normalisasi menjadi objek:
```json
{
  "tanggal": "",
  "hari": "",
  "jamMulai": "",
  "jamSelesai": "",
  "rencanaAksi": "",
  "kegiatanHarian": "",
  "realisasi": "",
  "linkBukti": ""
}
```
  - Sertakan komentar jelas di tiap selektor agar mudah disesuaikan dengan struktur tabel `dashboard.php` maupun `laporan_harian.php`.
  - Simpan ke `chrome.storage.local` (`ekinQueue` dan reset `currentIndex: 0`), lalu kirim `{ status: "OK", total: dataKinerja.length }`.

### 3. Penyelarasan `content-bkn.js` (`https://kinerja.bkn.go.id/kinerja_harian/...`)
- Saat menerima `FILL_BKN_NEXT`:
  1. Cek `window.location.pathname.includes("/kinerja_harian/")`. Jika tidak sesuai, kembalikan `{ status: "WRONG_PAGE", message: "Buka halaman Kinerja Harian (/kinerja_harian/) di E-Kinerja BKN terlebih dahulu." }`.
  2. Baca `ekinQueue` dan `currentIndex` dari `chrome.storage.local`. Jika kosong atau `currentIndex >= ekinQueue.length`, kembalikan `{ status: "EMPTY", total: ekinQueue.length }`.
  3. Gunakan helper `setNativeValue(el, value)` (`HTMLInputElement.prototype` / `HTMLTextAreaElement.prototype` + dispatch `input` dan `change` dengan `bubbles: true`), `waitForElement(selector, options)` berbasis `MutationObserver`, dan `queryFirst(selectors, root)`.
  4. Jika modal `.modal.show` belum terbuka, cari tombol tambah/buka modal (termasuk referensi kartu hari `.kh-daftar .kh-daftar-grid section.kh-hari--hari-ini.kh-hari--terpilih` pada `.kh-daftar-grid section.kh-hari`), lalu tunggu `.modal.show .modal-body form` muncul.
  5. Di dalam `.modal.show .modal-body form`, arahkan pengisian ke selektor E-Kinerja BKN:
     - **Jam Mulai:** `#main > div > div > div > div.modal.show > div > div > div.modal-body > form > div.row > div:nth-child(2) > div > div > input` (dengan fallback `input[type="time"]` atau input di `div.row > div:nth-child(2)`).
     - **Jam Selesai:** cari elemen `input, select, textarea` di dalam `#main > div > div > div > div.modal.show > div > div > div.modal-body > form > div.row > div:nth-child(3) > div` (jangan berhenti di `<div>` pembungkus).
     - **Kegiatan Harian:** `#main > div > div > div > div.modal.show > div > div > div.modal-body > form > div:nth-child(1) > div > input` (dengan fallback `textarea` atau `input` pertama di form modal).
     - **Realisasi:** cari elemen `input, textarea` di dalam `#main > div > div > div > div.modal.show > div > div > div.modal-body > form > div:nth-child(5) > div` (hindari memilih `<div>` pembungkus; beri komentar penanda urutan `div:nth-child(5)`).
     - **Link Bukti Dukung (Google Drive):** `#main > div > div > div > div.modal.show > div > div > div.modal-body > form > div:nth-child(6) > div > div > input` (dengan fallback `input[type="url"]` atau input di blok ke-6).
     - **Rencana Aksi (`vue-select`):** buka `#vs1__combobox` / `.vs__dropdown-toggle`, isi input di `.vs__selected-options` dengan `setNativeValue` + `input`, tunggu opsi di `.vs__dropdown-menu .vs__dropdown-option`, klik opsi yang cocok secara *case-insensitive*, atau masukkan ke `manualCheck` jika perlu dipilih manual.
  6. Perbarui `currentIndex` menjadi `currentIndex + 1` di `chrome.storage.local` dan kembalikan `{ status: "FILLED", index, total, filled, manualCheck }`.
  7. **Jangan klik tombol simpan/submit otomatis**; biarkan pengguna memeriksa hasil isian di modal sebelum menyimpan.

### 4. Penyelarasan `popup.html`, `popup.js`, & `background.js`
- Pastikan `background.js` menginisialisasi `ekinQueue: []` dan `currentIndex: 0` saat `onInstalled` serta mendukung reset antrean.
- Pastikan `popup.html` dan `popup.js` menggunakan tampilan datar dan minimalis (warna netral solid, tanpa emoji, gradien, atau bayangan berlebih), selalu mengecek `chrome.runtime.lastError`, memvalidasi domain/rute tab aktif (`ekin-candra.vercel.app` untuk ambil data, `kinerja.bkn.go.id` untuk isi data), dan menampilkan status `OK`, `LOGGED_OUT`, `WRONG_PAGE`, `EMPTY`, `FILLED`, serta `manualCheck`.

### 5. Keluaran yang Diharapkan
- Tampilkan diff/pembaruan lengkap untuk file yang perlu disesuaikan (`manifest.json`, `background.js`, `content-ekin.js`, `content-bkn.js`, `popup.html`, `popup.js`) serta langkah verifikasi singkat di `chrome://extensions/` dan DevTools (`F12`).