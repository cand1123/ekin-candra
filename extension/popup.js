// Samakan dengan "version" di manifest.json setiap kali ekstensi diubah.
const VERSI = "0.6.0";
const BATAS_TUNGGU = 3 * 60 * 1000;
const EKIN_SOURCES =["https://ekin-candra.vercel.app/", "http://localhost/", "http://localhost:"];
const BKN_ORIGIN = "https://kinerja.bkn.go.id/";
const LOGIN_LOKAL = "http://localhost/asn-candra%20supa/public/login.php";
const LOGIN_ONLINE = "https://ekin-candra.vercel.app/login.php";
const COLOR = { ok: "#1b6e35", warn: "#8a5a00", error: "#a8201a", info: "#323f4b" };
// Nada tampilan (ok/warn/error/info) untuk warna pesan; gaya diatur popup.html.
const toneOf = (color) => Object.keys(COLOR).find((k) => COLOR[k] === color) || "info";
document.getElementById("versi").textContent = "v" + VERSI;

const buttons = ["btnScrape", "btnFill", "btnReset", "btnForm", "btnAuto"].map((id) => document.getElementById(id));
const [btnScrape, btnFill, btnReset, btnForm, btnAuto] = buttons;
const onlyPending = document.getElementById("hanyaBelum");
const statusEl = document.getElementById("status");
const summaryEl = document.getElementById("ringkasan");
const listEl = document.getElementById("antrean");
const step1 = document.getElementById("step1");
const step2 = document.getElementById("step2");
const btnLihat = document.getElementById("btnLihat");
const btnKembali = document.getElementById("btnKembali");
const dialogInfo = document.getElementById("dialogInfo");
const infoText = document.getElementById("isiInfo");
const judulInfo = document.getElementById("judulInfo");
let halaman = 1; // halaman popup yang sedang dibuka; diingat sampai popup dibuka lagi
const headingStep2 = document.getElementById("judulStep2");

const loginBox = document.getElementById("login");
const btnLogin = document.getElementById("btnLogin");
const btnLoginOnline = document.getElementById("btnLoginOnline");

// online = data yang gagal dibaca berasal dari E-Kin online, jadi login localhost saja tidak cukup.
function showLogin(online) {
  loginBox.hidden = false;
  btnLoginOnline.hidden = !online;
}

// Status tampil sebagai pop-up ringan di atas popup. Pesan error tetap tampil sampai diklik;
// pesan lain hilang sendiri. Klik pop-up untuk menutupnya.
let statusTimer = null;
function show(text, color = COLOR.info) {
  loginBox.hidden = true;
  clearTimeout(statusTimer);
  statusEl.textContent = text;
  statusEl.dataset.tone = toneOf(color);
  if (!text) return;
  statusEl.classList.remove("muncul");
  void statusEl.offsetWidth; // ulangi animasi masuk
  statusEl.classList.add("muncul");
  if (color !== COLOR.error) {
    statusEl.title = "Klik untuk menutup";
    statusEl.style.cursor = "pointer";
    statusTimer = setTimeout(() => show(""), color === COLOR.warn ? 8000 : 5000);
  } else {
    statusEl.title = "";
    statusEl.style.cursor = "default";
  }
}
statusEl.addEventListener("click", () => {
  if (statusEl.style.cursor === "pointer") show("");
});

function setBusy(busy) {
  buttons.forEach((btn) => { btn.disabled = busy; });
  listEl.querySelectorAll("button").forEach((btn) => { btn.disabled = busy; });
}

// textContent dipakai agar teks laporan tidak dibaca sebagai HTML.
function element(tag, text, className) {
  const el = document.createElement(tag);
  el.textContent = text;
  if (className) el.className = className;
  return el;
}

function actionButton(label, onClick, className = "") {
  const btn = element("button", label, ("kecil " + className).trim());
  btn.type = "button";
  btn.addEventListener("click", onClick);
  return btn;
}

// [kelas, teks] untuk label status satu item.
function describe(item) {
  if (item.statusBkn === "sudah") return ["sudah", "Sudah disubmit ke BKN"];
  if (item.ditolak) return ["ditolak", item.ditolak];
  if (item.terisiPada) return ["terisi", "Sudah diisikan, belum dikonfirmasi"];
  if (!Bridge.isDriveLink(item.linkBukti)) return ["ditolak", "Belum disubmit · tanpa link Google Drive"];
  return ["belum", "Belum disubmit ke BKN"];
}

