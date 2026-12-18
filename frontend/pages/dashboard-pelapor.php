<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Pelapor', '../../?page=login');
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Pelapor | RuangAman</title>
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
    />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    />
    <link rel="stylesheet" href="frontend/css/style.css" />
  </head>

  <body>
    <nav class="navbar navbar-expand-lg sticky-top">
      <div class="container">
        <a
          class="navbar-brand d-flex align-items-center gap-2"
          href="?page=beranda"
        >
          <img
            class="brand-logo"
            src="frontend/images/ruang_aman_logo.jpeg"
            alt="Logo RuangAman"
            width="40"
            height="42"
          />
          <span>
            <span class="brand-name d-block">RuangAman</span>
            <span class="brand-subtitle d-block"
              >by Politeknik Negeri Batam</span
            >
          </span>
        </a>

        <div class="d-flex align-items-center gap-2 ms-auto order-0 order-lg-2">
          <button
            class="btn btn-link link-secondary position-relative p-2"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#notifikasiPelapor"
            aria-controls="notifikasiPelapor"
            aria-label="Buka 3 notifikasi"
          >
            <i class="fa-regular fa-bell fs-5" aria-hidden="true"></i>
            <span
              class="position-absolute top-0 end-0 translate-middle badge rounded-pill text-bg-danger"
              >3</span
            >
          </button>
          <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarPelaporMenu"
            aria-controls="navbarPelaporMenu"
            aria-expanded="false"
            aria-label="Buka menu"
          >
            <span class="navbar-toggler-icon"></span>
          </button>
        </div>

        <div
          class="collapse navbar-collapse order-1 order-lg-1"
          id="navbarPelaporMenu"
        >
          <ul class="navbar-nav ms-auto">
            <li class="nav-item">
              <a class="nav-link" href="?page=beranda">Beranda</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="?page=edukasi">Edukasi</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="?page=kontak-darurat">Kontak</a>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <div
      class="offcanvas offcanvas-end"
      tabindex="-1"
      id="notifikasiPelapor"
      aria-labelledby="judulNotifikasiPelapor"
    >
      <div class="offcanvas-header border-bottom py-3">
        <div>
          <h2
            class="offcanvas-title h5 fw-semibold mb-1"
            id="judulNotifikasiPelapor"
          >
            Notifikasi
          </h2>
          <p class="small text-body-secondary mb-0">
            Pembaruan laporan dan pesan dari petugas
          </p>
        </div>

        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="offcanvas"
          aria-label="Tutup"
        ></button>
      </div>

      <div class="offcanvas-body p-0">
        <div class="list-group list-group-flush">
          <!-- Notifikasi pesan baru -->
          <a
            href="?page=detail-laporan"
            class="list-group-item list-group-item-action border-bottom p-3"
          >
            <div class="d-flex gap-3">
              <div
                class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                style="width: 40px; height: 40px"
              >
                <i class="fa-regular fa-message fs-5" aria-hidden="true"></i>
              </div>

              <div class="flex-grow-1 min-w-0">
                <div
                  class="d-flex justify-content-between align-items-start gap-2 mb-1"
                >
                  <span class="small fw-semibold">Pesan dari Satgas</span>
                  <time
                    class="small text-body-secondary text-nowrap"
                    datetime="2026-10-24"
                  >
                    24 Okt
                  </time>
                </div>

                <p class="small text-body-secondary mb-1">
                  Petugas mengirim tindak lanjut untuk laporan
                  RA-20261018-4K7P2.
                </p>

                <span class="small text-primary fw-medium">
                  Baca pesan
                  <i
                    class="fa-solid fa-arrow-right ms-1"
                    aria-hidden="true"
                  ></i>
                </span>
              </div>

              <span
                class="rounded-circle bg-primary flex-shrink-0 mt-1"
                style="width: 8px; height: 8px"
                aria-label="Belum dibaca"
                title="Belum dibaca"
              ></span>
            </div>
          </a>

          <!-- Notifikasi perubahan status -->
          <a
            href="?page=detail-laporan"
            class="list-group-item list-group-item-action border-bottom p-3"
          >
            <div class="d-flex gap-3">
              <div
                class="rounded-3 bg-warning-subtle text-warning-emphasis d-flex align-items-center justify-content-center flex-shrink-0"
                style="width: 40px; height: 40px"
              >
                <i
                  class="fa-solid fa-arrows-rotate fs-5"
                  aria-hidden="true"
                ></i>
              </div>

              <div class="flex-grow-1">
                <div
                  class="d-flex justify-content-between align-items-start gap-2 mb-1"
                >
                  <span class="small fw-semibold">Status diperbarui</span>
                  <time
                    class="small text-body-secondary text-nowrap"
                    datetime="2026-10-22"
                  >
                    22 Okt
                  </time>
                </div>

                <p class="small text-body-secondary mb-0">
                  Laporan RA-20261012-8M3Q1 sedang dalam penanganan oleh Satgas.
                </p>
              </div>
            </div>
          </a>

          <!-- Notifikasi laporan selesai -->
          <a
            href="?page=detail-laporan"
            class="list-group-item list-group-item-action p-3"
          >
            <div class="d-flex gap-3">
              <div
                class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center flex-shrink-0"
                style="width: 40px; height: 40px"
              >
                <i class="fa-solid fa-check fs-5" aria-hidden="true"></i>
              </div>

              <div class="flex-grow-1">
                <div
                  class="d-flex justify-content-between align-items-start gap-2 mb-1"
                >
                  <span class="small fw-semibold">Laporan selesai</span>
                  <time
                    class="small text-body-secondary text-nowrap"
                    datetime="2026-10-10"
                  >
                    10 Okt
                  </time>
                </div>

                <p class="small text-body-secondary mb-0">
                  Penanganan laporan RA-20260928-7F3K9 telah selesai. Lihat
                  riwayat status laporan.
                </p>
              </div>
            </div>
          </a>
        </div>
      </div>
    </div>

    <main class="container py-4">
      <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
          <section
            class="card border-0 shadow-sm mb-4"
            aria-labelledby="profil-pelapor"
          >
            <div class="card-body p-3 p-md-4">
              <h2 class="h4 fw-bold mb-3" id="profil-pelapor">
                Profil Pelapor
              </h2>
              <dl class="row g-3 mb-0 small">
                <div class="col-12 col-md-5">
                  <dt class="text-body-secondary fw-normal mb-1">Email</dt>
                  <dd class="mb-0 fw-semibold text-break">
                    pelapor@example.com
                    <span
                      class="badge rounded-pill bg-success-subtle text-success-emphasis ms-1"
                    >
                      <i
                        class="fa-solid fa-circle-check me-1"
                        aria-hidden="true"
                      ></i
                      >Terverifikasi
                    </span>
                  </dd>
                </div>
                <div class="col-6 col-md-3">
                  <dt class="text-body-secondary fw-normal mb-1">NIM</dt>
                  <dd class="mb-0 fw-semibold">1234567890</dd>
                </div>
                <div class="col-6 col-md-4">
                  <dt class="text-body-secondary fw-normal mb-1">
                    Terdaftar sejak
                  </dt>
                  <dd class="mb-0 fw-semibold">12 September 2026</dd>
                </div>
              </dl>
            </div>
          </section>
          <section class="row g-3 mb-4" aria-label="Ringkasan laporan">
            <div class="col-6 col-md-4">
              <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                  <div class="small text-body-secondary">Total Laporan</div>
                  <div class="fs-3 fw-bold">3</div>
                </div>
              </div>
            </div>
            <div class="col-6 col-md-4">
              <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                  <div class="small text-body-secondary">Dalam Proses</div>
                  <div class="fs-3 fw-bold text-primary">2</div>
                </div>
              </div>
            </div>
            <div class="col-12 col-md-4">
              <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                  <div class="small text-body-secondary">Selesai</div>
                  <div class="fs-3 fw-bold text-success">1</div>
                </div>
              </div>
            </div>
          </section>

          <section aria-labelledby="daftar-laporan">
            <div
              class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-3 mb-3"
            >
              <div class="flex-grow-1">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                  <h2 class="h5 fw-bold mb-0" id="daftar-laporan">
                    Laporan Saya
                  </h2>
                </div>
                <p class="small text-body-secondary mb-0">
                  Pilih laporan untuk melihat Detail dan riwayat penanganannya.
                </p>
              </div>
              <div class="d-grid d-sm-flex">
                <a href="?page=report-form" class="btn btn-primary flex-shrink-0">
                  <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Buat
                  Laporan
                </a>
              </div>
            </div>

            <div class="d-flex flex-column gap-3">
              <a
                href="?page=detail-laporan"
                class="card border-0 shadow-sm text-decoration-none"
              >
                <div class="card-body p-3 p-md-4">
                  <div
                    class="d-flex justify-content-between align-items-start gap-3"
                  >
                    <div class="flex-grow-1">
                      <h3 class="h6 font-monospace fw-bold text-primary mb-1">
                        RA-20261018-4K7P2
                      </h3>
                      <div class="small text-body-secondary">
                        Verbal · 18 Oktober 2026 · Ruang Kelas
                      </div>
                    </div>
                    <span
                      class="badge rounded-pill text-bg-warning flex-shrink-0"
                      >Dalam Verifikasi</span
                    >
                  </div>
                  <div
                    class="d-flex justify-content-between align-items-center border-top mt-3 pt-3"
                  >
                    <span class="small text-body-secondary"
                      >Diperbarui 18 Oktober 2026</span
                    >
                    <span class="small fw-semibold text-primary"
                      >Lihat Detail
                      <i
                        class="fa-solid fa-arrow-right ms-1"
                        aria-hidden="true"
                      ></i
                    ></span>
                  </div>
                </div>
              </a>

              <a
                href="?page=detail-laporan"
                class="card border-0 shadow-sm text-decoration-none"
              >
                <div class="card-body p-3 p-md-4">
                  <div
                    class="d-flex justify-content-between align-items-start gap-3"
                  >
                    <div class="flex-grow-1">
                      <h3 class="h6 font-monospace fw-bold text-primary mb-1">
                        RA-20261012-8M3Q1
                      </h3>
                      <div class="small text-body-secondary">
                        Nonverbal · 12 Oktober 2026 · Area Kampus
                      </div>
                    </div>
                    <span
                      class="badge rounded-pill text-bg-primary flex-shrink-0"
                      >Dalam Penanganan</span
                    >
                  </div>
                  <div
                    class="d-flex justify-content-between align-items-center border-top mt-3 pt-3"
                  >
                    <span class="small text-body-secondary"
                      >Diperbarui 16 Oktober 2026</span
                    >
                    <span class="small fw-semibold text-primary"
                      >Lihat Detail
                      <i
                        class="fa-solid fa-arrow-right ms-1"
                        aria-hidden="true"
                      ></i
                    ></span>
                  </div>
                </div>
              </a>

              <a
                href="?page=detail-laporan"
                class="card border-0 shadow-sm text-decoration-none"
              >
                <div class="card-body p-3 p-md-4">
                  <div
                    class="d-flex justify-content-between align-items-start gap-3"
                  >
                    <div class="flex-grow-1">
                      <h3 class="h6 font-monospace fw-bold text-primary mb-1">
                        RA-20260928-7F3K9
                      </h3>
                      <div class="small text-body-secondary">
                        Verbal · 28 September 2026 · Ruang Kelas
                      </div>
                    </div>
                    <span
                      class="badge rounded-pill text-bg-success flex-shrink-0"
                      >Selesai</span
                    >
                  </div>
                  <div
                    class="d-flex justify-content-between align-items-center border-top mt-3 pt-3"
                  >
                    <span class="small text-body-secondary"
                      >Diperbarui 10 Oktober 2026</span
                    >
                    <span class="small fw-semibold text-primary"
                      >Lihat Detail
                      <i
                        class="fa-solid fa-arrow-right ms-1"
                        aria-hidden="true"
                      ></i
                    ></span>
                  </div>
                </div>
              </a>
            </div>
          </section>
        </div>
      </div>
    </main>

    <footer class="app-footer">
      <div class="container">
        <div class="row g-4">
          <div class="col-12 col-md-6 col-lg-5">
            <div class="footer-brand">
              <img
                class="footer-brand-logo"
                src="frontend/images/ruang_aman_logo.jpeg"
                alt="Logo RuangAman"
                width="36"
                height="38"
              />
              <div class="footer-brand-name">RuangAman</div>
            </div>
            <p class="footer-description">
              Platform pelaporan dan edukasi untuk membantu menciptakan
              lingkungan kampus yang aman, nyaman, dan bebas dari kekerasan.
            </p>
          </div>
          <div class="col-6 col-md-3 col-lg-3">
            <h2 class="footer-heading">Navigasi</h2>
            <div class="footer-links">
              <a href="?page=beranda">Beranda</a>
              <a href="?page=report-form">Buat Laporan</a>
              <a href="?page=lacak-laporan">Lacak Laporan</a>
              <a href="?page=edukasi">Informasi Edukasi</a>
            </div>
          </div>
          <div class="col-6 col-md-3 col-lg-4">
            <h2 class="footer-heading">Bantuan</h2>
            <div class="footer-links">
              <a href="?page=kontak-darurat">Kontak Darurat</a>
              <a href="?page=detail-edukasi">Panduan Pelaporan</a>
            </div>
          </div>
        </div>
        <div class="footer-bottom">
          <p class="mb-2 text-center">
            &copy; 2026 RuangAman. Seluruh hak cipta dilindungi.
          </p>
        </div>
      </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>