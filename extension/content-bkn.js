// Mengisi satu laporan dari antrean ke modal Kinerja Harian E-Kinerja BKN.
// Skrip ini TIDAK PERNAH menekan tombol simpan atau kirim.

const FORM_SELECTOR = ".modal.show .modal-body form";
const BASE = "#main > div > div > div > div.modal.show > div > div > div.modal-body > form";

// Kolom yang bukan teks bebas, dikecualikan dari selektor cadangan.
const TEXT_INPUT = "input:not([type='hidden']):not([type='time']):not([type='date']):not([type='url'])" +
  ":not([type='file']):not([type='checkbox']):not([type='radio']):not(.vs__search)";

// Urutan nth-child mengikuti struktur form BKN. Bila form berubah, sesuaikan di sini.
// primary = selektor lengkap, fallback = selektor relatif terhadap form modal.
const FIELDS = [
  {
    key: "kegiatanHarian", label: "Kegiatan Harian",
    primary: [`${BASE} > div:nth-child(1) > div > input`],
    fallback: [":scope > div:nth-child(1) textarea", "textarea", TEXT_INPUT]
  },
  {
    key: "jamMulai", label: "Jam Mulai",
    primary: [`${BASE} > div.row > div:nth-child(2) > div > div > input`],
    fallback: [":scope > div.row > div:nth-child(2) input", "input[type='time']"]
  },
  {
    key: "jamSelesai", label: "Jam Selesai",
    // Elemen isian di dalam pembungkus kolom ke-3, bukan <div> pembungkusnya.
    primary: ["input", "select", "textarea"].map((t) => `${BASE} > div.row > div:nth-child(3) > div ${t}`),
    fallback: [":scope > div.row > div:nth-child(3) input", ":scope > div.row > div:nth-child(3) select"]
  },
  { key: "linkBukti", label: "Link Bukti Dukung", find: findLinkInput }
];

// Tanggal ada di kolom pertama baris waktu.
const DATE_PRIMARY = [`${BASE} > div.row > div:nth-child(1) > div > div > input`];
const DATE_FALLBACK = [":scope > div.row > div:nth-child(1) input", "input[type='date']"];
const BULAN_PANJANG = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September",
  "Oktober", "November", "Desember"];
const BULAN_AWALAN = {
  jan: 1, feb: 2, mar: 3, apr: 4, mei: 5, may: 5, jun: 6, jul: 7, agu: 8, agt: 8, ags: 8, aug: 8,
  sep: 9, okt: 10, oct: 10, nov: 11, nop: 11, des: 12, dec: 12
};

const UNIT = "Kegiatan";
// Realisasi: nama kolom resmi dulu, lalu cadangan di blok ke-5. Kolom satuan tidak boleh terpilih.
const REALISASI_SELECTORS = [
  "input[name='realisasi_activity']",
  ":scope > div:nth-child(5) input[type='number']:not(#satuan)",
  ":scope > div:nth-child(5) input:not(#satuan):not([type='hidden']):not(.vs__search)"
];

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const norm = (text) => String(text || "").replace(/\s+/g, " ").trim().toLowerCase();

// Mengembalikan elemen pertama yang cocok sesuai urutan selektor.
function queryFirst(selectors, root = document) {
  for (const selector of selectors) {
    const el = root.querySelector(selector);
    if (el) return el;
  }
  return null;
}

// Menunggu elemen muncul memakai MutationObserver. null bila waktunya habis.
function waitForElement(selector, { root = document.body, timeout = 6000, match } = {}) {
  const find = () => Array.from(root.querySelectorAll(selector)).find((el) => !match || match(el)) || null;
  return new Promise((resolve) => {
    const found = find();
    if (found) return resolve(found);
    const done = (el) => {
      observer.disconnect();
      clearTimeout(timer);
      resolve(el);
    };
    const observer = new MutationObserver(() => {
      const el = find();
      if (el) done(el);
    });
    const timer = setTimeout(() => done(null), timeout);
    observer.observe(root, { childList: true, subtree: true, attributes: true, characterData: true });
  });
}

// Setter bawaan dipakai agar Vue/React mendeteksi perubahan nilai.
function setNativeValue(el, value) {
  const proto = el.tagName === "TEXTAREA" ? HTMLTextAreaElement.prototype
    : el.tagName === "SELECT" ? HTMLSelectElement.prototype
      : HTMLInputElement.prototype;
  Object.getOwnPropertyDescriptor(proto, "value").set.call(el, value);
  el.dispatchEvent(new Event("input", { bubbles: true }));
  el.dispatchEvent(new Event("change", { bubbles: true }));
}

