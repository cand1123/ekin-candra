# Panduan & Checklist Audit UI/UX Laporan PHP

Dokumen ini berfungsi sebagai panduan standar operasional untuk melakukan audit tampilan (*UI/UX*), konsistensi layout, visual tabel, serta keandalan pencetakan/ekspor laporan berbasis PHP (baik laporan Web HTML maupun ekspor PDF/Excel seperti FPDF, Dompdf, TCPDF, atau PhpSpreadsheet).

---

## 1. Standar Layout & Geometri Halaman

### 1.1 Header & Footer
- [ ] **Konsistensi Kop/Header:** Ukuran logo, teks nama perusahaan, alamat, dan nomor dokumen konsisten di setiap halaman laporan.
- [ ] **Informasi Meta:** Memuat tanggal dicetak, nama pencetak/user (jika relevan), dan penomoran halaman yang konsisten (misal: *Halaman X dari Y*).
- [ ] **Posisi Footer:** Footer tidak saling tumpang tindih (*overlap*) dengan konten tabel atau teks bagian bawah.

### 1.2 Margin & Orientasi
- [ ] **Margin Halaman:** Margin atas, bawah, kiri, dan kanan konsisten di seluruh jenis laporan (rekomendasi: minimum 15mm – 20mm untuk cetak A4).
- [ ] **Orientasi Halaman:** Penggunaan orientasi *Portrait* atau *Landscape* sesuai dengan jumlah kolom tabel (tabel dengan > 7 kolom disarankan *Landscape*).
- [ ] **Page Break (Pemotongan Halaman):**
  - [ ] Baris tabel tidak terpotong di tengah kalimat saat perpindahan halaman.
  - [ ] Tidak ada halaman kosong (*blank page*) yang tidak sengaja muncul di akhir dokumen.
  - [ ] Judul seksi/sub-header tidak berdiri sendiri di akhir halaman (*orphan heading*).

---

## 2. Konsistensi Tabel & Data Grid

### 2.1 Judul Tabel (*Table Header*)
- [ ] **Gaya Visual Header:** Warna latar belakang (*background color*), warna teks, dan ketebalan font (*font-weight*) pada header tabel seragam di seluruh laporan.
- [ ] **Pencegahan Header Terpotong:** Header tabel otomatis berulang (*repeating header*) jika tabel berlanjut ke halaman berikutnya (khususnya laporan PDF multi-halaman).

### 2.2 Alignment & Format Sel
- [ ] **Alignment Data:**
  - [ ] Teks (Nama, Deskripsi, Kategori) sejajar **Kiri** (*Left-aligned*).
  - [ ] Angka (Jumlah, Mata Uang, Persentase, Stok) sejajar **Kanan** (*Right-aligned*).
  - [ ] Kode ID, Tanggal, Status, No. Urut sejajar **Tengah** (*Center-aligned*).
- [ ] **Pemberian Padding Sel:** Padding sel konsisten (tidak terlalu rapat ke garis tepi sel, rekomendasi `padding: 6px 8px`).
- [ ] **Perlakuan Teks Panjang:** Teks panjang memiliki aturan *text-wrapping* / *word-break* sehingga tidak merusak lebar kolom atau keluar dari batas tabel.

### 2.3 Garis (Border) & Baris Tabel
- [ ] **Warna & Ketebalan Border:** Garis tepi tabel (*border*) konsisten di semua laporan (misal: `1px solid #CCCCCC` atau style zebra stripe `nth-child(even)`).
- [ ] **Total / Grand Total:** Baris akumulasi total memiliki visual khusus yang menonjol (misal: teks tebal, double border di bagian bawah, atau warna latar berbeda).

---

## 3. Tipografi & Visual UI

### 3.1 Font & Hirarki Teks
- [ ] **Family Font:** Menggunakan jenis font yang seragam di seluruh laporan (misal: Helvetica/Arial untuk gaya modern, Times/Georgia untuk resmi).
- [ ] **Hirarki Ukuran Teks:**
  - Judul Utama Laporan: `16pt` - `18pt` (Bold)
  - Sub-judul / Filter Info: `11pt` - `12pt`
  - Isi Tabel / Data: `9pt` - `10pt`
  - Footnote / Watermark: `7pt` - `8pt` (Italic / Muted Color)
- [ ] **Warna & Kontras Teks:** Warna teks utama kontras tinggi dengan background (misal `#222222` pada background putih), menghindari penggunaan warna abu-abu yang terlalu tipis untuk dicetak.

### 3.2 Elemen Status & Badge
- [ ] **Warna Indikator Status:** Konsistensi warna status (contoh: *Lunas/Aktif* = Hijau, *Pending* = Kuning/Oranye, *Batal/Gagal* = Merah).
- [ ] **Ukuran Badge:** Ukuran elemen *badge* atau kotak status seragam dan proporsional terhadap ukuran teks tabel.

---

## 4. Validasi Dynamic Data (Pengolahan PHP)

### 4.1 Penanganan Data Kosong / Null
- [ ] **Null Value Fallback:** Data bernilai `null` atau `empty` tidak menampilkan kata "null", "undefined", atau kolom kosong melainkan tanda strip (`-`) atau keterangan `N/A`.
- [ ] **Tampilan Tabel Kosong:** Jika query PHP tidak mengembalikan data, tampilkan pesan ramah (*e.g., "Tidak ada data laporan untuk periode ini"*) yang terpusat di dalam tabel.

### 4.2 Formatting Data
- [ ] **Mata Uang:** Format angka menggunakan standar lokal yang konsisten (misal: `Rp 1.500.000` via `number_format($val, 0, ',', '.')`).
- [ ] **Tanggal & Waktu:** Format tanggal seragam di seluruh kolom (misal: `DD/MM/YYYY` atau `DD MMMM YYYY`).
- [ ] **Desimal & Persentase:** Jumlah digit desimal seragam (misal: `12.50%` bukan `12.5%` pada satu baris dan `12.534%` pada baris lain).

---

## 5. Kompatibilitas Engine Rendering (Web vs Print vs PDF)

- [ ] **Preview Web vs Ekspor PDF:** Tampilan laporan saat dilihat langsung di browser web sepadan (*identical layout*) dengan hasil ekspor PDF.
- [ ] **CSS Print Rule:** Menggunakan `@media print` untuk menyembunyikan tombol navigasi, tombol cetak, sidebar, dan header aplikasi web yang tidak perlu ikut tercetak.
- [ ] **CSS Unsupported Tags:** Memastikan tidak menggunakan properti CSS yang tidak didukung oleh generator PDF PHP (seperti Flexbox/Grid CSS jika menggunakan Dompdf lama atau FPDF).

---

## Lembar Evaluasi Audit (Template Scoring)

| ID | Area Audit | Status (OK / Issue) | Catatan Temuan & Rekomendasi Perbaikan |
|----|------------|----------------------|---------------------------------------|
| U-01 | Header/Footer Konsistensi | [ ] OK  [ ] Issue | |
| U-02 | Margin & Page Break | [ ] OK  [ ] Issue | |
| T-01 | Alignment Kolom Tabel | [ ] OK  [ ] Issue | |
| T-02 | Text Overflow & Wrapping | [ ] OK  [ ] Issue | |
| V-01 | Kontras & Hirarki Font | [ ] OK  [ ] Issue | |
| P-01 | Format Currency/Date PHP | [ ] OK  [ ] Issue | |
| P-02 | Tampilan Data Kosong | [ ] OK  [ ] Issue | |