function renderItem(item, isNext, waiting) {
  const li = element("li", "", [item.statusBkn === "sudah" ? "done" : "", isNext ? "next" : ""].join(" ").trim());
  const [kind, text] = describe(item);
  const actions = element("div", "", "aksi");

  if (item.statusBkn === "sudah") {
    actions.append(actionButton("Batalkan status", async () => {
      if (!(await konfirmasi("Tandai item ini belum disubmit? Item dapat terisi lagi ke BKN."))) return;
      await Bridge.markSubmitted(item, false);
      show("Item ditandai belum disubmit.", COLOR.ok);
    }, "secondary"));
  } else {
    actions.append(
      actionButton(item.terisiPada ? "Isi ulang" : "Isi ke BKN", () => fill(item.itemId)),
      actionButton("Sudah disubmit", async () => {
        if (!(await konfirmasi(`Sudah Anda simpan di BKN untuk ${item.tanggal}, ${item.jamMulai}–${item.jamSelesai}?`))) return;
        await Bridge.markSubmitted(item, true);
        show("Dicatat sudah disubmit.", COLOR.ok);
      }, "secondary")
    );
  }

  li.append(
    element("strong", `${item.hari}, ${item.tanggal}, ${item.jamMulai}–${item.jamSelesai}`),
    element("div", item.rencanaAksi || "-", "rencana"),
    element("div", item.kegiatanHarian || "-", "kegiatan"),
    element("div", waiting ? `${text} · belum terkirim ke web` : text, `label ${kind}`),
    actions
  );
  return li;
}

async function renderQueue() {
  const queue = await Bridge.getQueue();
  const { bknPending = {}, webStatus = "" } = await chrome.storage.local.get(["bknPending", "webStatus"]);
  listEl.textContent = "";
  summaryEl.textContent = "";
  summaryEl.className = "";
  step2.querySelectorAll(".catatan-web").forEach((el) => el.remove());

  // Halaman 2 hanya tersedia bila antrean berisi data.
  const onStep2 = halaman === 2 && queue.length > 0;
  step1.hidden = onStep2;
  step2.hidden = !onStep2;
  document.body.dataset.step = onStep2 ? "2" : "1";
  btnLihat.hidden = queue.length === 0;
  headingStep2.textContent = onlyPending.checked
    ? "Step 2 · Laporan Kegiatan yang Belum Disubmit"
    : "Step 2 · Semua Laporan Kegiatan";
  if (queue.length === 0) return;
  if (queue.some((item) => !item.itemId)) {
    summaryEl.textContent = "Antrean berasal dari versi lama. Ambil ulang data dari E-Kin.";
    summaryEl.className = "teks";
    return;
  }

  const done = queue.filter((item) => item.statusBkn === "sudah").length;
  const waiting = queue.filter((item) => bknPending[item.itemId]).length;
  const stat = (n, text, kind) => {
    const box = element("div", "", `stat ${kind}`);
    box.append(element("b", String(n)), element("small", text));
    return box;
  };
  summaryEl.append(stat(queue.length - done, "Belum disubmit", "belum"), stat(done, "Sudah disubmit", "sudah"));
  if (waiting) summaryEl.append(stat(waiting, "Belum terkirim ke web", "tunggu"));
  if (waiting && webStatus) summaryEl.after(element("p", webStatus, "catatan-web"));

  const next = queue.find(Bridge.isPending);
  const visible = queue.filter((item) => !onlyPending.checked || item.statusBkn !== "sudah");
  visible.forEach((item) => listEl.append(renderItem(item, item === next, !!bknPending[item.itemId])));
  if (visible.length === 0) listEl.append(element("li", "Semua item sudah disubmit ke BKN.", "kosong"));
}

// Pengganti confirm(): popup di dalam ekstensi; menghasilkan true bila OK ditekan.
function konfirmasi(text, title = "Konfirmasi") {
  const dlg = document.getElementById("dialogKonfirmasi");
  document.getElementById("judulKonfirmasi").textContent = title;
  document.getElementById("isiKonfirmasi").textContent = text;
  return new Promise((resolve) => {
    dlg.addEventListener("close", () => resolve(dlg.returnValue === "ok"), { once: true });
    dlg.returnValue = "batal";
    dlg.showModal();
  });
}

// textContent dipakai agar isi ringkasan tidak dibaca sebagai HTML.
function popUp(text, color = COLOR.info, title = "Ringkasan data") {
  show("");
  judulInfo.textContent = title;
  infoText.textContent = text;
  dialogInfo.dataset.tone = toneOf(color);
  if (!dialogInfo.open) dialogInfo.showModal();
}

