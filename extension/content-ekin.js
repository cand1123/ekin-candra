// Mengambil laporan dari tab E-Kin yang sedang dibuka, dan menyinkronkan status submit BKN.
// Pembacaan halaman ada di ekin-reader.js.

const LOGGED_OUT = { status: "LOGGED_OUT", message: EkinReader.LOGGED_OUT_MESSAGE, total: 0 };

// Selektor halaman login (app/Pages/login.php). Sesuaikan bila halamannya berubah.
const LOGIN_SELECTOR = ".auth-wrapper, #googleForm, form[action^='login.php']";
const LOGOUT_LINK = "a[href='logout.php']"; // hanya ada di layout setelah login

function fail(message) {
  return { status: "ERROR", message };
}

function isLoginPage() {
  if (/login/i.test(location.pathname + location.search)) return true;
  if (document.querySelector(LOGIN_SELECTOR)) return true;
  // profil.php juga punya input password, jadi diabaikan bila ada tombol Keluar.
  return !document.querySelector(LOGOUT_LINK) && !!document.querySelector("input[type='password']");
}

// Alamat relatif terhadap halaman aktif, jadi sama untuk Laragon (/.../public/) dan Vercel.
async function getPage(path) {
  const res = await fetch(new URL(path, location.href).href,
    { credentials: "same-origin", cache: "no-store", signal: AbortSignal.timeout(30000) });
  return { status: res.status, url: res.url, html: await res.text() };
}

// Jalur cepat: versi E-Kin terbaru (termasuk di localhost) mengirim semuanya dalam satu permintaan.
// null bila tidak tersedia, sehingga halaman Laporan Harian yang dibaca.
async function readFromEndpoint(dates) {
  const first = dates[0];
  const month = dates.length > 7;
  const query = month ? `bulan=${Number(first.slice(5, 7))}&tahun=${first.slice(0, 4)}` : `tanggal=${first}`;
  try {
    const res = await getPage(`antrean_ekin.php?${query}`);
    const body = res.status === 200 ? JSON.parse(res.html) : null;
    if (!body || !body.ok || !body.data.every((row) => row.status_bkn)) return null;
    return body.data.map((row) => ({ ...row, sudah: row.status_bkn === "sudah" }));
  } catch (e) {
    return null;
  }
}

// Rentangnya mengikuti yang tampil: dashboard = satu bulan kalender, halaman lain = satu minggu.
function shownDates() {
  const params = new URLSearchParams(location.search);
  const now = new Date();
  if (location.pathname.endsWith("dashboard.php")) {
    const month = Number(params.get("cal_bulan")) || now.getMonth() + 1;
    const year = Number(params.get("cal_tahun")) || now.getFullYear();
    const length = new Date(year, month, 0).getDate();
    return Array.from({ length }, (_, i) => EkinReader.iso(new Date(year, month - 1, i + 1)));
  }
  const selected = params.get("tanggal");
  const monday = /^\d{4}-\d{2}-\d{2}$/.test(selected || "") ? EkinReader.parseDate(selected) : now;
  monday.setDate(monday.getDate() - ((monday.getDay() + 6) % 7));
  return Array.from({ length: 7 }, (_, i) =>
    EkinReader.iso(new Date(monday.getFullYear(), monday.getMonth(), monday.getDate() + i)));
}

/* ---------- Sinkronisasi status submit ---------- */

// Memberi tahu halaman E-Kin (status-bkn.js) agar tampilannya diperbarui.
function notifyPage(detail) {
  document.dispatchEvent(new CustomEvent("ekin:bkn-sinkron", { detail: JSON.stringify(detail) }));
}

// Mengirim konfirmasi dari popup ke server. Yang gagal tetap tersimpan di ekstensi dan dicoba lagi nanti.
async function sendPending() {
  if (isLoginPage()) return;
  const { bknPending = {} } = await chrome.storage.local.get("bknPending");
  for (const [itemId, entry] of Object.entries(bknPending)) {
    if (entry.host !== location.host) continue;
    const body = new URLSearchParams({ laporan_id: entry.laporanId, sudah: entry.sudah ? "1" : "0" });
    const res = await fetch(new URL("status_bkn.php", location.href).href, {
      method: "POST",
      credentials: "same-origin",
      headers: { "X-Requested-With": "asn-bkn" },
      signal: AbortSignal.timeout(30000),
      body
    });
    const data = await res.json().catch(() => null);
    if (!data && res.status === 404) return; // aplikasi versi ini belum punya status_bkn.php
    if (!res.ok || !data || !data.ok) continue;

    // Entri hanya dihapus bila tidak diubah lagi selama pengiriman.
    const latest = (await chrome.storage.local.get("bknPending")).bknPending || {};
    if (latest[itemId] && latest[itemId].stamp === entry.stamp) {
      delete latest[itemId];
      await chrome.storage.local.set({ bknPending: latest });
      await Bridge.updateItem(itemId, { disubmitPada: data.disubmit_pada || "" });
    }
    notifyPage({ id: entry.laporanId, sudah: entry.sudah, disubmitPada: data.disubmit_pada || "" });
  }
}

let syncChain = Promise.resolve(); // satu pengiriman dalam satu waktu
function syncPending() {
  syncChain = syncChain.then(sendPending).catch((err) => console.warn("Sinkron status BKN gagal:", err));
  return syncChain;
}

// Status yang diubah lewat tombol di halaman E-Kin sudah tersimpan di server: samakan antrean.
document.addEventListener("ekin:bkn-diubah", async (event) => {
  try {
    const { id, sudah, disubmitPada } = JSON.parse(event.detail);
    const itemId = `${location.host}:${id}`;
    const { bknPending = {} } = await chrome.storage.local.get("bknPending");
    delete bknPending[itemId];
    await chrome.storage.local.set({ bknPending });
    await Bridge.updateItem(itemId, {
      statusBkn: sudah ? "sudah" : "belum",
      disubmitPada: disubmitPada || "",
      terisiPada: "",
      ditolak: ""
    });
  } catch (err) {
    console.warn("Antrean tidak dapat disamakan:", err);
  }
});

chrome.storage.onChanged.addListener((changes, area) => {
  if (area === "local" && changes.bknPending) syncPending();
});

/* ---------- Pengambilan data ---------- */

async function handleScrape() {
  if (isLoginPage()) return LOGGED_OUT;
  await syncPending();

  const dates = shownDates();
  const periode = { awal: dates[0], akhir: dates[dates.length - 1] };
  const rows = await readFromEndpoint(dates) || await EkinReader.readDates(getPage, dates, location.host);
  // Antrean lama hanya ditimpa bila ada data baru.
  if (rows.length === 0) {
    return fail(`Tidak ada laporan pada ${periode.awal} s.d. ${periode.akhir}. Antrean lama tidak diubah.`);
  }
  const queue = await EkinReader.saveQueue(rows, location.host);
  return { status: "OK", ...EkinReader.summarize(queue), periode };
}

chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
  if (!msg || msg.type !== "SCRAPE_EKIN") return false;
  (async () => {
    try {
      sendResponse(await handleScrape());
    } catch (err) {
      if (err && err.loggedOut) sendResponse(LOGGED_OUT);
      else sendResponse(fail((err && err.message) || "Terjadi kesalahan saat membaca halaman."));
    }
  })();
  return true; // respons dikirim secara asinkron
});

syncPending();
