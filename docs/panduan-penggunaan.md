# Panduan Penggunaan: Sistem Laporan ASN

Panduan ini menjelaskan cara memakai aplikasi laporan harian, RHK, rekap bulanan, laporan perjalanan dinas, dan ekstensi **Kinerjaku** untuk memindahkan laporan ke E-Kinerja BKN.

---

## 1. Masuk dan keluar

1. Buka alamat aplikasi, lalu pilih **Masuk**.
2. Masukkan **Username** dan **Password**.
3. Jika belum punya akun, pilih **Daftar Akun** dan isi nama lengkap, alamat email, NIP, jabatan, unit kerja, instansi, serta username dan password.
4. Untuk keluar, pilih **Keluar** di menu profil.

**Batas waktu sesi:** jika tidak ada aktivitas selama **20 menit**, sesi berakhir dan Anda harus masuk lagi. Setiap klik atau pengiriman form memperpanjang sesi. Simpan isian form sebelum meninggalkan layar terlalu lama.

---

## 2. Menu utama

| Menu | Fungsi |
|---|---|
| **Dashboard** | Ringkasan laporan dan kalender bulanan. |
| **Laporan Harian** | Mencatat, mengubah, dan mencetak laporan kegiatan harian. |
| **Rekap Bulanan** | Menyusun rekap laporan per bulan, termasuk isian output atau hasil capaian RHK. |
| **Perjalanan Dinas** | Menyusun laporan perjalanan dinas beserta pratinjaunya. |
| **RHK** | Mengelola daftar Rencana Hasil Kerja (RHK) beserta target dan output. |
| **Pengaturan** | Mengelola daftar RHK tahun berjalan. |
| **Setting Drive** | Menentukan folder Google Drive tujuan untuk setiap jenis laporan. |
| **Profil Saya** | Mengubah data diri, password, dan mengunduh ekstensi Kinerjaku. |

---

## 3. Laporan Harian

### Menambah kegiatan
1. Buka **Laporan Harian**, lalu pilih tanggal yang diinginkan.
2. Pilih **Tambah** untuk membuat kegiatan baru.
3. Isi kolom:
   - **Tanggal**
   - **Rencana Aksi**: pilih dari RHK yang sudah dibuat.
   - **Kegiatan Harian**: uraian kegiatan.
   - **Jam Mulai** dan **Jam Selesai**
   - **Foto Bukti** (opsional): unggah foto pendukung.
4. Simpan. Kegiatan langsung muncul pada tanggal tersebut.

### Mengubah atau menghapus kegiatan
- Pilih kegiatan, lalu ubah isinya dan simpan.
- Untuk menghapus, pilih ikon hapus pada kegiatan dan konfirmasi.

### Filter daftar
Daftar dapat difilter menurut status:
- **Semua**
- **Belum disubmit BKN**
- **Sudah disubmit**

### Cetak dan kirim ke Google Drive
1. Pilih tanggal, lalu buka pratinjau laporan.
2. Tekan **Cetak** untuk membuat PDF.
3. Tekan **Generate** atau tombol kirim ke Drive. Laporan akan disimpan di folder Drive sesuai **Setting Drive**.
4. Setelah terkirim, pratinjau menampilkan tautan Google Drive. Tautan ini dibutuhkan oleh ekstensi Kinerjaku.

> Laporan yang belum punya tautan Google Drive **tidak akan diisikan** ke BKN oleh ekstensi.

---

## 4. Rekap Bulanan

1. Pilih **bulan** dan **tahun**, lalu tekan **Tampilkan**.
2. Isi **Output / Hasil Capaian RHK** untuk setiap RHK yang tampil.
3. Rekap tersimpan otomatis setelah isian diubah.
4. Gunakan **Cetak** untuk membuat PDF rekap bulanan.

---

## 5. RHK dan Pengaturan

Halaman **RHK** dan **Pengaturan** dipakai untuk mengelola daftar Rencana Hasil Kerja:

1. Tambah RHK dengan mengisi **Nama Rencana Hasil Kerja (RHK)**, **Tahun**, **Target Pencapaian**, dan **Output / Hasil Akhir**.
2. Ubah atau hapus RHK sesuai kebutuhan.
3. RHK yang dibuat di sini muncul sebagai pilihan **Rencana Aksi** pada laporan harian.

---

## 6. Perjalanan Dinas

