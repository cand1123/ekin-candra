// Aturan yang dipakai bersama oleh content-ekin.js, content-bkn.js, dan popup.js.
(() => {
  const REJECT_MESSAGE = "Pengiriman ditolak: item belum memiliki link Google Drive yang valid.";
  const DRIVE_HOSTS = ["drive.google.com", "docs.google.com"];

  // Hanya https, host Google Drive/Docs persis, dan ada alamat berkas/folder (bukan halaman depan).
  function isDriveLink(link) {
    try {
      const url = new URL(String(link || "").trim());
      return url.protocol === "https:" && DRIVE_HOSTS.includes(url.hostname) && url.pathname.length > 1;
    } catch (e) {
      return false;
    }
  }

  // Item yang boleh diambil tombol "Isi data berikutnya".
  const isPending = (item) => item.statusBkn !== "sudah" && !item.terisiPada && !item.ditolak;

  // Banyaknya item antrean pada tanggal yang sama, termasuk yang sudah disubmit.
  const countSameDay = (queue, item) => Math.max(1, queue.filter((q) => q.tanggal === item.tanggal).length);

  // Teks Kegiatan Harian yang diisikan ke BKN: hanya uraian kegiatan, tanpa tanggal dan jam
  // (tanggal dan jam sudah punya kolom sendiri di form BKN).
  function kegiatanBkn(item) {
    return String(item.kegiatanHarian || "").trim();
  }

  async function getQueue() {
    const { ekinQueue = [] } = await chrome.storage.local.get("ekinQueue");
    return ekinQueue;
  }

  // Antrean dibaca ulang sebelum ditulis agar perubahan dari skrip lain tidak tertimpa.
  async function updateItem(itemId, patch) {
    const queue = await getQueue();
    await chrome.storage.local.set({
      ekinQueue: queue.map((item) => (item.itemId === itemId ? { ...item, ...patch } : item))
    });
  }

  // Konfirmasi dari popup. bknPending dikirim ke server oleh content-ekin.js di tab E-Kin.
  async function markSubmitted(item, submitted) {
    const { bknPending = {} } = await chrome.storage.local.get("bknPending");
    bknPending[item.itemId] = { host: item.host, laporanId: item.laporanId, sudah: submitted, stamp: Date.now() };
    await chrome.storage.local.set({ bknPending });
    await updateItem(item.itemId, {
      statusBkn: submitted ? "sudah" : "belum",
      disubmitPada: submitted ? new Date().toISOString() : "",
      terisiPada: "",
      ditolak: ""
    });
  }

  globalThis.Bridge = { REJECT_MESSAGE, isDriveLink, isPending, countSameDay, kegiatanBkn, getQueue, updateItem, markSubmitted };
})();