function mouse(el, ...types) {
  types.forEach((type) => el.dispatchEvent(new MouseEvent(type, { bubbles: true, cancelable: true, button: 0 })));
}

// Tombol pembuka form: dicari di kartu hari yang terpilih lebih dulu, lalu di seluruh halaman.
function findOpenButton() {
  const cards = [
    ".kh-daftar .kh-daftar-grid section.kh-hari--hari-ini.kh-hari--terpilih",
    ".kh-daftar-grid section.kh-hari.kh-hari--terpilih"
  ];
  const isOpener = (btn) => {
    const label = norm(`${btn.textContent} ${btn.title} ${btn.getAttribute("aria-label") || ""}`);
    return !btn.disabled && /tambah|buat|input/.test(label) && !/simpan|kirim|ajukan|hapus|batal/.test(label) &&
      !btn.closest("form");
  };
  const card = queryFirst(cards);
  for (const root of [card, document]) {
    const btn = root && Array.from(root.querySelectorAll("button, a.btn, [role='button']")).find(isOpener);
    if (btn) return btn;
  }
  return null;
}

async function openForm() {
  const form = document.querySelector(FORM_SELECTOR);
  if (form) return form;
  if (!document.querySelector(".modal.show")) {
    const btn = findOpenButton();
    if (!btn) return null;
    btn.click();
  }
  return waitForElement(FORM_SELECTOR);
}

// Memilih opsi pada vue-select. true hanya bila pilihan benar-benar terpasang.
async function pickOption(container, text) {
  const wanted = norm(text);
  const toggle = container && queryFirst([".vs__dropdown-toggle"], container);
  if (!wanted || !toggle) return false;

  mouse(toggle, "mousedown", "mouseup", "click");
  const search = queryFirst([".vs__selected-options input", "input.vs__search"], container);
  if (!search) return false;
  search.focus();
  setNativeValue(search, text);

  // Cocok persis didahulukan; cocok sebagian hanya dipakai bila hasilnya tepat satu.
  const findOption = () => {
    const options = Array.from(document.querySelectorAll(".vs__dropdown-menu .vs__dropdown-option"));
    const exact = options.find((o) => norm(o.textContent) === wanted);
    if (exact) return exact;
    const partial = options.filter((o) => norm(o.textContent).includes(wanted));
    return partial.length === 1 ? partial[0] : null;
  };
  await waitForElement(".vs__dropdown-menu .vs__dropdown-option", { timeout: 4000, match: () => !!findOption() });

  const option = findOption();
  if (!option) {
    setNativeValue(search, "");
    search.blur();
    return false;
  }
  const chosen = norm(option.textContent);
  mouse(option, "mousedown", "mouseup", "click");
  await sleep(200);
  const selected = container.querySelector(".vs__selected");
  search.blur();
  return !!selected && norm(selected.textContent).includes(chosen);
}

// Rencana Aksi adalah vue-select pertama di form (cadangan: #vs1__combobox).
function pickRencanaAksi(form, text) {
  const toggle = queryFirst([".vs__dropdown-toggle"], form) || document.querySelector("#vs1__combobox");
  return pickOption(toggle && (toggle.closest(".v-select") || toggle.parentElement), text);
}

