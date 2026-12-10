<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Satgas', '../../?page=login-satgas');
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Percakapan - Satgas PPKS</title>
  <script
    type="module"
    src="frontend/js/layout.js"
  ></script>
</head>

<body class="bg-light">

  <!-- Navbar reusable -->
  <div id="app-navbar"></div>

  <!-- Main Content -->
  <main class="container py-4">

    <!-- Role Navigation -->
    <nav class="nav nav-pills gap-2 mb-4" aria-label="Navigasi Satgas PPKS">
        <a class="nav-link text-secondary bg-white shadow-sm" href="?page=dashboard-satgas">
            <i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>
            Dashboard
        </a>
    </nav>

    <!-- Page Heading -->
    <section class="mb-4">
        <a href="?page=dashboard-satgas#daftar-kasus" class="small text-secondary text-decoration-none d-inline-block mb-3">
            <i class="fa-solid fa-arrow-left me-1"></i>
            Kembali ke Dashboard Satgas
        </a>

        <h1 class="h3 fw-bold text-dark mb-1">
            Detail Percakapan
        </h1>

        <p class="text-muted mb-0">
            Komunikasi tindak lanjut antara Satgas PPKS dan Pelapor.
        </p>
    </section>

    <div class="row g-4">

        <!-- Chat Area -->
        <div class="col-12 col-lg-8">

            <section class="card border-0 shadow-sm rounded-4 h-100">

                <!-- Chat Header -->
                <div class="card-header bg-white border-bottom p-3 d-flex align-items-center gap-3 rounded-top-4">
                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; min-width: 45px;">
                        <i class="fa-solid fa-user"></i>
                    </div>

                    <div class="flex-grow-1">
                        <h2 class="h6 fw-bold mb-0 text-dark" id="chat-ticket-heading">
                            Pelapor
                        </h2>
                        <small class="text-muted" id="chat-ticket-number">
                            Nomor Tiket: RA-20260928-7F3K9
                        </small>
                    </div>

                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill" id="chat-header-status">
                        Dalam Penanganan
                    </span>
                </div>

                <!-- Message History -->
                <div class="card-body p-4 overflow-auto" style="max-height: 450px;" id="chat-history" aria-live="polite">
                    <div class="text-center my-3">
                        <span class="badge bg-secondary-subtle text-secondary px-3 py-1 rounded-pill small" id="chat-date">28 September 2026</span>
                    </div>
                </div>

                <!-- Message Composer -->
                <div class="card-footer bg-white border-top p-3 rounded-bottom-4">
                    <form action="#" method="post">

                        <div class="mb-3">
                            <label for="pesan" class="form-label small fw-semibold">
                                Tulis Pesan
                            </label>
                            <textarea
                                class="form-control rounded-3 border-0 bg-light"
                                id="pesan"
                                name="pesan"
                                rows="3"
                                maxlength="2000"
                                placeholder="Ketik pesan tindak lanjut..."
                                required
                            ></textarea>
                        </div>

                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                            <div>
                                <label for="lampiran" class="btn btn-outline-secondary btn-sm mb-0">
                                    <i class="fa-solid fa-paperclip me-1"></i>
                                    Lampirkan File
                                </label>
                                <input
                                    type="file"
                                    class="d-none"
                                    id="lampiran"
                                    name="lampiran"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                >
                                <div class="form-text">
                                    JPG, PNG, atau PDF.
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fa-solid fa-paper-plane me-2"></i>
                                Kirim Pesan
                            </button>
                        </div>

                    </form>
                </div>

            </section>

        </div>

        <!-- Case Information -->
        <div class="col-12 col-lg-4">

            <!-- Report Summary -->
            <section class="card border-0 shadow-sm rounded-4 p-3 mb-4">
                <h2 class="fs-6 fw-bold mb-3 text-dark">
                    Informasi Laporan
                </h2>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Nomor Tiket</div>
                    <div class="fw-semibold text-primary font-monospace" id="case-ticket-number">
                        RA-20260928-7F3K9
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Kategori Kasus</div>
                    <div class="small fw-semibold" id="case-category">
                        Verbal
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Status Penanganan</div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill" id="case-status">
                        Dalam Penanganan
                    </span>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Petugas</div>
                    <div class="small fw-semibold">
                        Siti Rahma
                    </div>
                    <div class="text-muted small">
                        Satgas PPKS
                    </div>
                </div>

                <a href="?page=detail-laporan-satgas" class="btn btn-outline-primary btn-sm w-100">
                    <i class="fa-solid fa-file-lines me-1"></i>
                    Lihat Detail Laporan
                </a>
            </section>

            <!-- Status Updates -->
            <section class="card border-0 shadow-sm rounded-4 p-3 mb-4">
                <h2 class="fs-6 fw-bold mb-3 text-dark">
                    Pembaruan Penanganan
                </h2>

                <div class="d-flex gap-3 mb-3">
                    <div class="text-primary">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <div class="small fw-semibold">Laporan Diterima</div>
                        <div class="text-muted small">28 September 2026</div>
                    </div>
                </div>

                <div class="d-flex gap-3 mb-3">
                    <div class="text-primary">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <div class="small fw-semibold">Verifikasi Selesai</div>
                        <div class="text-muted small">28 September 2026</div>
                    </div>
                </div>

                <div class="d-flex gap-3">
                    <div class="text-primary">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div>
                        <div class="small fw-semibold">Dalam Penanganan</div>
                        <div class="text-muted small">Sedang berlangsung</div>
                    </div>
                </div>
            </section>

            <!-- Privacy -->
            <div class="card border-0 bg-body-tertiary rounded-4 p-3 d-flex flex-row gap-3">
                <i class="fa-solid fa-shield-halved text-secondary fs-5 mt-1"></i>
                <div class="small">
                    <strong class="text-dark">Privasi Percakapan</strong>
                    <div class="mt-1 text-muted">
                        Jangan membagikan informasi laporan kepada pihak yang tidak berwenang. Gunakan percakapan ini hanya untuk kepentingan tindak lanjut.
                    </div>
                </div>
            </div>

        </div>

    </div>

  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
  <script>
    const conversations = {
      "RA-20260928-7F3K9": {
        category: "Verbal", status: "Dalam Penanganan", date: "28 September 2026",
        badge: "bg-success-subtle text-success border-success-subtle",
        messages: [
          ["Satgas PPKS", "Selamat siang. Kami sedang menindaklanjuti laporan Anda. Untuk membantu proses pemeriksaan, apakah Anda bersedia memberikan informasi tambahan mengenai waktu kejadian?", "10.30", false],
          ["Anda · Pelapor", "Selamat siang. Kejadian tersebut berlangsung sekitar pukul 09.00 ketika kegiatan perkuliahan berlangsung.", "11.05", true],
          ["Satgas PPKS", "Terima kasih atas informasinya. Apabila terdapat informasi tambahan atau dokumen pendukung yang relevan, Anda dapat mengirimkannya melalui percakapan ini.", "11.20", false],
          ["Anda · Pelapor", "Baik, saya akan mengirimkan informasi tambahan yang diperlukan.", "11.35", true]
        ]
      },
      "RA-20260927-9Q2M4": {
        category: "Nonverbal", status: "Menunggu Informasi", date: "27 September 2026",
        badge: "bg-warning-subtle text-warning-emphasis border-warning-subtle",
        messages: [
          ["Satgas PPKS", "Mohon bantuannya untuk melengkapi informasi terkait waktu kejadian.", "10.40", false],
          ["Anda · Pelapor", "Kejadian berlangsung sekitar waktu istirahat siang.", "11.15", true]
        ]
      },
      "RA-20260926-1A8Q7": {
        category: "Cyberbullying", status: "Dalam Penanganan", date: "26 September 2026",
        badge: "bg-success-subtle text-success border-success-subtle",
        messages: [
          ["Satgas PPKS", "Laporan Anda sedang ditindaklanjuti. Kami akan mengabari Anda jika ada perkembangan.", "10.20", false],
          ["Anda · Pelapor", "Terima kasih atas pembaruan informasi yang telah diberikan.", "Kemarin", true]
        ]
      },
      "RA-20260925-5BC21": {
        category: "Verbal", status: "Selesai", date: "25 September 2026",
        badge: "bg-secondary-subtle text-secondary border-secondary-subtle",
        messages: [
          ["Satgas PPKS", "Penanganan laporan telah selesai. Terima kasih atas kerja sama Anda.", "14.10", false],
          ["Anda · Pelapor", "Baik, terima kasih atas informasi yang diberikan.", "14.30", true]
        ]
      }
    };
    const ticket = new URLSearchParams(location.search).get("ticket");
    const conversation = conversations[ticket];

    if (conversation) {
      document.getElementById("chat-ticket-number").textContent = `Nomor Tiket: ${ticket}`;
      document.getElementById("case-ticket-number").textContent = ticket;
      document.getElementById("case-category").textContent = conversation.category;
      ["case-status", "chat-header-status"].forEach((id) => {
        const status = document.getElementById(id);
        status.textContent = conversation.status;
        status.className = `badge border px-3 py-2 rounded-pill ${conversation.badge}`;
      });
      document.getElementById("chat-date").textContent = conversation.date;
      const history = document.getElementById("chat-history");
      conversation.messages.forEach(([sender, text, time, sent]) => {
        const message = document.createElement("div");
        message.className = sent ? "mb-3 d-flex flex-column align-items-end" : "mb-3";
        const author = document.createElement("div");
        author.className = "small text-muted mb-1";
        author.textContent = sender;
        const bubble = document.createElement("div");
        bubble.className = `p-3 ${sent ? "bg-primary text-white" : "bg-light text-dark"} rounded-4 shadow-sm w-75`;
        bubble.textContent = text;
        const timestamp = document.createElement("div");
        timestamp.className = "small text-muted mt-1";
        timestamp.textContent = `${time} · ${sent ? "Terkirim" : "Satgas PPKS"}`;
        message.append(author, bubble, timestamp);
        history.append(message);
      });
      history.scrollTop = history.scrollHeight;
    }
  </script>
</body>
</html>