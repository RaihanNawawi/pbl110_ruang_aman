<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <script
    type="module"
    src="frontend/js/layout.js"
  ></script>
</head>

<body>
  <!-- Navbar reusable -->
  <div id="app-navbar"></div>

  <!-- Main Content -->
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-8">

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb small">

            <li class="breadcrumb-item">
              <a href="?page=beranda">Beranda</a>
            </li>

            <li class="breadcrumb-item">
              <a href="?page=kontak-darurat">Kontak Darurat</a>
            </li>

            <li class="breadcrumb-item active" aria-current="page">
              Satgas PPKS Kampus
            </li>

          </ol>
        </nav>

        <!-- Heading -->
        <section class="mb-4">

          <h1 class="h3 fw-bold">
            Informasi Layanan Satgas PPKS
          </h1>

          <p class="text-body-secondary mb-0">
            Informasi layanan pengaduan dan pendampingan
            di lingkungan kampus.
          </p>

        </section>

        <!-- Main Information -->
        <section class="card border-0 shadow-sm mb-4">

          <div class="card-body p-4">

            <div class="d-flex flex-column flex-sm-row
                        align-items-sm-center gap-3 mb-4">

              <div class="d-inline-flex align-self-start rounded-3 p-3 bg-success-subtle text-success flex-shrink-0">
                <i class="fa-solid fa-shield-halved fa-fw fs-2"></i>
              </div>

              <div>

                <h2 class="h5 fw-bold mb-1">
                  Satgas PPKS Kampus
                </h2>

                <p class="small text-body-secondary mb-0">
                  Layanan pengaduan dan pendampingan
                  bagi civitas akademika.
                </p>

              </div>

            </div>

            <hr>

            <h3 class="fs-6 fw-bold mb-3">
              Tentang Layanan
            </h3>

            <p class="text-body-secondary">
              Layanan ini menjadi salah satu jalur yang dapat
              digunakan untuk mencari informasi dan pendampingan
              terkait dugaan kekerasan di lingkungan kampus.
              Pengguna dapat mengikuti prosedur resmi yang
              ditetapkan oleh institusi.
            </p>

            <div class="row g-3 mt-2">

              <div class="col-12 col-md-6">

                <div class="p-3 rounded-3 bg-body-tertiary h-100">

                  <div class="small text-body-secondary mb-2">
                    <i class="fa-solid fa-location-dot me-2"></i>
                    Lokasi Layanan
                  </div>

                  <div class="fw-semibold small">
                    Isi dengan alamat resmi Satgas PPKS kampus.
                  </div>

                </div>

              </div>

              <div class="col-12 col-md-6">

                <div class="p-3 rounded-3 bg-body-tertiary h-100">

                  <div class="small text-body-secondary mb-2">
                    <i class="fa-solid fa-clock me-2"></i>
                    Jam Operasional
                  </div>

                  <div class="fw-semibold small">
                    Isi sesuai jadwal layanan resmi.
                  </div>

                </div>

              </div>

              <div class="col-12 col-md-6">

                <div class="p-3 rounded-3 bg-body-tertiary h-100">

                  <div class="small text-body-secondary mb-2">
                    <i class="fa-solid fa-phone me-2"></i>
                    Nomor Telepon
                  </div>

                  <div class="fw-semibold small">
                    Belum dicantumkan — menunggu verifikasi kampus.
                  </div>

                </div>

              </div>

              <div class="col-12 col-md-6">

                <div class="p-3 rounded-3 bg-body-tertiary h-100">

                  <div class="small text-body-secondary mb-2">
                    <i class="fa-solid fa-envelope me-2"></i>
                    Email Layanan
                  </div>

                  <div class="fw-semibold small">
                    Isi dengan email resmi layanan.
                  </div>

                </div>

              </div>

            </div>

          </div>

        </section>

        <!-- Procedure -->
        <section class="card border-0 shadow-sm mb-4">

          <div class="card-body p-4">

            <h2 class="h5 fw-bold">
              Langkah Menghubungi Layanan
            </h2>

            <div class="d-flex flex-column gap-3 mt-4">

              <div class="d-flex gap-3">

                <span class="d-inline-flex align-self-start rounded-circle p-2 bg-primary-subtle text-primary flex-shrink-0">
                  <i class="fa-solid fa-1 fa-fw"></i>
                </span>

                <div>

                  <h3 class="fs-6 fw-bold mb-1">
                    Periksa informasi layanan
                  </h3>

                  <p class="small text-body-secondary mb-0">
                    Pastikan alamat, nomor kontak, dan jam
                    operasional sesuai dengan informasi resmi.
                  </p>

                </div>

              </div>

              <div class="d-flex gap-3">

                <span class="d-inline-flex align-self-start rounded-circle p-2 bg-primary-subtle text-primary flex-shrink-0">
                  <i class="fa-solid fa-2 fa-fw"></i>
                </span>

                <div>

                  <h3 class="fs-6 fw-bold mb-1">
                    Hubungi pihak layanan
                  </h3>

                  <p class="small text-body-secondary mb-0">
                    Gunakan saluran komunikasi resmi untuk
                    menanyakan bantuan atau prosedur pengaduan.
                  </p>

                </div>

              </div>

              <div class="d-flex gap-3">

                <span class="d-inline-flex align-self-start rounded-circle p-2 bg-primary-subtle text-primary flex-shrink-0">
                  <i class="fa-solid fa-3 fa-fw"></i>
                </span>

                <div>

                  <h3 class="fs-6 fw-bold mb-1">
                    Ikuti arahan petugas
                  </h3>

                  <p class="small text-body-secondary mb-0">
                    Ikuti petunjuk yang diberikan dan sampaikan
                    informasi yang diperlukan secara aman.
                  </p>

                </div>

              </div>

            </div>

          </div>

        </section>

        <!-- Actions -->
        <div class="d-flex flex-column flex-sm-row gap-2">

          <a href="?page=kontak-darurat"
             class="btn btn-outline-secondary">

            <i class="fa-solid fa-arrow-left me-2"></i>
            Kembali

          </a>

        </div>

      </div>
    </div>
  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>
</html>