const dua = (n) => String(n).padStart(2, "0");
const AWALAN_HARI = /^[a-z']+,\s*/i;

// Teks tanggal pada form menjadi "YYYY-MM-DD"; "" bila tidak dikenali. Angka diawali hari (kebiasaan Indonesia).
function parseFormDate(text) {
  const value = String(text || "").trim().replace(AWALAN_HARI, "");
  let m = value.match(/^(\d{4})[-/](\d{1,2})[-/](\d{1,2})/);
  if (m) return `${m[1]}-${dua(m[2])}-${dua(m[3])}`;
  m = value.match(/^(\d{1,2})([-/.])(\d{1,2})\2(\d{4})$/);
  if (m) {
    const monthFirst = Number(m[3]) > 12;
    return `${m[4]}-${dua(monthFirst ? m[1] : m[3])}-${dua(monthFirst ? m[3] : m[1])}`;
  }
  m = value.match(/(\d{1,2})[\s-]+([a-z]{3,})[\s-]+(\d{4})/i);
  const month = m && BULAN_AWALAN[m[2].slice(0, 3).toLowerCase()];
  return month ? `${m[3]}-${dua(month)}-${dua(m[1])}` : "";
}

// Menulis tanggal dengan bentuk yang sama dengan isi (atau placeholder) kolomnya; "" bila bentuknya tidak diketahui.
function formatLike(iso, input) {
  if (input.type === "date") return iso;
  const [year, month, day] = iso.split("-");
  const sample = input.value.trim() || input.placeholder.trim();
  const prefix = (sample.match(AWALAN_HARI) || [""])[0];
  const weekday = prefix
    ? `${new Date(`${iso}T00:00:00`).toLocaleDateString("id-ID", { weekday: prefix.trim().length > 4 ? "long" : "short" })}, `
    : "";
  const body = sample.slice(prefix.length);
  if (/^(\d{4}|yyyy)[-/]/i.test(body)) return weekday + [year, month, day].join(body.includes("/") ? "/" : "-");
  const numeric = body.match(/^(\d{1,2}|dd|mm)([-/.])(\d{1,2}|dd|mm)\2(\d{4}|yyyy)$/i);
  if (numeric) {
    const monthFirst = /^mm$/i.test(numeric[1]) || Number(numeric[3]) > 12;
    return weekday + (monthFirst ? [month, day, year] : [day, month, year]).join(numeric[2]);
  }
  const words = body.match(/^\d{1,2}(\s+|-)([a-z]{3,})(?:\s+|-)\d{4}$/i);
  if (!words) return "";
  const name = BULAN_PANJANG[Number(month) - 1];
  return `${weekday}${Number(day)}${words[1]}${words[2].length > 3 ? name : name.slice(0, 3)}${words[1]}${year}`;
}

function findDateInput() {
  const form = document.querySelector(FORM_SELECTOR);
  if (!form) return null;
  const found = queryFirst(DATE_PRIMARY);
  return found && form.contains(found) ? found : queryFirst(DATE_FALLBACK, form);
}

// Cuplikan susunan kolom tanggal (tag dan class) untuk penelusuran masalah.
function describeField(input) {
  const wrap = input.parentElement && input.parentElement.parentElement || input;
  return wrap.outerHTML.replace(/\s(data-v-[\w-]+)(="")?/g, "").slice(0, 600);
}

// Memastikan form memakai tanggal laporan. Mengembalikan "" bila sudah benar, atau alasan kegagalannya.
async function ensureDate(iso) {
  const input = findDateInput();
  if (!input) return "Kolom tanggal pada form BKN tidak ditemukan.";
  if (parseFormDate(input.value) === iso) return "";

  const text = formatLike(iso, input);
  if (text && !input.disabled && !input.readOnly) {
    input.focus();
    setNativeValue(input, text);
    input.blur();
    await sleep(500); // pemilih tanggal dapat mengembalikan nilai lama
  }
  const current = findDateInput();
  if (current && parseFormDate(current.value) === iso) return "";
  return `Tanggal form BKN ("${current ? current.value : ""}") tidak dapat disamakan dengan ${iso}. ` +
    `Pilih tanggal ${iso} di form sebelum menyimpan.\n` +
    `Info kolom: type=${input.type}, readonly=${input.readOnly}, placeholder="${input.placeholder}"\n` +
    `Susunan: ${describeField(current || input)}`;
}

// Sel kalender bulanan untuk tanggal itu; hanya bila judul kalender menunjukkan bulan dan tahun yang sama.
function findCalendarCell(iso) {
  const [year, month, day] = iso.split("-").map(Number);
  const wrap = document.querySelector(".kh-kal-wrap");
  const title = wrap && wrap.querySelector(".vuecal__title");
  const name = norm(BULAN_PANJANG[month - 1]);
  if (!title || !norm(title.textContent).includes(name) || !title.textContent.includes(String(year))) return null;
  return Array.from(wrap.querySelectorAll(".vuecal__cell:not(.vuecal__cell--out-of-scope)")).find((cell) => {
    const label = cell.querySelector(".vuecal__cell-date") || cell;
    return Number((label.textContent.match(/\d{1,2}/) || [])[0]) === day;
  }) || null;
}

// Elemen di halaman yang memilih tanggal: tombol daftar "belum Anda isi", lalu sel kalender.
function findDateTarget(iso) {
  const chip = globalThis.BknDaftar && BknDaftar.findChip(iso);
  if (chip) return chip;
  const cell = findCalendarCell(iso);
  return cell && (cell.querySelector(".vuecal__cell-content") || cell);
}

// Menutup form lewat tombol tutup/batal. Tidak pernah menekan tombol simpan atau kirim.
async function closeForm() {
  const modal = document.querySelector(".modal.show");
  if (!modal) return true;
  const close = modal.querySelector(
    ".btn-close, .modal-header .close, [data-bs-dismiss='modal'], [data-dismiss='modal'], button[aria-label='Close']"
  ) || Array.from(modal.querySelectorAll("button")).find((btn) => /^(batal|tutup|×)/.test(norm(btn.textContent)));
  if (!close) return false;
  close.click();
  for (let i = 0; i < 30 && document.querySelector(".modal.show"); i++) await sleep(100);
  return !document.querySelector(".modal.show");
}

// Memilih tanggal item di BKN. Form yang terbuka untuk tanggal lain ditutup agar dibuka ulang dengan tanggal ini.
async function openDate(iso) {
  const input = findDateInput();
  if (input && parseFormDate(input.value) === iso) return;
  if (!findDateTarget(iso)) return;
  if (!await closeForm()) return;
  const target = findDateTarget(iso);
  if (!target) return;
  mouse(target, "mousedown", "mouseup", "click");
  await sleep(800);
}

// Satuan realisasi harus "Kegiatan". true bila sudah sesuai setelah diperiksa atau diisi.
async function ensureSatuan() {
  const el = document.querySelector(".modal.show #satuan") || document.querySelector("#satuan");
  if (!el) return false;
  const wanted = norm(UNIT);
  const control = el.matches("input, select, textarea") ? el : el.querySelector("input, select, textarea");

  if (control && control.tagName === "SELECT") {
    const selected = control.options[control.selectedIndex];
    if (selected && norm(selected.textContent) === wanted) return true;
    const option = Array.from(control.options).find((o) => norm(o.textContent) === wanted);
    if (!option || control.disabled) return false;
    setNativeValue(control, option.value);
    return control.value === option.value;
  }
  if (control && control.classList.contains("vs__search")) {
    const box = control.closest(".v-select") || el;
    const current = box.querySelector(".vs__selected");
    if (current && norm(current.textContent) === wanted) return true;
    return pickOption(box, UNIT);
  }
  if (control) {
    if (norm(control.value) === wanted) return true;
    if (control.disabled || control.readOnly) return false;
    setNativeValue(control, UNIT);
    return norm(control.value) === wanted;
  }
  if (norm(el.textContent) === wanted) return true;
  // Elemen berisi komponen lain tidak ditimpa agar struktur form tidak rusak.
  if (el.children.length) return false;
  el.textContent = UNIT;
  el.dispatchEvent(new Event("input", { bubbles: true }));
  el.dispatchEvent(new Event("change", { bubbles: true }));
  return true;
}

// Satuan sudah "Kegiatan"? Dipakai untuk memeriksa ulang tanpa mengubah apa pun.
function satuanOk() {
  const el = document.querySelector(".modal.show #satuan") || document.querySelector("#satuan");
  if (!el) return false;
  const control = el.matches("input, select, textarea") ? el : el.querySelector("input, select, textarea");
  let shown = el.textContent;
  if (control && control.tagName === "SELECT") shown = (control.options[control.selectedIndex] || {}).textContent;
  else if (control && control.classList.contains("vs__search")) {
    shown = ((control.closest(".v-select") || el).querySelector(".vs__selected") || {}).textContent;
  } else if (control) shown = control.value;
  return norm(shown) === norm(UNIT);
}

const currentForm = () => document.querySelector(FORM_SELECTOR);

// Hanya kolom teks bebas yang boleh menerima link (bukan angka, tanggal, satuan, atau vue-select).
function isLinkCandidate(el) {
  return el.matches("input, textarea") && el.id !== "satuan" && !el.matches(".vs__search, .mx-input") &&
    !["number", "time", "date", "checkbox", "radio", "hidden", "file", "submit", "button"].includes(el.type);
}

function findLinkInput(form) {
  const words = /link|tautan|url|bukti|dukung|drive|evidence/i;
  const inputs = Array.from(form.querySelectorAll("input, textarea")).filter(isLinkCandidate);
  const byAttribute = inputs.find((el) => el.type === "url") ||
    inputs.find((el) => words.test(`${el.name} ${el.id}`)) ||
    inputs.find((el) => words.test(el.placeholder));
  if (byAttribute) return byAttribute;
  // Kolom di dekat label yang menyebut bukti dukung atau link.
  for (const label of form.querySelectorAll("label, legend")) {
    if (!/bukti|dukung|tautan|link/i.test(label.textContent)) continue;
    for (let box = label.parentElement; box && box !== form; box = box.parentElement) {
      const found = Array.from(box.querySelectorAll("input, textarea")).find(isLinkCandidate);
      if (found) return found;
    }
  }
  return Array.from(form.querySelectorAll(":scope > div:nth-child(6) input")).find(isLinkCandidate) || null;
}

function findField(field) {
  const form = currentForm();
  if (!form) return null;
  if (field.find) return field.find(form);
  const found = queryFirst(field.primary);
  return found && form.contains(found) ? found : queryFirst(field.fallback, form);
}

// Satu kolom yang berupa input biasa. check = nilai benar-benar ada di form; reason = penyebab bila gagal.
function inputStep(label, value, find) {
  return {
    label,
    check: () => {
      const el = find();
      // Kolom jam dapat menambahkan detik ("07:30:00").
      return !!value && !!el && (el.value === value || el.value === `${value}:00`);
    },
    apply: () => {
      const el = find();
      if (value && el && !el.disabled && !el.readOnly) setNativeValue(el, value);
    },
    reason: () => {
      const el = find();
      if (!value) return "datanya kosong di E-Kin";
      if (!el) return "kolom tidak ditemukan";
      if (el.disabled || el.readOnly) return "kolom terkunci";
      return `nilai ditolak (type=${el.type})`;
    }
  };
}

function buildSteps(item, count) {
  const wanted = norm(item.rencanaAksi);
  const planSelected = () => {
    const form = currentForm();
    const selected = form && form.querySelector(".v-select .vs__selected");
    return !!wanted && !!selected && norm(selected.textContent).includes(wanted);
  };
  const realisasi = () => {
    const form = currentForm();
    return form && queryFirst(REALISASI_SELECTORS, form);
  };
  return [
    // Rencana Aksi lebih dulu karena pilihan ini bisa merender ulang form.
    {
      label: "Rencana Aksi", check: planSelected,
      apply: () => currentForm() && pickRencanaAksi(currentForm(), item.rencanaAksi),
      reason: () => "pilihan tidak ditemukan"
    },
    ...FIELDS.map((field) => inputStep(
      field.label,
      field.key === "kegiatanHarian" ? Bridge.kegiatanBkn(item) : item[field.key],
      () => findField(field)
    )),
    // Satuan sebelum realisasi: perubahannya bisa merender ulang kolom realisasi.
    { label: "Satuan", check: satuanOk, apply: ensureSatuan, reason: () => "satuan tidak dapat diubah" },
    inputStep("Realisasi", String(count), realisasi)
  ];
}

// Menunggu form berhenti dirender (mis. memuat ulang setelah tanggal diganti).
function waitStable(quiet = 800, max = 6000) {
  return new Promise((resolve) => {
    let timer = null;
    const done = () => {
      observer.disconnect();
      clearTimeout(timer);
      clearTimeout(limit);
      resolve();
    };
    const restart = () => {
      clearTimeout(timer);
      timer = setTimeout(done, quiet);
    };
    const observer = new MutationObserver(restart);
    observer.observe(document.body, { childList: true, subtree: true });
    const limit = setTimeout(done, max);
    restart();
  });
}

// Mengisi lalu memeriksa ulang; kolom yang terhapus oleh render ulang diisi lagi (paling banyak 3 putaran).
async function fillSteps(steps) {
  for (let round = 0; round < 3; round++) {
    const todo = steps.filter((step) => !step.check());
    if (todo.length === 0) break;
    for (const step of todo) {
      if (!step.check()) await step.apply();
    }
    await waitStable();
  }
}

// Struktur form untuk penelusuran masalah; isi kolom tidak ikut disalin.
function formStructure() {
  const modal = document.querySelector(".modal.show");
  if (!modal) return { status: "ERROR", message: "Buka form tambah di BKN terlebih dahulu." };
  const copy = modal.cloneNode(true);
  copy.querySelectorAll("input").forEach((el) => el.removeAttribute("value"));
  copy.querySelectorAll("textarea").forEach((el) => { el.textContent = ""; });
  return { status: "HTML", html: copy.outerHTML };
}

// itemId kosong = item pertama yang belum disubmit, belum diisikan, dan tidak ditolak.
async function fillNext(itemId) {
  if (!window.location.pathname.includes("/kinerja_harian/")) {
    return { status: "WRONG_PAGE", message: "Buka halaman Kinerja Harian (/kinerja_harian/) di E-Kinerja BKN terlebih dahulu." };
  }
  const queue = await Bridge.getQueue();
  if (queue.some((q) => !q.itemId)) {
    return { status: "ERROR", message: "Antrean berasal dari versi lama. Ambil ulang data dari E-Kin." };
  }
  const item = itemId ? queue.find((q) => q.itemId === itemId) : queue.find(Bridge.isPending);
  if (!item) {
    return {
      status: "EMPTY",
      total: queue.length,
      menunggu: queue.filter((q) => q.statusBkn !== "sudah" && q.terisiPada).length,
      ditolak: queue.filter((q) => q.statusBkn !== "sudah" && q.ditolak).length
    };
  }
  if (item.statusBkn === "sudah") {
    return { status: "ERROR", message: "Item ini sudah disubmit ke BKN, jadi tidak diisikan ulang." };
  }

  // Diperiksa sebelum modal disentuh: tanpa link Drive yang valid, tidak ada yang diisikan.
  if (!Bridge.isDriveLink(item.linkBukti)) {
    await Bridge.updateItem(item.itemId, { ditolak: Bridge.REJECT_MESSAGE, terisiPada: "" });
    return {
      status: "REJECTED_NO_DRIVE",
      message: Bridge.REJECT_MESSAGE,
      itemId: item.itemId,
      tanggal: item.tanggal,
      jamMulai: item.jamMulai,
      kegiatanHarian: item.kegiatanHarian
    };
  }

  await openDate(item.tanggal);
  const form = await openForm();
  if (!form) {
    return {
      status: "ERROR",
      message: `Form tidak terbuka. Pilih tanggal ${item.tanggal} di BKN, buka form tambah secara manual, lalu klik lagi.`
    };
  }

  await waitStable();
  // Tanggal disamakan paling dulu karena mengubahnya dapat memuat ulang form.
  await ensureDate(item.tanggal);
  await waitStable();

  const jumlah = Bridge.countSameDay(queue, item);
  const steps = buildSteps(item, jumlah);
  await fillSteps(steps);

  const filled = steps.filter((step) => step.check()).map((step) => step.label);
  const manualCheck = steps.filter((step) => !step.check()).map((step) => `${step.label} (${step.reason()})`);

  // Tanggal diperiksa lagi setelah semua kolom terisi.
  const dateProblem = await ensureDate(item.tanggal);
  if (filled.length === 0) {
    return {
      status: "ERROR",
      message: `Tidak ada kolom yang berhasil diisi:\n${manualCheck.join("\n")}\nPakai "Salin struktur form BKN".`
    };
  }
  // Setelah diisi, tombol OK dari pengguna dipantau untuk mencatat status submit.
  if (globalThis.BknSimpan) BknSimpan.watch(item);
  if (dateProblem) {
    // Item tidak ditandai terisi, sehingga klik berikutnya mencoba item yang sama.
    return {
      status: "ERROR",
      message: `JANGAN SIMPAN dulu. ${dateProblem}\nTerisi: ${filled.join(", ")}` +
        (manualCheck.length ? `\nIsi manual: ${manualCheck.join(", ")}` : "")
    };
  }
  filled.unshift("Tanggal");
  await Bridge.updateItem(item.itemId, { terisiPada: new Date().toISOString(), ditolak: "" });
  return {
    status: "FILLED",
    itemId: item.itemId,
    index: queue.indexOf(item),
    total: queue.length,
    tanggal: item.tanggal,
    jumlahKegiatanHari: jumlah,
    filled,
    manualCheck
  };
}

// Dipakai bkn-simpan.js untuk memeriksa form sebelum mencatat status.
globalThis.BknForm = {
  open: () => !!document.querySelector(FORM_SELECTOR),
  // Isi form yang terbuka masih milik item ini?
  matches: (item) => {
    const activity = findField(FIELDS[0]);
    const date = findDateInput();
    const shown = date ? parseFormDate(date.value) : "";
    return !!activity && norm(activity.value) === norm(Bridge.kegiatanBkn(item)) && (!shown || shown === item.tanggal);
  }
};

let busy = false; // mencegah dua pengisian berjalan bersamaan

chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
  if (msg && msg.type === "SALIN_FORM") {
    sendResponse(formStructure());
    return false;
  }
  if (!msg || msg.type !== "FILL_BKN_NEXT") return false;
  if (busy) {
    sendResponse({ status: "ERROR", message: "Pengisian sebelumnya masih berjalan." });
    return false;
  }
  busy = true;
  (async () => {
    try {
      sendResponse(await fillNext(msg.itemId));
    } catch (err) {
      sendResponse({ status: "ERROR", message: (err && err.message) || "Gagal mengisi form." });
    } finally {
      busy = false;
    }
  })();
  return true;
});

