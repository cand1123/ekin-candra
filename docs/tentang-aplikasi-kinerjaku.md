# Kinerjaku: Aplikasi Laporan Kinerja ASN dan Ekstensi Chrome ke E-Kinerja BKN

Dokumen ini menjelaskan aplikasi **E-Kinerjaku** (aplikasi web laporan kinerja ASN) dan **ekstensi Chrome Kinerjaku**, serta langkah penggunaannya dari mencatat kegiatan sampai laporan tersimpan di **E-Kinerja BKN**.

---

## 1. Latar belakang

ASN wajib melaporkan kegiatan harian di **E-Kinerja BKN** (`kinerja.bkn.go.id`). Dalam praktiknya, kegiatan sering dicatat dua kali: sekali di catatan atau laporan internal instansi (lengkap dengan cetakan dan bukti foto), lalu sekali lagi diketik ulang di BKN.

Kinerjaku menyatukan alur tersebut:

```
Catat sekali di Kinerjaku  →  Bukti tersimpan di Google Drive  →  Ekstensi mengisi form BKN  →  ASN memeriksa dan menyimpan
```

Hasilnya: tidak ada pengetikan ulang, tanggal yang belum diisi di BKN mudah terlihat, dan setiap laporan di BKN memiliki tautan bukti dukung.

---

## 2. Gambaran sistem

Sistem terdiri dari dua bagian yang saling terhubung.

| Bagian | Bentuk | Peran |
|---|---|---|
| **Aplikasi E-Kinerjaku** | Aplikasi web (PHP) | Tempat ASN mencatat kegiatan, mengelola RHK, mencetak laporan, dan mengirim bukti ke Google Drive |
| **Ekstensi Kinerjaku** | Ekstensi Google Chrome (Manifest V3) | Membaca laporan dari E-Kinerjaku lalu mengisikannya ke form Kinerja Harian di E-Kinerja BKN |

```
┌──────────────────────┐      ┌───────────────────────┐      ┌──────────────────────┐
│   E-Kinerjaku (web)  │      │  Ekstensi Kinerjaku   │      │   E-Kinerja BKN      │
│                      │      │  (Chrome)             │      │                      │
│ Laporan harian + RHK │─────▶│ 1. Ambil data         │─────▶│ Form Kinerja Harian  │
│ Bukti → Google Drive │      │ 2. Antrean            │      │ (terisi otomatis)    │
│ Status submit BKN    │◀─────│ 3. Isi satu per satu  │◀─────│ ASN tekan OK/Simpan  │
└──────────────────────┘      └───────────────────────┘      └──────────────────────┘
          ▲                                                            
          │  status "sudah disubmit" dicatat setelah OK diterima BKN   
```

### Teknologi yang digunakan

| Komponen | Teknologi |
|---|---|
| Bahasa server | PHP 7.3 |
| Basis data | PostgreSQL (Supabase) |
| Pembuatan PDF | Dompdf, dengan template laporan `.docx` |
| Penyimpanan bukti | Google Drive |
| Hosting | Vercel (runtime `vercel-php`) |
| Ekstensi | Chrome Extension Manifest V3 (service worker, content script, `chrome.storage`) |

---

## 3. Aplikasi E-Kinerjaku

### 3.1 Menu dan fungsi

| Menu | Fungsi |
|---|---|
| **Dashboard** | Ringkasan laporan dan kalender bulanan |
| **Laporan Harian** | Mencatat, mengubah, mencetak, dan mengirim laporan kegiatan harian ke Drive |
| **Rekap Bulanan** | Menyusun rekap per bulan beserta output atau capaian setiap RHK |
| **Perjalanan Dinas** | Menyusun laporan perjalanan dinas dengan pratinjau langsung |
| **RHK** | Mengelola Rencana Hasil Kerja: nama, tahun, target, dan output |
| **Pengaturan** | Mengelola daftar RHK tahun berjalan |
| **Setting Drive** | Menentukan folder Google Drive tujuan per jenis laporan, tahun, dan bulan |
| **Profil Saya** | Data diri (NIP, jabatan, unit kerja, instansi), ganti password, dan unduh ekstensi |