// Ringkasan antrean, dipakai saat Step 2 dibuka tanpa mengambil data baru.
async function popUpSummary() {
  const queue = await Bridge.getQueue();
  if (queue.length === 0) return;
  const dates = queue.map((item) => item.tanggal).sort();
  const open = queue.filter((item) => item.statusBkn !== "sudah");
  const noDrive = open.filter((item) => !Bridge.isDriveLink(item.linkBukti)).length;
  const lines = [
    `Tersimpan ${queue.length} item (${dates[0]} s.d. ${dates[dates.length - 1]}).`,
    `Belum disubmit: ${open.length}.`
  ];
  if (noDrive) lines.push(`${noDrive} item belum punya link Google Drive dan akan ditolak.`);
  popUp(lines.join("\n"), noDrive ? COLOR.warn : COLOR.ok);
}

async function goTo(page) {
  halaman = page;
  await chrome.storage.local.set({ halaman: page });
  await renderQueue();
}

function handleResponse(res) {
  // Pengambilan data yang berhasil langsung membuka daftar laporan.
  if (res.status === "OK" || res.status === "SYNCED") {
    halaman = 2;
    chrome.storage.local.set({ halaman });
  }
  switch (res.status) {
    case "OK": {
      if (!res.periode) {
        show("Skrip di tab ini masih versi lama. Muat ulang tab (F5) lalu ambil data lagi.", COLOR.warn);
        break;
      }
      const lines = [`Tersimpan ${res.total} item (${res.periode.awal} s.d. ${res.periode.akhir}).`, `Belum disubmit: ${res.belum}.`];
      if (res.tanpaDrive) lines.push(`${res.tanpaDrive} item belum punya link Google Drive dan akan ditolak.`);
      popUp(lines.join("\n"), res.tanpaDrive ? COLOR.warn : COLOR.ok);
      break;
    }
    case "SYNCED":
      popUp(res.message, COLOR.ok);
      break;
    case "HTML":
      navigator.clipboard.writeText(res.html)
        .then(() => show("Struktur form tersalin. Tempelkan ke percakapan.", COLOR.ok))
        .catch(() => show("Gagal menyalin ke clipboard.", COLOR.error));
      break;
    case "LOGGED_OUT":
      show(res.online === false
        ? "Posisi logout atau belum login di E-Kin localhost."
        : res.message || "Sesi logout. Silakan login ulang.", COLOR.warn);
      showLogin(res.online !== false);
      break;
    case "WRONG_PAGE":
      show(res.message, COLOR.warn);
      break;
    case "MENUNGGU":
      show(res.message, COLOR.info);
      break;
    case "REJECTED_NO_DRIVE":
      // Pop-up agar penolakan tidak terlewat.
      popUp([
        res.message,
        `Item: ${res.tanggal}, ${res.jamMulai} — ${res.kegiatanHarian || "-"}`,
        "Kirim laporannya ke Google Drive di E-Kin, lalu ambil data ulang."
      ].join("\n"), COLOR.error, "Pengiriman ditolak");
      break;
    case "ALL_DONE":
      show(res.message, COLOR.ok);
      break;
    case "EMPTY": {
      if (!res.total) {
        show("Antrean kosong. Ambil data dari E-Kin dulu.", COLOR.warn);
        break;
      }
      const lines = ["Tidak ada item yang siap diisikan."];
      if (res.menunggu) lines.push(`${res.menunggu} item menunggu konfirmasi "Sudah disubmit".`);
      if (res.ditolak) lines.push(`${res.ditolak} item ditolak karena tanpa link Google Drive.`);
      show(lines.join("\n"), COLOR.warn);
      break;
    }
    case "FILLED": {
      const lines = [
        `Item ${res.index + 1} dari ${res.total} (${res.tanggal}) diisikan, realisasi ${res.jumlahKegiatanHari} Kegiatan.`,
        `Terisi: ${res.filled.join(", ") || "-"}`
      ];
      if (res.manualCheck.length) lines.push(`Isi manual: ${res.manualCheck.join(", ")}`);
      lines.push("Periksa, lalu simpan di BKN. Status dicatat otomatis setelah Anda menekan OK.");
      show(lines.join("\n"), res.manualCheck.length ? COLOR.warn : COLOR.ok);
      break;
    }
    default:
      show(res.message || "Terjadi kesalahan.", COLOR.error);
  }
}

