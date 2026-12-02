# Rancangan: Bridge E-Kin ke E-Kinerja BKN (penanganan logout dan error)

Sumber kebutuhan: `Pembuatan Google Ekstensi.md`.

## 1. Temuan dari kode aplikasi

Berkas ekstensi yang lama tidak ada di folder proyek ini. Selektor di bawah diambil dari `app/Pages/laporan_harian.php` dan `app/Pages/login.php`; pastikan versi yang ter-deploy di Vercel sama.

| Hal | Kenyataan di kode | Dampak pada rancangan |
|---|---|---|
| Bentuk data | Bukan tabel. `.mg-minggu` > `section.mg-hari` > `article.mg-kartu` | Selektor `table tbody tr` dari spesifikasi tidak akan cocok |
| Tanggal | Tidak ada di kartu. Ada di tautan `cetak_laporan_harian.php?tanggal=` per hari | Tanggal diambil dari tautan Cetak |
| ID laporan | Tautan `edit_laporan.php?id=` | Dipakai sebagai kunci unik |
| Kolom `hasil` | Tidak ditampilkan di halaman | Lihat bagian 7 |
| Sesi habis | `require_login()` mengalihkan ke `login.php` | Cek URL dan `.auth-wrapper` |
| Input password | Juga ada di `profil.php` saat sudah login | Tidak boleh dipakai sendirian sebagai tanda logout |
| Minggu kosong | `.mg-minggu` ada, tanpa kartu | Bukan logout |

## 2. Alur

```
popup.js ──SCRAPE_EKIN──> content-ekin.js
                             ├─ halaman login?        -> LOGGED_OUT
                             ├─ tidak ada .mg-minggu? -> ERROR (halaman salah)
                             ├─ tidak ada kartu?      -> ERROR (minggu kosong)
                             ├─ kartu gagal dibaca?   -> ERROR
                             └─ simpan antrean        -> OK
popup.js <── status ───────┘   (lastError / undefined -> pesan koneksi terputus)
```

Aturan utama: antrean lama hanya ditimpa pada status `OK`.

Dua penyesuaian terhadap spesifikasi:

1. Input password hanya dihitung sebagai logout bila tautan Keluar (`logout.php`) tidak ada.
2. Data tidak ditemukan pada halaman yang bukan halaman login dilaporkan sebagai `ERROR`, bukan `LOGGED_OUT`, supaya pengguna yang sudah login tidak disuruh login lagi.

## 3. Kontrak pesan

| status | Isi | Antrean | Tampilan popup |
|---|---|---|---|
| `OK` | `total` | Ditimpa | `Tersimpan N item.` |
| `LOGGED_OUT` | `message`, `total: 0` | Tetap | Peringatan login ulang |
| `ERROR` | `message` | Tetap | Isi `message` |
| tanpa respons | `chrome.runtime.lastError` | Tetap | Koneksi terputus |

## 4. `manifest.json` (bagian yang diubah)

Hanya entri domain sumber yang diganti. Entri `content_scripts` untuk domain E-Kinerja BKN, `action`, ikon, dan lainnya dipertahankan.

```json
{
  "manifest_version": 3,
  "permissions": ["storage", "activeTab", "scripting"],
  "content_scripts": [
    {
      "matches": ["https://ekin-candra.vercel.app/*"],
      "js": ["content-ekin.js"],
      "run_at": "document_idle"
    }
  ]
}
```

## 5. `content-ekin.js`