// ---- Otomasi: isi dan simpan (tombol OK) semua item yang belum disubmit, satu per satu. ----
const OK_SELECTOR = ".modal.show .modal-footer button.btn-primary";

function tombolOk() {
  const list = Array.from(document.querySelectorAll(OK_SELECTOR));
  return list.find((btn) => norm(btn.textContent) === "ok" && !btn.disabled) || null;
}

// Menunggu isian dicatat sebagai terkirim oleh bkn-simpan.js; dialog konfirmasi BKN (swal) ikut disetujui.
async function tungguTersimpan(itemId) {
  for (let i = 0; i < 80; i++) { // maksimal sekitar 20 detik
    await sleep(250);
    const konfirmasi = document.querySelector(".swal2-popup .swal2-confirm");
    if (konfirmasi && !/gagal|error|tidak (dapat|bisa|boleh|valid)|ditolak/.test(norm(document.querySelector(".swal2-popup").textContent))) {
      konfirmasi.click();
    }
    const queue = await Bridge.getQueue();
    const item = queue.find((q) => q.itemId === itemId);
    if (item && item.statusBkn === "sudah") {
      for (let j = 0; j < 20 && document.querySelector(".modal.show"); j++) await sleep(100);
      return true;
    }
  }
  return false;
}

async function fillAll() {
  let tersimpan = 0;
  let ditolak = 0;
  for (let guard = 0; guard < 400; guard++) {
    const res = await fillNext();
    if (res.status === "EMPTY") break;
    if (res.status === "REJECTED_NO_DRIVE") { ditolak++; continue; }
    if (res.status !== "FILLED") {
      return { status: "ERROR", message: `Berhenti setelah ${tersimpan} tersimpan.\n${res.message || res.status}` };
    }
    if (res.manualCheck && res.manualCheck.length) {
      return { status: "ERROR", message: `Berhenti: ${res.tanggal} perlu diisi manual (${res.manualCheck.join(", ")}). ${tersimpan} sebelumnya tersimpan.` };
    }
    const ok = tombolOk();
    if (!ok) {
      return { status: "ERROR", message: `Berhenti: tombol OK di form ${res.tanggal} tidak ditemukan. ${tersimpan} sebelumnya tersimpan.` };
    }
    ok.click();
    if (!(await tungguTersimpan(res.itemId))) {
      return { status: "ERROR", message: `Berhenti: BKN belum menerima isian ${res.tanggal}. Periksa form di layar. ${tersimpan} sebelumnya tersimpan.` };
    }
    tersimpan++;
    await sleep(800);
  }
  return { status: "ALL_DONE", message: `Selesai: ${tersimpan} laporan diisi dan disimpan` + (ditolak ? `, ${ditolak} dilewati (tanpa link Drive).` : ".") };
}

chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
  if (!msg || msg.type !== "FILL_BKN_ALL") return false;
  if (busy) {
    sendResponse({ status: "ERROR", message: "Pengisian sebelumnya masih berjalan." });
    return false;
  }
  busy = true;
  (async () => {
    try {
      sendResponse(await fillAll());
    } catch (err) {
      sendResponse({ status: "ERROR", message: (err && err.message) || "Gagal mengisi form." });
    } finally {
      busy = false;
    }
  })();
  return true;
});