// Mengirim pesan ke tab aktif setelah alamatnya diperiksa.
function sendToTab({ message, accept, wrong, disconnected, progress, after, batas = BATAS_TUNGGU }) {
  setBusy(true);
  show(progress);
  chrome.tabs.query({ active: true, currentWindow: true }, ([tab]) => {
    if (!tab || !accept(tab.url || "")) {
      setBusy(false);
      show(wrong, COLOR.warn);
      return;
    }
    // Popup tidak boleh menunggu tanpa akhir.
    const timer = setTimeout(() => {
      setBusy(false);
      show("Tidak ada jawaban dari halaman. Muat ulang tab (F5) lalu coba lagi.", COLOR.error);
    }, batas);
    chrome.tabs.sendMessage(tab.id, message, async (res) => {
      const error = chrome.runtime.lastError; // wajib dibaca sebelum respons
      clearTimeout(timer);
      try {
        if (error || !res) show(disconnected, COLOR.error);
        else handleResponse({ ...res, online: !(tab.url || "").startsWith("http://localhost") });
        await renderQueue();
        if (!error && res && res.status === "OK" && after) await after();
      } catch (err) {
        show(`Popup gagal memproses jawaban: ${err.message}`, COLOR.error);
      } finally {
        setBusy(false);
      }
    });
  });
}

const isBknPage = (url) => url.startsWith(BKN_ORIGIN) && new URL(url).pathname.includes("/kinerja_harian/");

// Pesan ke tab Kinerja Harian BKN.
const toBkn = (message, progress, batas) => sendToTab({
  batas,
  message,
  accept: isBknPage,
  wrong: "Buka halaman Kinerja Harian (/kinerja_harian/) di E-Kinerja BKN terlebih dahulu.",
  disconnected: "Koneksi ke halaman BKN terputus. Muat ulang tab (F5) lalu coba lagi.",
  progress
});

const fill = (itemId) => toBkn({ type: "FILL_BKN_NEXT", itemId }, "Mengisi form...");

// Di tab BKN data ditarik mengikuti kalender; di tab E-Kin mengikuti halaman yang tampil.
btnScrape.addEventListener("click", () => chrome.tabs.query({ active: true, currentWindow: true }, ([tab]) => {
  if (tab && isBknPage(tab.url || "")) {
    toBkn({ type: "SYNC_KALENDER" }, "Mencocokkan daftar BKN dengan E-Kin...");
    return;
  }
  sendToTab({
    message: { type: "SCRAPE_EKIN" },
    accept: (url) => EKIN_SOURCES.some((s) => url.startsWith(s)),
    wrong: "Buka tab Kinerja Harian BKN atau ekin-candra.vercel.app terlebih dahulu.",
    disconnected: "Koneksi ke halaman terputus atau halaman sedang memuat ulang/logout. Periksa tab ekin-candra.vercel.app, muat ulang (F5), lalu coba lagi.",
    progress: "Mengambil data...",
    after: bacaKosongBkn
  });
}));

// Setelah data E-Kin ditarik: tanggal yang masih kosong di BKN dibaca dari tab BKN yang terbuka,
// lalu antrean hanya menyisakan tanggal tersebut (yang sudah disubmit atau sudah diisikan tetap ada).
async function bacaKosongBkn() {
  const [tab] = await chrome.tabs.query({ url: BKN_ORIGIN + "*kinerja_harian*" });
  if (!tab) {
    show("Data E-Kin sudah ditarik. Buka tab Kinerja Harian BKN untuk memeriksa tanggal kosong.", COLOR.warn);
    return;
  }
  const res = await chrome.tabs.sendMessage(tab.id, { type: "BACA_KOSONG" }).catch(() => null);
  if (!res || res.status !== "OK") {
    show((res && res.message) || "Tanggal kosong di BKN tidak dapat dibaca. Muat ulang tab BKN (F5).", COLOR.warn);
    return;
  }
  const queue = await Bridge.getQueue();
  const kept = queue.filter((q) => q.statusBkn === "sudah" || q.terisiPada || res.tanggal.includes(q.tanggal));
  await chrome.storage.local.set({ ekinQueue: kept });
  show(`${res.tanggal.length} tanggal kosong di BKN ditemukan. Antrean disesuaikan dengan tanggal tersebut.`, COLOR.ok);
}

