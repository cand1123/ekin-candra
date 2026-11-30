// Otomasi: membaca daftar "hari kerja belum Anda isi" di halaman Kinerja Harian BKN,
// lalu menarik laporan E-Kin untuk tanggal-tanggal itu.
// Hanya membaca data. Pengisian form tetap lewat tombol di popup.
(() => {
  const EKIN_HOST = "ekin-candra.vercel.app";
  // Kotak peringatan BKN dan tombol per tanggal. Sesuaikan di sini bila halamannya berubah.
  const SEL = { box: ".kh-belum-isi", chip: ".chip-tanggal" };
  // Teks tombol, contoh: "Sel, 24 Nov · batas hari ini".
  const POLA = /(min|sen|sel|rab|kam|jum|sab)[a-z']*,\s*(\d{1,2})\s+([a-z]+)(?:\s+(20\d{2}))?/i;
  const HARI = ["min", "sen", "sel", "rab", "kam", "jum", "sab"];
  const BULAN = {
    jan: 0, feb: 1, mar: 2, apr: 3, mei: 4, jun: 5, jul: 6,
    agu: 7, agt: 7, ags: 7, sep: 8, okt: 9, nov: 10, nop: 10, des: 11
  };
  const JEDA_ULANG = 60 * 1000; // daftar yang sama ditarik lagi paling cepat setelah 1 menit

  // Tombol tidak menyebut tahun: dipilih tahun yang nama harinya cocok dan paling dekat dengan hari ini.
  function toDate(label) {
    const match = POLA.exec(label);
    if (!match) return null;
    const [, weekday, day, monthName, yearText] = match;
    const month = BULAN[monthName.slice(0, 3).toLowerCase()];
    if (month === undefined) return null;
    const now = new Date();
    const years = yearText ? [Number(yearText)] : [-1, 0, 1].map((n) => now.getFullYear() + n);
    const found = years
      .map((year) => new Date(year, month, Number(day)))
      .filter((d) => d.getMonth() === month && d.getDay() === HARI.indexOf(weekday.toLowerCase()))
      .sort((a, b) => Math.abs(a - now) - Math.abs(b - now))[0];
    return found ? EkinReader.iso(found) : null;
  }

  // null bila kotak peringatan tidak ada. gagal = teks tombol yang tidak dikenali.
  function readMissing() {
    const box = document.querySelector(SEL.box);
    if (!box) return null;
    const result = { tanggal: [], gagal: [], jumlah: 0 };
    result.jumlah = Number((box.textContent.match(/(\d+)\s+hari kerja belum/i) || [])[1]) || 0;
    for (const chip of box.querySelectorAll(SEL.chip)) {
      const date = toDate(chip.textContent);
      if (date) result.tanggal.push(date);
      else result.gagal.push(chip.textContent.trim());
    }
    return result;
  }

  // Dipakai content-bkn.js untuk membuka tanggal item sebelum form diisi.
  globalThis.BknDaftar = {
    findChip: (iso) => Array.from(document.querySelectorAll(`${SEL.box} ${SEL.chip}`))
      .find((chip) => toDate(chip.textContent) === iso) || null
  };

  function getPage(path) {
    return new Promise((resolve, reject) => {
      chrome.runtime.sendMessage({ type: "EKIN_PAGE", path }, (res) => {
        const error = chrome.runtime.lastError;
        if (error || !res || res.error) {
          reject(new Error((res && res.error) || "E-Kin tidak dapat dihubungi. Muat ulang tab BKN."));
        } else resolve(res);
      });
    });
  }

  // Tanggal yang baru sebagian diproses tetap dipertahankan walau sudah hilang dari daftar BKN.
  async function unfinishedDates() {
    const queue = await Bridge.getQueue();
    const started = new Set(queue.filter((q) => q.terisiPada || q.statusBkn === "sudah").map((q) => q.tanggal));
    return queue.filter((q) => q.statusBkn !== "sudah" && started.has(q.tanggal)).map((q) => q.tanggal);
  }

  async function pull(missing) {
    const dates = [...new Set([...missing.tanggal, ...await unfinishedDates()])].sort();
    const warnings = [];
    if (missing.gagal.length) warnings.push(`Tanggal tidak dikenali: ${missing.gagal.join("; ")}`);
    if (missing.jumlah > missing.tanggal.length + missing.gagal.length) {
      warnings.push(`BKN menyebut ${missing.jumlah} hari, yang terbaca ${missing.tanggal.length}.`);
    }

    const rows = await EkinReader.readDates(getPage, dates, EKIN_HOST);
    if (rows.length === 0) {
      const lines = [`Belum ada laporan di E-Kin untuk: ${dates.join(", ")}`, ...warnings];
      return { status: "SYNCED", message: lines.join("\n") };
    }
    const queue = await EkinReader.saveQueue(rows, EKIN_HOST);
    const { belum, tanpaDrive } = EkinReader.summarize(queue);
    const found = new Set(queue.map((q) => q.tanggal));
    const lines = [`${belum} kegiatan siap diproses dari ${found.size} tanggal:\n${[...found].join(", ")}`];
    const absent = dates.filter((d) => !found.has(d));
    if (absent.length) lines.push(`Belum ada laporan di E-Kin: ${absent.join(", ")}`);
    if (tanpaDrive) lines.push(`${tanpaDrive} kegiatan belum punya link Google Drive.`);
    return { status: "SYNCED", message: [...lines, ...warnings].join("\n") };
  }

  let running = null;
  let lastSignature = "";
  let lastRun = 0;

  // null = daftar sama dan baru saja ditarik.
  async function sync(force) {
    // Perubahan daftar saat penarikan berjalan diproses setelahnya.
    if (running) return running.then(() => sync(force));
    if (!location.pathname.includes("/kinerja_harian/")) {
      return { status: "WRONG_PAGE", message: "Buka halaman Kinerja Harian (/kinerja_harian/) di E-Kinerja BKN." };
    }
    const missing = readMissing();
    if (!missing || missing.tanggal.length === 0) {
      const message = missing && missing.gagal.length
        ? `Tanggal pada daftar BKN tidak dikenali: ${missing.gagal.join("; ")}`
        : "Daftar \"hari kerja belum Anda isi\" tidak ada di halaman ini. Antrean tidak diubah.";
      return { status: "ERROR", message };
    }
    const signature = JSON.stringify(missing);
    if (!force && signature === lastSignature && Date.now() - lastRun < JEDA_ULANG) return null;
    lastSignature = signature;
    lastRun = Date.now();

    running = pull(missing)
      .catch((err) => ({ status: err.loggedOut ? "LOGGED_OUT" : "ERROR", message: err.message }))
      .then(async (result) => {
        await chrome.storage.local.set({ lastSync: { ...result, waktu: Date.now() } });
        return result;
      })
      .finally(() => { running = null; });
    return running;
  }

  async function autoSync() {
    const { otomatis = true } = await chrome.storage.local.get("otomatis");
    if (!otomatis || !location.pathname.includes("/kinerja_harian/") || !readMissing()) return;
    await sync(false); // hasilnya tampil di popup
  }

  const runAuto = () => autoSync().catch((err) => console.warn("Otomasi E-Kin gagal:", err));

  // Daftar dimuat dan berubah tanpa muat ulang halaman: pantau perubahannya.
  let timer = null;
  let seen = "";
  const schedule = () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      const current = location.pathname + JSON.stringify(readMissing());
      if (current === seen) return;
      seen = current;
      runAuto();
    }, 1500);
  };
  new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true, characterData: true });
  document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "visible") runAuto();
  });
  schedule();

  chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
    if (!msg || msg.type !== "SYNC_KALENDER") return false;
    sync(true).then(sendResponse, (err) => sendResponse({ status: "ERROR", message: err.message }));
    return true;
  });
})();
