<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Admin', '../../?page=login-admin');
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Pengguna - Admin RuangAman</title>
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
    <nav class="nav nav-pills gap-2 mb-4" aria-label="Navigasi Admin">
        <a class="nav-link text-secondary bg-white shadow-sm" href="?page=dashboard-admin">
            <i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>
            Dashboard
        </a>
        <a class="nav-link active shadow-sm" href="?page=pengguna-admin" aria-current="page">
            <i class="fa-solid fa-users me-1" aria-hidden="true"></i>
            Manajemen Pengguna
        </a>
    </nav>

    <!-- Heading -->
    <section class="mb-4">
        <a href="?page=pengguna-admin" class="small text-secondary text-decoration-none d-inline-block mb-3">
            <i class="fa-solid fa-arrow-left me-1"></i>
            Kembali ke Daftar Pengguna
        </a>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">
                    Detail Pengguna
                </h1>
                <p class="text-muted mb-0">
                    Informasi akun dan hak akses pengguna RuangAman.
                </p>
            </div>

            <a href="?page=form-pengguna-admin" class="btn btn-primary px-3">
                <i class="fa-solid fa-pen me-2"></i>
                Edit Pengguna
            </a>
        </div>
    </section>

    <div class="row g-3">

        <!-- Profile -->
        <div class="col-12 col-lg-4">

            <section class="card border-0 shadow-sm rounded-4 p-3 text-center mb-3">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2 fw-bold fs-5" style="width: 64px; height: 64px;">
                    SR
                </div>

                <h2 class="fs-5 fw-bold text-dark mb-1">
                    Siti Rahma
                </h2>

                <p class="text-muted small mb-2">
                    siti.rahma@polibatam.ac.id
                </p>

                <div class="d-flex justify-content-center gap-2 flex-wrap mb-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill">
                        <i class="fa-solid fa-shield-halved me-1"></i>
                        Satgas PPKS
                    </span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                        <i class="fa-solid fa-circle-check me-1"></i>
                        Akun Aktif
                    </span>
                </div>

                <hr class="my-3 text-secondary opacity-25">

                <div class="row g-2 text-start">
                    <div class="col-6">
                        <div class="text-muted small">ID Pengguna</div>
                        <div class="fw-semibold small font-monospace text-dark">USR-00021</div>
                    </div>

                    <div class="col-6">
                        <div class="text-muted small">NIP / Identitas</div>
                        <div class="fw-semibold small text-dark">1987654321</div>
                    </div>

                    <div class="col-12 mt-2">
                        <div class="text-muted small">Bergabung Sejak</div>
                        <div class="fw-semibold small text-dark">20 September 2026</div>
                    </div>
                </div>
            </section>

            <!-- Account Actions -->
            <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
                <h2 class="fs-6 fw-bold text-dark mb-3">
                    Tindakan Akun
                </h2>

                <div class="d-grid gap-2">
                    <button type="button"
                            class="btn btn-outline-danger"
                            data-bs-toggle="modal"
                            data-bs-target="#modalNonaktifkan">
                        <i class="fa-solid fa-user-slash me-2"></i>
                        Nonaktifkan Akun
                    </button>
                </div>

                <p class="text-muted small mt-2 mb-0" style="font-size: 0.775rem;">
                    Nonaktifkan akun sesuai prosedur pengelolaan akses.
                </p>
            </section>

        </div>

        <!-- Information & Permissions -->
        <div class="col-12 col-lg-8">

            <!-- User Information -->
            <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-3">
                <h2 class="fs-5 fw-bold text-dark mb-3">
                    Informasi Pengguna
                </h2>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">Nama Lengkap</div>
                        <div class="fw-semibold small text-dark">Siti Rahma</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">Email</div>
                        <div class="fw-semibold small text-dark text-break">
                            siti.rahma@polibatam.ac.id
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">Peran</div>
                        <div class="fw-semibold small text-dark">Satgas PPKS</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">Status Akun</div>
                        <div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                                Aktif
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Permissions -->
            <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-3">
                <h2 class="fs-5 fw-bold text-dark mb-1">
                    Ringkasan Hak Akses
                </h2>

                <p class="text-muted small mb-3">
                    Hak akses yang diasosiasikan dengan peran Satgas PPKS.
                </p>

                <div class="d-flex flex-column gap-3">

                    <!-- Permission 1 -->
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border">
                        <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 40px; height: 40px; min-width: 40px;">
                            <i class="fa-solid fa-file-lines"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small text-dark">Melihat Laporan</div>
                            <div class="text-muted extra-small" style="font-size: 0.775rem;">
                                Mengakses laporan yang ditugaskan kepada Satgas.
                            </div>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                            Diizinkan
                        </span>
                    </div>

                    <!-- Permission 2 -->
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border">
                        <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 40px; height: 40px; min-width: 40px;">
                            <i class="fa-solid fa-clipboard-check"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small text-dark">Verifikasi Laporan</div>
                            <div class="text-muted extra-small" style="font-size: 0.775rem;">
                                Memeriksa kelengkapan informasi dan bukti.
                            </div>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                            Diizinkan
                        </span>
                    </div>

                    <!-- Permission 3 -->
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border">
                        <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 40px; height: 40px; min-width: 40px;">
                            <i class="fa-solid fa-comments"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small text-dark">Chat & Tindak Lanjut</div>
                            <div class="text-muted extra-small" style="font-size: 0.775rem;">
                                Berkomunikasi dengan pelapor untuk kebutuhan tindak lanjut laporan.
                            </div>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                            Diizinkan
                        </span>
                    </div>

                    <!-- Permission 4 -->
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border">
                        <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 40px; height: 40px; min-width: 40px;">
                            <i class="fa-solid fa-chart-column"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small text-dark">Rekapitulasi & Statistik</div>
                            <div class="text-muted extra-small" style="font-size: 0.775rem;">
                                Rekapitulasi dan statistik kasus hanya tersedia untuk Admin.
                            </div>
                        </div>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 rounded-pill">
                            Tidak diizinkan
                        </span>
                    </div>

                </div>

                <div class="card border-0 bg-body-tertiary rounded-4 p-3 mt-4 d-flex flex-row gap-3">
                    <i class="fa-solid fa-circle-info text-secondary fs-5 mt-1"></i>
                    <div class="small">
                        <strong class="text-dark">Informasi Hak Akses</strong>
                        <div class="mt-1 text-muted">
                            Ringkasan ini merupakan representasi hak akses berdasarkan peran. Penerapan akses sebenarnya harus divalidasi oleh backend pada setiap permintaan ke sistem.
                        </div>
                    </div>
                </div>
            </section>

            <!-- Activity -->
            <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
                <h2 class="fs-5 fw-bold text-dark mb-3">
                    Aktivitas Akun
                </h2>

                <div class="d-flex flex-column gap-3">
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border">
                        <div class="bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 40px; height: 40px; min-width: 40px;">
                            <i class="fa-solid fa-right-to-bracket"></i>
                        </div>
                        <div>
                            <div class="fw-semibold small text-dark">Login Terakhir</div>
                            <div class="text-muted extra-small" style="font-size: 0.775rem;">
                                28 September 2026, 14.20 WIB
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border">
                        <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 40px; height: 40px; min-width: 40px;">
                            <i class="fa-solid fa-user-plus"></i>
                        </div>
                        <div>
                            <div class="fw-semibold small text-dark">Akun Dibuat</div>
                            <div class="text-muted extra-small" style="font-size: 0.775rem;">
                                20 September 2026
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </div>

    </div>

  </main>

  <!-- Modal Konfirmasi Nonaktifkan Akun -->
  <div class="modal fade"
       id="modalNonaktifkan"
       tabindex="-1"
       aria-labelledby="modalNonaktifkanLabel"
       aria-hidden="true">

      <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content rounded-4 border-0 shadow">

              <div class="modal-header border-bottom">
                  <h2 class="modal-title fs-5 text-dark fw-bold" id="modalNonaktifkanLabel">
                      Nonaktifkan Akun?
                  </h2>
                  <button type="button"
                          class="btn-close"
                          data-bs-dismiss="modal"
                          aria-label="Tutup"></button>
              </div>

              <div class="modal-body p-4">
                  <p class="mb-0 text-dark">
                      Apakah Anda yakin ingin menonaktifkan akun <strong>Siti Rahma</strong>?
                  </p>
                  <p class="text-secondary small mt-2 mb-0">
                      Pengguna tidak dapat mengakses sistem setelah penonaktifan berhasil diterapkan.
                  </p>
              </div>

              <div class="modal-footer border-top bg-light rounded-bottom-4">
                  <button type="button"
                          class="btn btn-outline-secondary px-3"
                          data-bs-dismiss="modal">
                      Batal
                  </button>
                  <button type="button"
                          class="btn btn-danger px-3"
                          data-bs-dismiss="modal">
                      <i class="fa-solid fa-user-slash me-2"></i>
                      Nonaktifkan
                  </button>
              </div>

          </div>
      </div>

  </div>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>
</html>