### 3.2 Fitur unggulan

1. **Laporan harian berbasis RHK.** Setiap kegiatan dikaitkan ke Rencana Hasil Kerja, sehingga laporan harian sejalan dengan target kinerja tahunan.
2. **Bukti dukung lengkap.** Setiap kegiatan bisa disertai jam mulai, jam selesai, dan foto bukti.
3. **Kirim ke Google Drive.** PDF laporan disimpan ke folder Drive yang sudah diatur. Tautan Drive ini nanti ikut dipakai oleh ekstensi.
4. **Pelacakan status BKN.** Laporan dapat difilter menjadi *Belum disubmit BKN* dan *Sudah disubmit*.
5. **Dokumen otomatis.** Laporan harian, rekap bulanan, dan laporan perjalanan dinas dicetak dari template resmi.
6. **Keamanan sesi.** Setiap pengguna punya akun sendiri, dan sesi berakhir setelah 20 menit tanpa aktivitas.

---

## 4. Ekstensi Chrome Kinerjaku

### 4.1 Fungsi

Ekstensi memindahkan laporan dari E-Kinerjaku ke form **Kinerja Harian** di E-Kinerja BKN, **satu laporan setiap kali**. Ekstensi hanya mengisi form. **Ekstensi tidak pernah menekan OK atau Simpan.** Keputusan menyimpan selalu ada di tangan ASN.

### 4.2 Komponen ekstensi

| Berkas | Tugas |
|---|---|
| `manifest.json` | Konfigurasi, izin (`storage`, `activeTab`, `scripting`), dan domain yang diizinkan |
| `popup.html` / `popup.js` | Tampilan dan tombol yang dipakai pengguna |
| `content-ekin.js`, `ekin-reader.js` | Membaca daftar laporan di halaman E-Kinerjaku |
| `content-bkn.js`, `bkn-kalender.js` | Membaca kalender BKN dan mengisi form Kinerja Harian |
| `bkn-simpan.js` | Mendeteksi bahwa OK sudah diterima BKN, lalu mencatat status "sudah disubmit" |
| `background.js` | Service worker penghubung antar-bagian |
| `shared.js` | Fungsi bersama |

Domain yang diizinkan hanya `ekin-candra.vercel.app` (dan `localhost` untuk pengembangan) sebagai sumber, serta `kinerja.bkn.go.id` sebagai tujuan.

### 4.3 Tampilan popup

**Langkah kerja**

| Tombol | Fungsi |
|---|---|
| **Langkah 1: Ambil data dari E-Kin** | Menarik laporan harian yang belum masuk BKN ke dalam antrean |
| **Langkah 2: Isi data berikutnya ke BKN** | Mengisi form BKN dengan satu laporan dari antrean |
| **Langkah 3: Lihat laporan belum disubmit** | Menampilkan sisa antrean dan statusnya |

**Alat**

| Tombol | Fungsi |
|---|---|
| **Salin struktur form** | Menyalin kerangka form BKN (tanpa isian) ke clipboard untuk keperluan perbaikan ekstensi |
| **Reset antrean** | Mengosongkan antrean di ekstensi. Data di E-Kinerjaku tidak berubah |

### 4.4 Pengaman yang dibangun di ekstensi

