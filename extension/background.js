// Menyiapkan antrean saat ekstensi dipasang dan melayani permintaan reset.
// bknPending (konfirmasi yang belum terkirim ke E-Kin) sengaja tidak ikut direset.
const EMPTY_STATE = { ekinQueue: [], driveCache: {} };

chrome.runtime.onInstalled.addListener(async () => {
  // onInstalled juga terpanggil saat ekstensi dimuat ulang: antrean yang sudah ada dipertahankan.
  const saved = await chrome.storage.local.get(Object.keys(EMPTY_STATE));
  await chrome.storage.local.set({ ...EMPTY_STATE, ...saved });
  await chrome.storage.local.remove("currentIndex"); // dipakai versi lama
});

const EKIN_BASE = "https://ekin-candra.vercel.app/";

// Mengirim status submit ke web E-Kin tanpa perlu membuka tabnya. Yang gagal tetap tersimpan.
const EKIN_HOST = new URL(EKIN_BASE).host;

async function sendStatus() {
  const { bknPending = {} } = await chrome.storage.local.get("bknPending");
  for (const [itemId, entry] of Object.entries(bknPending)) {
    if (entry.host !== EKIN_HOST) continue; // localhost dikirim oleh content-ekin.js
    const res = await fetch(`${EKIN_BASE}status_bkn.php`, {
      method: "POST",
      credentials: "include",
      headers: { "X-Requested-With": "asn-bkn" },
      body: new URLSearchParams({ laporan_id: entry.laporanId, sudah: entry.sudah ? "1" : "0" }),
      signal: AbortSignal.timeout(30000)
    });
    const data = await res.json().catch(() => null);
    if (!data && res.status === 404) {
      await chrome.storage.local.set({ webStatus: "Web E-Kin belum bisa menerima status (versi terbaru belum di-deploy)." });
      return;
    }
    if (!res.ok || !data || !data.ok) {
      await chrome.storage.local.set({ webStatus: (data && data.error) || `Status gagal dikirim ke web (HTTP ${res.status}).` });
      continue;
    }
    // Entri hanya dihapus bila tidak diubah lagi selama pengiriman.
    const latest = (await chrome.storage.local.get("bknPending")).bknPending || {};
    if (latest[itemId] && latest[itemId].stamp === entry.stamp) {
      delete latest[itemId];
      await chrome.storage.local.set({ bknPending: latest });
    }
    await chrome.storage.local.set({ webStatus: "" });
  }
}

let sending = Promise.resolve(); // satu pengiriman dalam satu waktu
function queueStatus() {
  sending = sending.then(sendStatus)
    .catch((err) => chrome.storage.local.set({ webStatus: `Status gagal dikirim ke web: ${err.message}` }));
  return sending;
}

chrome.storage.onChanged.addListener((changes, area) => {
  // Hanya bila ada konfirmasi baru, bukan saat entri dihapus setelah terkirim.
  if (area !== "local" || !changes.bknPending) return;
  const before = changes.bknPending.oldValue || {};
  const added = Object.entries(changes.bknPending.newValue || {})
    .some(([id, entry]) => !before[id] || before[id].stamp !== entry.stamp);
  if (added) queueStatus();
});
chrome.runtime.onStartup.addListener(queueStatus);

// Skrip di halaman BKN tidak boleh membaca situs lain, jadi halaman E-Kin diambil dari sini.
// Sesi login yang sama dipakai, dan hanya laporan_harian.php yang boleh dibaca.
chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
  if (!msg || msg.type !== "EKIN_PAGE") return false;
  if (!String(msg.path).startsWith("laporan_harian.php?")) {
    sendResponse({ error: "Alamat tidak diizinkan." });
    return false;
  }
  queueStatus(); // sekalian mengirim ulang status yang tertunda
  fetch(EKIN_BASE + msg.path, { credentials: "include", cache: "no-store", signal: AbortSignal.timeout(30000) })
    .then(async (res) => sendResponse({ status: res.status, url: res.url, html: await res.text() }))
    .catch((err) => sendResponse({ error: `E-Kin tidak dapat dihubungi: ${err.message}` }));
  return true;
});

chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
  if (!msg || msg.type !== "RESET_QUEUE") return false;
  chrome.storage.local.set(EMPTY_STATE)
    .then(() => sendResponse({ status: "OK" }))
    .catch((err) => sendResponse({ status: "ERROR", message: err.message }));
  return true;
});
