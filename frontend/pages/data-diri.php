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

  <!-- Konten khusus Beranda -->
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-8 col-xl-7">

        <h1 class="h3 fw-bold mb-1">Buat Laporan Kekerasan</h1>

        <p class="text-body-secondary mb-4">
          Lengkapi informasi berikut untuk melanjutkan proses pelaporan.
        </p>

        <!-- Stepper -->
        <ol class="nav nav-pills nav-fill gap-2 mb-4 small text-center" aria-label="Tahapan pelaporan">
          <li class="nav-item">
            <a class="nav-link h-100 active d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" href="?page=data-diri" aria-current="step">
              <span class="badge rounded-pill bg-white text-primary">1</span><span>Data Diri</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link h-100 bg-body-tertiary text-body d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" href="?page=detail-kejadian">
              <span class="badge rounded-pill text-bg-light">2</span><span>Detail Kejadian</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link h-100 bg-body-tertiary text-body d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" href="?page=pelaku-bukti">
              <span class="badge rounded-pill text-bg-light">3</span><span>Pelaku &amp; Bukti</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link h-100 bg-body-tertiary text-body d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" href="?page=konfirmasi">
              <span class="badge rounded-pill text-bg-light">4</span><span>Konfirmasi</span>
            </a>
          </li>
        </ol>

        <!-- Form -->
        <form method="get">
          <input type="hidden" name="page" value="detail-kejadian">

          <section class="card border-0 shadow-sm">
            <div class="card-body p-4">

              <h2 class="h5 fw-bold mb-1">Data Diri Pelapor</h2>

              <p class="form-text mb-4">
                Pilih apakah Anda ingin menyampaikan identitas. Data diri hanya
                diminta jika Anda memilih pelaporan teridentifikasi.
              </p>

              <fieldset class="mb-4 border-0 p-0">
                <legend class="form-label">
                  Jenis Pelaporan
                  <span class="text-danger">*</span>
                </legend>

                <div class="row g-2">
                  <div class="col-12 col-sm-6">
                    <input
                      type="radio"
                      class="btn-check"
                      name="jenis_pelaporan"
                      id="jenis-anonim"
                      value="anonim"
                      autocomplete="off"
                      required
                    >
                    <label
                      class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3"
                      for="jenis-anonim"
                    >
                      <i class="fa-solid fa-user-secret fa-fw fs-4"></i>
                      <span>
                        <span class="fw-semibold d-block">Anonim</span>
                        <span class="small d-block">Identitas tidak perlu diisi.</span>
                      </span>
                    </label>
                  </div>

                  <div class="col-12 col-sm-6">
                    <input
                      type="radio"
                      class="btn-check"
                      name="jenis_pelaporan"
                      id="jenis-teridentifikasi"
                      value="teridentifikasi"
                      autocomplete="off"
                    >
                    <label
                      class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3"
                      for="jenis-teridentifikasi"
                    >
                      <i class="fa-solid fa-user fa-fw fs-4"></i>
                      <span>
                        <span class="fw-semibold d-block">Teridentifikasi</span>
                        <span class="small d-block">Isi data diri untuk dihubungi.</span>
                      </span>
                    </label>
                  </div>
                </div>
              </fieldset>

              <div id="anonymous-message" class="alert alert-info" role="status" aria-live="polite" hidden>
                Anda memilih melapor secara anonim. Kolom identitas tidak perlu diisi dan Anda dapat langsung melanjutkan ke tahap berikutnya.
              </div>

              <div id="identitas-fields" hidden>

                <div class="mb-4">
                  <label for="nim" class="form-label">
                    NIM
                    <span class="text-danger">*</span>
                  </label>

                  <input
                    type="text"
                    class="form-control"
                    id="nim"
                    name="nim"
                    placeholder="Masukkan NIM"
                    required
                  >

                  <div class="form-text">
                    Masukkan nomor induk mahasiswa Anda.
                  </div>
                </div>

                <div class="mb-3">
                  <label for="email" class="form-label">
                    Email Aktif
                    <span class="text-danger">*</span>
                  </label>

                  <input
                    type="email"
                    class="form-control"
                    id="email"
                    name="email"
                    placeholder="nama@email.com"
                    required
                  >

                  <div class="form-text">
                    Email digunakan untuk komunikasi terkait laporan.
                  </div>
                </div>
              </div>

              <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-primary">
                  Lanjut ke Detail Kejadian
                  <i class="fa-solid fa-arrow-right ms-2"></i>
                </button>
              </div>

            </div>
          </section>

        </form>

      </div>
    </div>
  </main>

  <script>
    const reportTypeInputs = document.querySelectorAll('input[name="jenis_pelaporan"]');
    const identityFields = document.getElementById("identitas-fields");
    const anonymousMessage = document.getElementById("anonymous-message");
    const identityInputs = identityFields.querySelectorAll("input");

    function updateReportType() {
      const selectedType = document.querySelector('input[name="jenis_pelaporan"]:checked')?.value;
      const isIdentified = selectedType === "teridentifikasi";

      identityFields.hidden = !isIdentified;
      anonymousMessage.hidden = selectedType !== "anonim";
      identityInputs.forEach((input) => {
        input.disabled = !isIdentified;
      });
    }

    reportTypeInputs.forEach((input) => {
      input.addEventListener("change", updateReportType);
    });
    updateReportType();
  </script>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>
</html>