| Pengaman | Penjelasan |
|---|---|
| Deteksi logout | Ekstensi mengenali halaman login. Kolom password baru dianggap tanda logout jika tautan **Keluar** tidak ada, karena halaman Profil juga punya kolom password |
| Antrean tidak rusak saat gagal | Antrean lama hanya ditimpa jika data berhasil dibaca. Jika gagal, antrean lama tetap utuh |
| Antrean menyesuaikan BKN | Jika tab Kinerja Harian BKN terbuka, antrean hanya berisi tanggal yang masih kosong di BKN, sehingga tidak ada input ganda |
| Wajib ada bukti Drive | Laporan tanpa tautan Google Drive ditolak dan tidak diisikan |
| Cek kecocokan tanggal | Jika tanggal di form BKN tidak sama dengan tanggal laporan, pengguna diperingatkan agar tidak menyimpan |
| Pesan yang jelas | Setiap kegagalan (logout, halaman salah, koneksi terputus) memunculkan pesan dan langkah perbaikannya |
| Kontrol manusia | OK dan Simpan selalu ditekan oleh ASN sendiri |

---

## 5. Tahapan penggunaan dari awal sampai tersimpan di BKN

### Tahap 0: Persiapan (sekali saja)

1. **Daftar akun** di E-Kinerjaku. Isi nama lengkap, email, NIP, jabatan, unit kerja, instansi, username, dan password.
2. **Buat RHK** di menu **RHK** atau **Pengaturan**: nama RHK, tahun, target pencapaian, dan output.
3. **Atur folder Drive** di menu **Setting Drive** untuk setiap jenis laporan, tahun, dan bulan.
4. **Pasang ekstensi:**
   1. Buka **Profil Saya**, lalu unduh berkas zip ekstensi Kinerjaku.
   2. Ekstrak ke folder yang tidak akan dipindah, misalnya `Documents\Kinerjaku`.
   3. Buka `chrome://extensions`, aktifkan **Developer mode**, pilih **Load unpacked**, lalu pilih folder hasil ekstraksi.
   4. Sematkan (*pin*) ikon Kinerjaku di toolbar Chrome agar mudah dibuka.

### Tahap 1: Catat kegiatan harian di E-Kinerjaku

1. Login ke E-Kinerjaku, lalu buka **Laporan Harian**.
2. Pilih tanggal, lalu pilih **Tambah**.
3. Isi **Rencana Aksi** (pilih dari RHK), **Kegiatan Harian**, **Jam Mulai**, **Jam Selesai**, dan **Foto Bukti** (opsional).
4. Simpan. Ulangi untuk setiap kegiatan.

### Tahap 2: Cetak dan kirim laporan ke Google Drive

1. Buka pratinjau laporan pada tanggal tersebut.
2. Tekan **Cetak** untuk membuat PDF.
3. Tekan tombol kirim ke Drive. Laporan tersimpan di folder sesuai **Setting Drive**.
4. Pastikan pratinjau sudah menampilkan **tautan Google Drive**.

> ⚠️ Laporan tanpa tautan Google Drive **tidak akan diisikan** ke BKN oleh ekstensi.

### Tahap 3: Buka E-Kinerja BKN

1. Di tab baru, login ke **E-Kinerja BKN** (`kinerja.bkn.go.id`).
2. Buka halaman **Kinerja Harian** (alamatnya mengandung `/kinerja_harian/`).
3. Biarkan tab ini tetap terbuka. Ekstensi memakainya untuk mengetahui tanggal mana yang masih kosong.

### Tahap 4: Ambil data dari E-Kinerjaku (Langkah 1)

1. Buka tab E-Kinerjaku di halaman **Laporan Harian**, lalu tampilkan minggu atau bulan yang ingin dikirim.
2. Klik ikon **Kinerjaku**, lalu pilih **Ambil data dari E-Kin**.
3. Popup menampilkan jumlah laporan yang masuk antrean. Karena tab BKN terbuka, antrean hanya berisi tanggal yang **belum diisi** di BKN.

Jika muncul pesan **"Anda belum login"**, pilih tombol login di popup, masuk ke E-Kinerjaku, lalu ulangi langkah ini.

### Tahap 5: Isi form BKN (Langkah 2)

1. Pindah ke tab **Kinerja Harian BKN**.
2. Klik ikon **Kinerjaku**, lalu pilih **Isi data berikutnya ke BKN**.
3. Ekstensi membuka form tambah pada tanggal yang sesuai lalu mengisi jam mulai, jam selesai, kegiatan harian, dan tautan bukti. Setelah itu ekstensi **berhenti**.

