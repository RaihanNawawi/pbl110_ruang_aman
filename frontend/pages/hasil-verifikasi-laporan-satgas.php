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
  <title>Verifikasi Berhasil Disimpan - Satgas PPKS</title>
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

    <section class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mx-auto" style="max-width: 760px;">

        <!-- Status -->
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success mb-3" style="width: 76px; height: 76px;">
                <i class="fa-solid fa-circle-check fs-1"></i>
            </div>

            <h1 class="h4 fw-bold text-dark mb-2">
                Verifikasi Berhasil Disimpan
            </h1>

            <p class="text-muted small mb-0">
                Hasil verifikasi laporan telah dicatat. Laporan dapat dilanjutkan ke proses penanganan.
            </p>
        </div>

        <!-- Ringkasan -->
        <div class="p-3 p-md-4 rounded-4 bg-light mb-4 border">
            <div class="text-muted small mb-1">
                Nomor Tiket
            </div>

            <div class="fs-5 font-monospace fw-bold text-dark mb-3">
                RA-20260928-7F3K9
            </div>

            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted small">Hasil Verifikasi</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                    Informasi Cukup
                </span>
            </div>

            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted small">Status Berikutnya</span>
                <span class="fw-semibold small text-dark">
                    Siap Ditindaklanjuti
                </span>
            </div>

            <div class="d-flex justify-content-between pt-2">
                <span class="text-muted small">Waktu Verifikasi</span>
                <span class="fw-semibold small text-dark">
                    28 September 2026, 14.30
                </span>
            </div>
        </div>

        <!-- Catatan -->
        <div class="mb-4">
            <h2 class="fs-6 fw-bold text-dark mb-2">
                Catatan Verifikasi
            </h2>

            <p class="text-muted small mb-0 lh-base">
                Informasi utama telah diperiksa. Bukti pendukung tersedia dan laporan dapat dilanjutkan ke proses penanganan sesuai prosedur yang berlaku.
            </p>
        </div>

        <!-- Informasi / Notice Box -->
        <div class="card border-0 bg-body-tertiary rounded-4 p-3 mb-4 d-flex flex-row gap-3">
            <i class="fa-solid fa-shield-halved text-secondary fs-5 mt-1"></i>
            <div class="small">
                <strong class="text-dark">Langkah Berikutnya</strong>
                <div class="mt-1 text-muted">
                    Lanjutkan penanganan sesuai prosedur Satgas PPKS. Pastikan setiap tindakan dan perubahan status terdokumentasi.
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <div class="d-flex flex-column flex-sm-row gap-2">
            <a href="?page=dashboard-satgas" class="btn btn-outline-secondary py-2 flex-fill fw-semibold">
                <i class="fa-solid fa-arrow-left me-2"></i>
                Dashboard Satgas
            </a>

            <a href="?page=detail-laporan-satgas" class="btn btn-primary py-2 flex-fill fw-semibold">
                <i class="fa-solid fa-file-lines me-2"></i>
                Detail Laporan
            </a>
        </div>

    </section>

  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>
</html>