btnAuto.addEventListener("click", async () => {
  if (!(await konfirmasi("Isi dan simpan SEMUA tanggal yang belum diisi di BKN secara otomatis? Tab BKN harus tetap terbuka. Proses berhenti bila ada yang gagal."))) return;
  toBkn({ type: "FILL_BKN_ALL" }, "Mengisi dan menyimpan semua... (jangan tutup tab BKN)", 60 * 60 * 1000);
});

btnFill.addEventListener("click", () => fill());

btnForm.addEventListener("click", () => toBkn({ type: "SALIN_FORM" }, "Membaca form..."));

btnReset.addEventListener("click", async () => {
  if (!(await konfirmasi("Hapus seluruh antrean?"))) return;
  chrome.runtime.sendMessage({ type: "RESET_QUEUE" }, async (res) => {
    const error = chrome.runtime.lastError;
    if (error || !res || res.status !== "OK") {
      show("Antrean gagal direset. Coba lagi.", COLOR.error);
      return;
    }
    show("Antrean direset.", COLOR.ok);
    await goTo(1);
  });
});

btnLihat.addEventListener("click", async () => {
  await goTo(2);
  await popUpSummary();
});
btnKembali.addEventListener("click", () => goTo(1));
btnLogin.addEventListener("click", () => chrome.tabs.create({ url: LOGIN_LOKAL }));
btnLoginOnline.addEventListener("click", () => chrome.tabs.create({ url: LOGIN_ONLINE }));

onlyPending.addEventListener("change", async () => {
  await chrome.storage.local.set({ hanyaBelum: onlyPending.checked });
  await renderQueue();
});

// Tampilan mengikuti perubahan dari skrip lain (mis. sinkron status selesai).
chrome.storage.onChanged.addListener((changes, area) => {
  if (area !== "local") return;
  // Kemajuan hanya ditampilkan selama popup menunggu jawaban (tombol nonaktif).
  const step = changes.progress && changes.progress.newValue;
  if (step && btnScrape.disabled) show(step.message);
  if (changes.ekinQueue || changes.bknPending || changes.webStatus) renderQueue();
});

(async () => {
  const { hanyaBelum = true, lastSync } = await chrome.storage.local.get(["hanyaBelum", "lastSync"]);
  halaman = (await chrome.storage.local.get("halaman")).halaman || 1;
  onlyPending.checked = hanyaBelum;
  if (lastSync) {
    show(`Penarikan terakhir ${new Date(lastSync.waktu).toLocaleTimeString("id-ID")}:\n${lastSync.message}`,
      lastSync.status === "SYNCED" ? COLOR.info : COLOR.warn);
    // Penarikan otomatis selalu membaca E-Kin online.
    if (lastSync.status === "LOGGED_OUT") showLogin(true);
  }
  await renderQueue();
  if (checkVersion()) await checkLogin(lastSync);
})();

// Diperiksa saat popup dibuka. get_laporan.php tanpa ID menjawab 403 bila belum login.
async function checkLogin(lastSync) {
  const [tab] = await new Promise((resolve) => chrome.tabs.query({ active: true, currentWindow: true }, resolve));
  const online = !((tab && tab.url) || "").startsWith("http://localhost");
  const url = new URL("get_laporan.php", online ? LOGIN_ONLINE : LOGIN_LOKAL).href;
  let status;
  try {
    status = (await fetch(url, { credentials: "include", cache: "no-store", signal: AbortSignal.timeout(10000) })).status;
  } catch (err) {
    return; // tidak terhubung: tampilan dibiarkan
  }
  if (status === 403) {
    show(`Posisi logout atau belum login di E-Kin ${online ? "online" : "localhost"}.`, COLOR.warn);
    showLogin(online);
  } else if (online && status === 400 && lastSync && lastSync.status === "LOGGED_OUT") {
    // Sudah login lagi: pesan logout yang lama dibuang.
    await chrome.storage.local.remove("lastSync");
    show("");
  }
}

// Popup dibaca langsung dari folder, tetapi skrip lain baru berganti setelah ekstensi dimuat ulang.
function checkVersion() {
  const loaded = chrome.runtime.getManifest().version;
  if (loaded === VERSI) return true;
  setBusy(true);
  show(`Ekstensi yang berjalan masih versi ${loaded}, berkas terbaru ${VERSI}.\n` +
    "Muat ulang ekstensi, lalu tekan F5 pada tab E-Kin dan BKN.", COLOR.error);
  const btn = actionButton("Muat ulang ekstensi sekarang", () => chrome.runtime.reload());
  document.querySelector("main").prepend(btn);
  return false;
}
