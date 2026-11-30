// Mencatat "sudah disubmit" secara otomatis ketika pengguna menekan OK dan BKN menerima isian.
// Skrip ini hanya mengamati klik pengguna; tidak pernah menekan tombol apa pun.
(() => {
  const DIALOG = ".modal.show, .swal2-popup, [role='alertdialog']";
  const BATAS = 15000; // lama menunggu jawaban BKN setelah OK
  const BERLAKU = 30 * 60 * 1000; // isian yang menunggu disimpan kedaluwarsa setelah 30 menit
  const POLA = {
    tolak: /batal|tutup|cancel|close|×/,
    simpan: /^(ok|ya)$|simpan|kirim|ajukan|submit/,
    gagal: /gagal|error|kesalahan|tidak (dapat|bisa|boleh|valid)|ditolak|wajib|harus|bentrok|melebihi|duplik|sudah ada/,
    sukses: /berhasil|sukses|success|tersimpan|terkirim/,
    tanya: /\?|apakah|yakin/,
    hapus: /hapus|batalkan|keluar/
  };

  const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
  const norm = (text) => String(text || "").replace(/\s+/g, " ").trim().toLowerCase();

  let awaiting = null; // { item, diajukan, waktu } untuk isian terakhir
  let checking = false;

  const isDataForm = (box) => !!box && !!box.querySelector("form");
  function otherDialogText(except) {
    return Array.from(document.querySelectorAll(DIALOG))
      .filter((box) => box !== except && !isDataForm(box))
      .map((box) => norm(box.textContent)).join(" ");
  }

  async function record() {
    const { item } = awaiting;
    awaiting = null;
    await Bridge.markSubmitted(item, true);
  }

  // Berhasil bila BKN menampilkan pesan sukses, atau form tertutup tanpa pesan gagal.
  async function watchOutcome(clicked) {
    if (checking) return;
    checking = true;
    try {
      let closedSince = 0;
      for (const end = Date.now() + BATAS; Date.now() < end && awaiting;) {
        await sleep(250);
        const text = otherDialogText(clicked);
        if (text && !POLA.tanya.test(text)) {
          if (POLA.gagal.test(text)) {
            awaiting.diajukan = false;
            return;
          }
          if (POLA.sukses.test(text)) return await record();
        }
        if (BknForm.open() || (text && POLA.tanya.test(text))) closedSince = 0;
        else if (!closedSince) closedSince = Date.now();
        else if (Date.now() - closedSince > 2000) return await record();
      }
    } finally {
      checking = false;
    }
  }

  function onClick(event) {
    const button = event.target.closest && event.target.closest("button, .btn, [role='button']");
    if (!button || !awaiting) return;
    if (Date.now() - awaiting.waktu > BERLAKU) {
      awaiting = null;
      return;
    }
    const label = norm(button.textContent);
    const box = button.closest(".modal, .swal2-popup, [role='dialog'], [role='alertdialog']");

    // Tombol di dalam form isian.
    if (isDataForm(box)) {
      if (button.matches(".btn-close, .close, [data-dismiss='modal'], [data-bs-dismiss='modal']") || POLA.tolak.test(label)) {
        awaiting = null; // form dibatalkan
      } else if (POLA.simpan.test(label) && !button.closest(".mx-datepicker-main, .v-select")) {
        if (!BknForm.matches(awaiting.item)) {
          awaiting = null; // form sudah diisi hal lain
          return;
        }
        awaiting.diajukan = true;
        if (label === "ok") watchOutcome(box);
      }
      return;
    }

    // Tombol OK pada dialog konfirmasi atau pemberitahuan.
    if (label !== "ok" || !box || !(awaiting.diajukan || BknForm.matches(awaiting.item))) return;
    const text = norm(box.textContent);
    if (POLA.hapus.test(text)) return;
    if (POLA.tanya.test(text)) watchOutcome(box);
    else if (POLA.gagal.test(text)) awaiting.diajukan = false;
    else if (POLA.sukses.test(text)) record();
  }

  document.addEventListener("click", onClick, true); // sebelum BKN menutup dialognya

  globalThis.BknSimpan = {
    watch: (item) => { awaiting = { item, diajukan: false, waktu: Date.now() }; }
  };
})();