```js
// Samakan dengan kunci yang dibaca skrip pengisi E-Kinerja BKN.
const QUEUE_KEY = "antreanEkin";

const LOGGED_OUT = {
  status: "LOGGED_OUT",
  message: "Halaman dalam posisi logout atau belum login. Silakan login terlebih dahulu di ekin-candra.vercel.app.",
  total: 0
};

// Selektor: sesuaikan di sini bila HTML laporan_harian.php atau login.php berubah.
const SEL = {
  loginPage: ".auth-wrapper, #googleForm, form[action^='login.php']",
  logoutLink: "a[href='logout.php']", // hanya ada di layout setelah login
  list: ".mg-minggu",                 // wadah daftar mingguan (hanya ada bila sudah login)
  day: "section.mg-hari",
  card: "article.mg-kartu",
  dateLink: "a[href^='cetak_laporan_harian.php?tanggal=']",
  editLink: "a[href^='edit_laporan.php?id=']"
};

function isLoggedOut() {
  if (/login/i.test(location.pathname + location.search)) return true;
  if (document.querySelector(SEL.loginPage)) return true;
  // profil.php juga punya input password, jadi diabaikan bila ada tombol Keluar (sudah login).
  return !document.querySelector(SEL.logoutLink) &&
    !!document.querySelector("input[type='password']");
}

function textOf(root, selector) {
  const el = root.querySelector(selector);
  return el ? el.textContent.trim() : "";
}

function paramOf(root, selector, name) {
  const el = root.querySelector(selector);
  return el ? new URL(el.getAttribute("href"), location.href).searchParams.get(name) : null;
}

function readCard(card, tanggal) {
  const id = paramOf(card, SEL.editLink, "id");
  const jam = textOf(card, ".mg-kartu__jam").split(/[–-]/).map((s) => s.trim());
  const jumlah = textOf(card, "small").match(/(\d+)\s*kegiatan/i);
  if (!id || !tanggal || jam.length !== 2 || !jumlah) {
    throw new Error("Struktur kartu laporan tidak dikenali. Antrean lama tidak diubah.");
  }
  return {
    id: Number(id),
    tanggal,
    jamMulai: jam[0],
    jamSelesai: jam[1],
    rencanaAksi: textOf(card, "strong"),
    uraian: textOf(card, "p"),        // paragraf tidak ada bila uraian kosong
    jumlahKegiatan: Number(jumlah[1])
  };
}

function scrape() {
  const items = [];
  document.querySelectorAll(SEL.day).forEach((day) => {
    const tanggal = paramOf(day, SEL.dateLink, "tanggal");
    day.querySelectorAll(SEL.card).forEach((card) => items.push(readCard(card, tanggal)));
  });
  return items;
}

async function handleScrape() {
  if (isLoggedOut()) return LOGGED_OUT;
  if (!document.querySelector(SEL.list)) {
    return { status: "ERROR", message: "Daftar laporan tidak ditemukan. Buka halaman Laporan Harian lalu coba lagi." };
  }
  const items = scrape();
  if (items.length === 0) {
    return { status: "ERROR", message: "Tidak ada laporan pada minggu ini. Antrean lama tidak diubah." };
  }
  await chrome.storage.local.set({ [QUEUE_KEY]: items });
  return { status: "OK", total: items.length };
}

chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
  if (!msg || msg.type !== "SCRAPE_EKIN") return false;
  (async () => {
    try {
      sendResponse(await handleScrape());
    } catch (err) {
      sendResponse({ status: "ERROR", message: (err && err.message) || "Terjadi kesalahan saat membaca halaman." });
    }
  })();
  return true; // respons dikirim secara asinkron
});
```

## 6. `popup.js`

ID `btnScrape` dan `status` perlu disamakan dengan `popup.html`. Bila pesan memakai `action` alih-alih `type`, samakan di kedua berkas.

```js
const DISCONNECTED = "Koneksi ke halaman terputus atau halaman sedang memuat ulang/logout. Periksa tab ekin-candra.vercel.app lalu coba lagi.";

const btn = document.getElementById("btnScrape");
const statusEl = document.getElementById("status");

function show(text, color) {
  statusEl.textContent = text;
  statusEl.style.color = color;
}

function handleResponse(res) {
  if (res.status === "OK") {
    show(`Tersimpan ${res.total} item.`, "#1b7f3b");
  } else if (res.status === "LOGGED_OUT") {
    show(res.message || "Sesi logout. Silakan login ulang.", "#9a6700");
  } else {
    show(res.message || "Terjadi kesalahan saat membaca halaman.", "#b3261e");
  }
}

btn.addEventListener("click", () => {
  btn.disabled = true;
  show("Membaca halaman...", "#444");

  chrome.tabs.query({ active: true, currentWindow: true }, ([tab]) => {
    if (!tab || !(tab.url || "").startsWith("https://ekin-candra.vercel.app/")) {
      btn.disabled = false;
      show("Buka tab ekin-candra.vercel.app terlebih dahulu.", "#9a6700");
      return;
    }
    chrome.tabs.sendMessage(tab.id, { type: "SCRAPE_EKIN" }, (res) => {
      const error = chrome.runtime.lastError; // wajib dibaca sebelum respons
      btn.disabled = false;
      if (error || !res) {
        show(DISCONNECTED, "#b3261e");
        return;
      }
      handleResponse(res);
    });
  });
});
```

## 7. Yang perlu dikonfirmasi

1. **Berkas ekstensi lama** (`manifest.json`, `popup.html`, `popup.js`, `content-ekin.js`, skrip BKN): dibutuhkan untuk menyamakan kunci penyimpanan, bentuk data antrean, ID elemen, dan nama pesan. Nama di rancangan ini adalah asumsi.
2. **Kolom `hasil`**: bila form BKN membutuhkannya, ambil lewat `get_laporan.php?id=` (JSON, status 403 bila sesi habis) atau tampilkan di kartu.
3. **Cakupan data**: rancangan ini membaca satu minggu yang sedang tampil.

## 8. Skenario uji

Setelah memuat ulang ekstensi di `chrome://extensions`, muat ulang juga tab ekin agar skrip baru terpasang.

| No | Kondisi | Hasil yang diharapkan |
|---|---|---|
| 1 | Login, minggu berisi laporan | `Tersimpan N item.`, N sama dengan ringkasan halaman |
| 2 | Logout, di `login.php` | Peringatan login, antrean tetap |
| 3 | Mode daftar (`login.php?mode=daftar`) | Peringatan login |
| 4 | Login, minggu kosong | Pesan tidak ada laporan, antrean tetap |
| 5 | Login, di `profil.php` | Pesan buka Laporan Harian, bukan logout |
| 6 | Tab tidak dimuat ulang setelah ekstensi di-reload | Pesan koneksi terputus |
| 7 | Tab situs lain | Diminta membuka tab ekin |