Kolom **Kegiatan Harian** di BKN hanya berisi uraian kegiatan, tanpa tanggal dan jam. Contoh: `Mengawas Asesmen Akhir Semester`.

### Tahap 6: Periksa dan simpan di BKN

1. **Periksa isian form**, terutama **tanggal**, jam, dan uraian kegiatan.
2. Jika semuanya benar, tekan **OK** atau **Simpan** di BKN.
3. Setelah BKN menerima, ekstensi otomatis mencatat laporan tersebut sebagai **sudah disubmit** di E-Kinerjaku.

> Jangan tekan Simpan jika tanggal di form tidak cocok. Pilih tanggal yang benar terlebih dahulu.

### Tahap 7: Ulangi sampai antrean habis

1. Ulangi **Tahap 5** dan **Tahap 6** untuk laporan berikutnya.
2. Gunakan **Lihat laporan belum disubmit** (Langkah 3) untuk memantau sisa antrean.
3. Jika antrean sudah kosong, semua laporan pada periode itu sudah masuk BKN.

### Tahap 8: Verifikasi akhir

1. Di E-Kinerjaku, buka **Laporan Harian** dan pilih filter **Belum disubmit BKN**. Daftarnya seharusnya kosong.
2. Di BKN, periksa kalender Kinerja Harian. Semua tanggal kerja seharusnya sudah terisi.

### Ringkasan alur

```
[0] Persiapan: akun, RHK, Setting Drive, pasang ekstensi
 │
[1] Catat kegiatan di Laporan Harian
 │
[2] Cetak PDF → kirim ke Google Drive (tautan Drive wajib ada)
 │
[3] Login BKN → buka halaman Kinerja Harian
 │
[4] Ekstensi: "Ambil data dari E-Kin"  → antrean = tanggal yang masih kosong di BKN
 │
[5] Ekstensi: "Isi data berikutnya ke BKN" → form BKN terisi
 │
[6] ASN periksa → tekan OK/Simpan → status "sudah disubmit" tercatat
 │
[7] Ulangi [5]–[6] sampai antrean kosong
 │
[8] Verifikasi: filter "Belum disubmit BKN" kosong
```

---

## 6. Mengatasi masalah

| Pesan atau gejala | Penyebab dan tindakan |
|---|---|
| Halaman dalam posisi logout / Anda belum login | Sesi berakhir. Login ulang di E-Kinerjaku (dan di BKN bila perlu), lalu coba lagi |
| Buka halaman Kinerja Harian (`/kinerja_harian/`) | Tab aktif bukan halaman Kinerja Harian BKN. Buka halaman tersebut |
| Pengiriman ditolak: tanpa link Google Drive | Kirim laporan ke Drive dari E-Kinerjaku, lalu ambil data ulang |
| Form tidak terbuka | Pilih tanggal di BKN, buka form tambah secara manual, lalu coba lagi |
| Tanggal form BKN tidak sama | Pilih tanggal yang benar di form sebelum menyimpan |
| Koneksi ke halaman terputus | Muat ulang tab (F5), lalu coba lagi |
| Tidak ada laporan pada minggu ini | Tampilkan minggu atau bulan yang memiliki laporan. Antrean lama tidak diubah |
| Pengisian form BKN gagal terus | Gunakan **Salin struktur form**, lalu kirim hasilnya ke pengembang untuk perbaikan |

---

## 7. Tips

- **Simpan rutin.** Sesi E-Kinerjaku berakhir setelah 20 menit tanpa aktivitas.
- **Kirim ke Drive dulu**, baru ambil data dengan ekstensi.
- **Buka tab BKN sebelum mengambil data**, agar antrean hanya berisi tanggal yang masih kosong.
- **Selalu periksa sebelum OK.** Ekstensi membantu mengisi, tetapi tanggung jawab isi laporan tetap pada ASN.