1. Isi **Nama Kegiatan** (judul laporan), **Surat Tugas**, **Waktu dan Tempat Pelaksanaan**, dan **Tujuan Pelaksanaan**.
2. Pada bagian **Petugas**, pilih **+ Tambah Petugas**, lalu isi **Nama dan Gelar**, **NIP**, dan **Jabatan**.
3. Periksa **Pratinjau Laporan** di samping form sebelum mencetak.
4. Cetak atau unduh laporan dari tombol yang tersedia.

---

## 7. Setting Drive

1. Buka **Setting Drive**.
2. Untuk setiap jenis laporan, tentukan folder Google Drive tujuan berdasarkan **tahun** dan **bulan**.
3. Pengaturan ini dipakai saat laporan dikirim ke Drive. Ubah hanya bila folder tujuan berubah.

---

## 8. Profil Saya

- Perbarui **Nama Lengkap**, **NIP**, **Jabatan**, **Unit Kerja**, dan **Instansi**.
- Untuk mengganti password, isi **Password Lama**, **Password Baru**, dan **Konfirmasi Password Baru**.
- Di bagian ini juga tersedia unduhan ekstensi **Kinerjaku**.

---

## 9. Ekstensi Kinerjaku (E-Kin ke E-Kinerja BKN)

Ekstensi ini memindahkan laporan dari aplikasi ini ke form **Kinerja Harian** di E-Kinerja BKN. Ekstensi **tidak pernah menekan Simpan atau OK**. Keputusan menyimpan selalu ada di tangan Anda.

### 9.1 Pasang ekstensi
1. Unduh berkas zip dari **Profil Saya**, lalu ekstrak ke folder tetap, misalnya `Documents\Kinerjaku`.
2. Buka `chrome://extensions`, aktifkan **Developer mode**, lalu pilih **Load unpacked** dan pilih folder hasil ekstraksi.
3. Pastikan Anda sudah login di aplikasi ini dan di E-Kinerja BKN.

### 9.2 Alur kerja normal
1. **Tarik data dari E-Kin.** Buka tab aplikasi ini, lalu di popup Kinerjaku pilih **Ambil data dari E-Kin**. Laporan pada minggu atau bulan yang tampil masuk ke antrean.
2. **Antrean menyesuaikan BKN.** Jika tab **Kinerja Harian BKN** sedang terbuka, antrean otomatis hanya berisi tanggal yang masih kosong di BKN.
3. **Isi satu per satu.** Pilih **Isi data berikutnya ke BKN**. Ekstensi mengisi form BKN, lalu berhenti.
4. **Periksa dan simpan di BKN.** Periksa isian, lalu tekan **OK** atau **Simpan** di BKN sendiri. Status "sudah disubmit" dicatat otomatis setelah OK diterima.

### 9.3 Tombol lain di popup
| Tombol | Fungsi |
|---|---|
| **Salin struktur form BKN** | Menyalin susunan form BKN untuk bahan pemeriksaan atau penelusuran masalah. Isian tidak ikut disalin. |
| **Reset antrean** | Menghapus seluruh antrean di ekstensi. Data di aplikasi tidak berubah. |
| **Lihat laporan belum disubmit** | Menampilkan daftar laporan dalam antrean beserta statusnya. |

### 9.4 Format kegiatan di BKN
Kolom **Kegiatan Harian** di BKN hanya diisi uraian kegiatan, tanpa tanggal dan jam. Contoh:

`Mengawas Asesmen Akhir Semester`

### 9.5 Jika ekstensi bermasalah
| Pesan | Penyebab dan tindakan |
|---|---|
| Halaman dalam posisi logout | Login ulang di aplikasi ini (dan di E-Kinerja BKN bila perlu), lalu coba lagi. |
| Buka tab Kinerja Harian BKN | Buka halaman `/kinerja_harian/` di E-Kinerja BKN. |
| Pengiriman ditolak: tanpa link Google Drive | Kirim laporan ke Drive dari aplikasi ini, lalu tarik data ulang. |
| Form tidak terbuka | Pilih tanggal di BKN, buka form tambah secara manual, lalu coba lagi. |
| Tanggal form BKN tidak sama | Pilih tanggal yang benar di form sebelum menyimpan. Jangan simpan sebelum tanggal cocok. |
| Tidak ada jawaban dari halaman | Muat ulang tab (F5), lalu coba lagi. |

---

## 10. Tips penggunaan

- **Simpan rutin.** Sesi berakhir setelah 20 menit tanpa aktivitas.
- **Periksa sebelum OK.** Ekstensi hanya mengisi; keputusan menyimpan ada pada Anda.
- **Kirim ke Drive dulu.** Laporan tanpa tautan Google Drive tidak bisa diisikan ke BKN.