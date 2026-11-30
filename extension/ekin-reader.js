// Membaca laporan dari halaman E-Kin yang sudah online (laporan_harian.php), tanpa perlu endpoint tambahan.
// getPage(alamatRelatif) harus mengembalikan { status, url, html } dan memakai sesi login pengguna.
(() => {
  const HARI = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
  const BERSAMAAN = 6;
  const UMUR_CACHE = 6 * 60 * 60 * 1000; // tautan Drive diingat 6 jam; "Reset antrean" menghapusnya
  const LOGGED_OUT_MESSAGE =
    "Halaman dalam posisi logout atau belum login. Silakan login terlebih dahulu di ekin-candra.vercel.app.";

  // Selektor mengikuti app/Pages/laporan_harian.php, login.php, dan pdf_preview_panel.php.
  const SEL = {
    login: ".auth-wrapper, #googleForm, form[action^='login.php']",
    list: ".mg-minggu",
    day: "section.mg-hari",
    dayLink: "a[href^='cetak_laporan_harian.php?tanggal=']",
    card: "article.mg-kartu",
    edit: "a[href^='edit_laporan.php?id=']",
    drive: "[data-drive-send]"
  };

  const pad = (n) => String(n).padStart(2, "0");
  const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const parseDate = (text) => new Date(`${text}T00:00:00`);
  const text = (root, selector) => {
    const el = root.querySelector(selector);
    return el ? el.textContent.trim() : "";
  };
  const param = (root, selector, name) => {
    const el = root.querySelector(selector);
    return el ? new URLSearchParams(el.getAttribute("href").split("?")[1]).get(name) : null;
  };

  function mondayOf(dateText) {
    const d = parseDate(dateText);
    d.setDate(d.getDate() - ((d.getDay() + 6) % 7));
    return iso(d);
  }

  async function fetchDocument(getPage, path) {
    const res = await getPage(path);
    const doc = new DOMParser().parseFromString(res.html || "", "text/html");
    if (res.status === 403 || /login/i.test(res.url || "") || doc.querySelector(SEL.login)) {
      const err = new Error(LOGGED_OUT_MESSAGE);
      err.loggedOut = true;
      throw err;
    }
    if (res.status !== 200) throw new Error(`E-Kin tidak dapat dibaca (HTTP ${res.status}).`);
    return doc;
  }

  function readCard(card, tanggal) {
    const id = Number(param(card, SEL.edit, "id"));
    const jam = text(card, ".mg-kartu__jam").split(/[–-]/).map((s) => s.trim());
    if (!id || !tanggal || jam.length !== 2) {
      throw new Error("Struktur kartu laporan E-Kin tidak dikenali. Antrean lama tidak diubah.");
    }
    return {
      id,
      tanggal,
      jam_mulai: jam[0],
      jam_selesai: jam[1],
      rencana_aksi: text(card, "strong"),
      uraian_kegiatan: text(card, "p"),
      sudah: card.getAttribute("data-bkn") === "sudah", // hanya ada pada versi E-Kin yang melacak status
      link_bukti: ""
    };
  }

  async function readWeek(getPage, monday) {
    const doc = await fetchDocument(getPage, `laporan_harian.php?tanggal=${monday}`);
    if (!doc.querySelector(SEL.list)) throw new Error("Daftar laporan tidak ditemukan di halaman E-Kin.");
    return Array.from(doc.querySelectorAll(SEL.day)).flatMap((day) => {
      const tanggal = param(day, SEL.dayLink, "tanggal");
      return Array.from(day.querySelectorAll(SEL.card), (card) => readCard(card, tanggal));
    });
  }

  // Menjalankan beberapa permintaan sekaligus, paling banyak BERSAMAAN dalam satu waktu.
  async function mapParallel(list, worker) {
    const results = new Array(list.length);
    let next = 0;
    const run = async () => {
      while (next < list.length) {
        const index = next++;
        results[index] = await worker(list[index]);
      }
    };
    await Promise.all(Array.from({ length: Math.min(BERSAMAAN, list.length) }, run));
    return results;
  }

  // Ditampilkan popup selama pengambilan berlangsung.
  const progress = (message) => chrome.storage.local.set({ progress: { message, waktu: Date.now() } });

  // Tautan Drive hanya tampil di panel pratinjau laporan (atribut data-sent-link).
  // Aplikasi mengirim laporan ke Drive per tanggal, jadi cukup satu halaman per tanggal.
  async function sentLink(getPage, tanggal) {
    const preview = encodeURIComponent(`cetak_laporan_harian.php?tanggal=${tanggal}`);
    const doc = await fetchDocument(getPage, `laporan_harian.php?preview=${preview}`);
    const button = doc.querySelector(SEL.drive);
    return button ? button.getAttribute("data-sent-link") || "" : "";
  }

  // Tautan yang sudah ditemukan disimpan agar tidak diambil ulang. Yang kosong selalu diperiksa lagi.
  async function addDriveLinks(getPage, rows, host) {
    const { driveCache = {} } = await chrome.storage.local.get("driveCache");
    const links = new Map();
    const missing = [];
    for (const tanggal of new Set(rows.map((row) => row.tanggal))) {
      const saved = driveCache[`${host}:${tanggal}`];
      if (saved && Date.now() - saved.waktu < UMUR_CACHE) links.set(tanggal, saved.link);
      else missing.push(tanggal);
    }
    let done = 0;
    await mapParallel(missing, async (tanggal) => {
      const link = await sentLink(getPage, tanggal);
      links.set(tanggal, link);
      if (link) driveCache[`${host}:${tanggal}`] = { link, waktu: Date.now() };
      await progress(`Memeriksa link Google Drive ${++done} dari ${missing.length}...`);
    });
    await chrome.storage.local.set({ driveCache });
    rows.forEach((row) => { row.link_bukti = links.get(row.tanggal) || ""; });
  }

  // Semua laporan pada tanggal-tanggal yang diminta (diambil per minggu).
  async function readDates(getPage, dates, host) {
    const wanted = new Set(dates);
    await progress("Membaca daftar laporan E-Kin...");
    const weeks = await mapParallel([...new Set(dates.map(mondayOf))], (monday) => readWeek(getPage, monday));
    const rows = weeks.flat().filter((row) => wanted.has(row.tanggal));
    rows.sort((a, b) => `${a.tanggal} ${a.jam_mulai}`.localeCompare(`${b.tanggal} ${b.jam_mulai}`));
    await addDriveLinks(getPage, rows, host);
    return rows;
  }

  // Menyusun antrean baru; status submit dan tanda "sudah diisikan" dari antrean lama dipertahankan.
  async function saveQueue(rows, host) {
    const { bknPending = {} } = await chrome.storage.local.get("bknPending");
    const previous = new Map((await Bridge.getQueue()).map((item) => [item.itemId, item]));
    const queue = rows.map((row) => {
      const itemId = `${host}:${row.id}`;
      const waiting = bknPending[itemId]; // konfirmasi yang belum sampai ke server didahulukan
      const submitted = waiting ? waiting.sudah : row.sudah;
      const old = previous.get(itemId);
      return {
        itemId,
        host,
        laporanId: row.id,
        tanggal: row.tanggal,
        hari: HARI[parseDate(row.tanggal).getDay()],
        jamMulai: row.jam_mulai,
        jamSelesai: row.jam_selesai,
        rencanaAksi: row.rencana_aksi,
        kegiatanHarian: row.uraian_kegiatan,
        linkBukti: row.link_bukti,
        statusBkn: submitted ? "sudah" : "belum",
        disubmitPada: submitted ? (old && old.disubmitPada) || "" : "",
        terisiPada: !submitted && old ? old.terisiPada || "" : "",
        ditolak: ""
      };
    });
    queue.forEach((item) => { item.jumlahKegiatanHari = Bridge.countSameDay(queue, item); });
    await chrome.storage.local.set({ ekinQueue: queue });
    return queue;
  }

  function summarize(queue) {
    const open = queue.filter((item) => item.statusBkn !== "sudah");
    return {
      total: queue.length,
      belum: open.length,
      tanpaDrive: open.filter((item) => !Bridge.isDriveLink(item.linkBukti)).length
    };
  }

  globalThis.EkinReader = { LOGGED_OUT_MESSAGE, iso, parseDate, readDates, saveQueue, summarize };
})();
