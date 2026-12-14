<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Formulir Pelaporan - RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
  <script src="frontend/js/report-form.js" defer></script>
</head>

<body>
  <div id="app-navbar"></div>

  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-8 col-xl-7">
        <h1 class="h3 fw-bold mb-1">Buat Laporan Kekerasan</h1>
        <p class="text-body-secondary mb-4">
          Lengkapi formulir berikut secara bertahap. Informasi tidak dikirim atau disimpan oleh halaman ini.
        </p>

        <ol class="nav nav-pills nav-fill gap-2 mb-4 small text-center" aria-label="Tahapan pelaporan">
          <li class="nav-item">
            <span class="nav-link active d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" data-step-indicator="0" aria-current="step">
              <span class="badge rounded-pill bg-white text-primary" data-step-number>1</span><span>Data Diri</span>
            </span>
          </li>
          <li class="nav-item">
            <span class="nav-link bg-body-tertiary text-body d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" data-step-indicator="1">
              <span class="badge rounded-pill text-bg-light" data-step-number>2</span><span>Detail Kejadian</span>
            </span>
          </li>
          <li class="nav-item">
            <span class="nav-link bg-body-tertiary text-body d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" data-step-indicator="2">
              <span class="badge rounded-pill text-bg-light" data-step-number>3</span><span>Pelaku &amp; Bukti</span>
            </span>
          </li>
          <li class="nav-item">
            <span class="nav-link bg-body-tertiary text-body d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" data-step-indicator="3">
              <span class="badge rounded-pill text-bg-light" data-step-number>4</span><span>Konfirmasi</span>
            </span>
          </li>
        </ol>
        <p class="visually-hidden" id="current-step-status" aria-live="polite">Tahap 1 dari 4: Data Diri</p>

        <form id="report-form" method="POST" enctype="multipart/form-data" novalidate>
          <section class="card border-0 shadow-sm" data-form-step aria-labelledby="identity-heading">
            <div class="card-body p-4">
              <h2 class="h5 fw-bold mb-1" id="identity-heading">Data Diri Pelapor</h2>
              <p class="form-text mb-4">
                Pilih apakah Anda ingin mencantumkan identitas. Data diri hanya diminta untuk laporan teridentifikasi.
              </p>

              <fieldset class="mb-4 border-0 p-0">
                <legend class="form-label">Jenis Pelaporan <span class="text-danger">*</span></legend>
                <div class="row g-2">
                  <div class="col-12 col-sm-6">
                    <input type="radio" class="btn-check" name="report_mode" id="report-mode-anonymous" value="anonymous" required>
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="report-mode-anonymous">
                      <i class="fa-solid fa-user-secret fa-fw fs-4" aria-hidden="true"></i>
                      <span><span class="fw-semibold d-block">Anonim</span><span class="small d-block">Identitas tidak dicantumkan.</span></span>
                    </label>
                  </div>
                  <div class="col-12 col-sm-6">
                    <input type="radio" class="btn-check" name="report_mode" id="report-mode-identified" value="identified">
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="report-mode-identified">
                      <i class="fa-solid fa-user fa-fw fs-4" aria-hidden="true"></i>
                      <span><span class="fw-semibold d-block">Teridentifikasi</span><span class="small d-block">Isi data diri agar dapat dihubungi.</span></span>
                    </label>
                  </div>
                </div>
              </fieldset>

              <div id="anonymous-message" class="alert alert-info" role="status" hidden>
                Anda memilih melapor secara anonim. NIM/NIP dan email tidak perlu diisi.
              </div>

              <div id="identity-fields" hidden>
                <div class="mb-3">
                  <label for="identity-number" class="form-label">NIM / NIP <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="identity-number" name="identity_number" autocomplete="off" required disabled>
                </div>
                <div class="mb-3">
                  <label for="reporter-email" class="form-label">Email Aktif <span class="text-danger">*</span></label>
                  <input type="email" class="form-control" id="reporter-email" name="email" autocomplete="email" required disabled>
                  <div class="form-text">Email digunakan untuk komunikasi terkait laporan.</div>
                </div>
              </div>

              <div class="d-flex justify-content-end mt-4">
                <button type="button" class="btn btn-primary" data-next-step>
                  Lanjut ke Detail Kejadian <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i>
                </button>
              </div>
            </div>
          </section>

          <section class="card border-0 shadow-sm" data-form-step aria-labelledby="incident-heading" hidden>
            <div class="card-body p-4">
              <h2 class="h5 fw-bold mb-1" id="incident-heading">Detail Kejadian</h2>
              <p class="form-text mb-4">Jelaskan informasi mengenai kejadian yang Anda laporkan.</p>

              <fieldset class="mb-4 border-0 p-0">
                <legend class="form-label">Kategori Kasus <span class="text-danger">*</span></legend>
                <div class="row g-2">
                  <div class="col-12 col-md-4">
                    <input type="radio" class="btn-check" name="category" id="category-verbal" value="Verbal" required>
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-2 text-start p-3" for="category-verbal">
                      <i class="fa-solid fa-comment fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Verbal</span><span class="small d-block">Cacian, hinaan, ancaman, dan sejenisnya.</span></span>
                    </label>
                  </div>
                  <div class="col-12 col-md-4">
                    <input type="radio" class="btn-check" name="category" id="category-nonverbal" value="Nonverbal">
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-2 text-start p-3" for="category-nonverbal">
                      <i class="fa-solid fa-hand fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Nonverbal</span><span class="small d-block">Tindakan fisik atau gestur yang tidak pantas.</span></span>
                    </label>
                  </div>
                  <div class="col-12 col-md-4">
                    <input type="radio" class="btn-check" name="category" id="category-cyberbullying" value="Cyberbullying">
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-2 text-start p-3" for="category-cyberbullying">
                      <i class="fa-solid fa-laptop fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Cyberbullying</span><span class="small d-block">Pelecehan melalui media digital.</span></span>
                    </label>
                  </div>
                </div>
              </fieldset>

              <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                  <label for="incident-date" class="form-label">Tanggal Kejadian <span class="text-danger">*</span></label>
                  <input type="date" class="form-control" id="incident-date" name="incident_date" required>
                </div>
                <div class="col-12 col-md-6">
                  <label for="incident-location" class="form-label">Lokasi Kejadian <span class="text-danger">*</span></label>
                  <select class="form-select" id="incident-location" name="location" required>
                    <option value="">Pilih lokasi</option>
                    <option value="Ruang Kelas">Ruang Kelas</option>
                    <option value="Laboratorium">Laboratorium</option>
                    <option value="Perpustakaan">Perpustakaan</option>
                    <option value="Kantin">Kantin</option>
                    <option value="Toilet">Toilet</option>
                    <option value="Area Kampus Lainnya">Area Kampus Lainnya</option>
                    <option value="Media Digital / Online">Media Digital / Online</option>
                    <option value="Lokasi Lainnya">Lokasi Lainnya</option>
                  </select>
                </div>
              </div>

              <div class="mb-3">
                <label for="chronology" class="form-label">Kronologi Kejadian <span class="text-danger">*</span></label>
                <textarea class="form-control" id="chronology" name="chronology" rows="6" maxlength="1000" required></textarea>
                <div class="form-text">Ceritakan kejadian dengan jelas, maksimal 1.000 karakter.</div>
              </div>

              <div class="d-flex justify-content-between gap-2 mt-4">
                <button type="button" class="btn btn-outline-secondary" data-previous-step><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali</button>
                <button type="button" class="btn btn-primary" data-next-step> Lanjut ke Pelaku &amp; Bukti <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i></button>
              </div>
            </div>
          </section>

          <section class="card border-0 shadow-sm" data-form-step aria-labelledby="perpetrator-heading" hidden>
            <div class="card-body p-4">
              <h2 class="h5 fw-bold mb-1" id="perpetrator-heading">Pelaku dan Bukti Pendukung</h2>
              <p class="form-text mb-4">Sampaikan sebatas yang Anda ketahui; Anda tidak perlu menebak informasi yang belum diketahui.</p>

              <fieldset class="mb-4 border-0 p-0">
                <legend class="form-label">Kategori Pelaku <span class="text-danger">*</span></legend>
                <div class="row g-2">
                  <div class="col-12 col-md-6">
                    <input type="radio" class="btn-check" name="perpetrator_category" id="perpetrator-student" value="Mahasiswa" required>
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="perpetrator-student"><i class="fa-solid fa-user-graduate fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Mahasiswa</span><span class="small d-block">Mahasiswa di lingkungan kampus.</span></span></label>
                  </div>
                  <div class="col-12 col-md-6">
                    <input type="radio" class="btn-check" name="perpetrator_category" id="perpetrator-lecturer" value="Dosen">
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="perpetrator-lecturer"><i class="fa-solid fa-chalkboard-user fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Dosen</span><span class="small d-block">Pengajar atau dosen kampus.</span></span></label>
                  </div>
                  <div class="col-12 col-md-6">
                    <input type="radio" class="btn-check" name="perpetrator_category" id="perpetrator-staff" value="Tenaga kependidikan">
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="perpetrator-staff"><i class="fa-solid fa-briefcase fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Tenaga kependidikan</span><span class="small d-block">Staf atau pegawai kampus.</span></span></label>
                  </div>
                  <div class="col-12 col-md-6">
                    <input type="radio" class="btn-check" name="perpetrator_category" id="perpetrator-other" value="Lainnya">
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="perpetrator-other"><i class="fa-solid fa-ellipsis fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Lainnya</span><span class="small d-block">Kategori selain pilihan di atas.</span></span></label>
                  </div>
                </div>
                <div class="mt-3" id="other-category-wrapper" hidden>
                  <label for="other-category" class="form-label">Sebutkan kategori pelaku <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="other-category" name="perpetrator_category_other" maxlength="100" disabled>
                </div>
              </fieldset>

              <div class="mb-3">
                <label for="perpetrator-description" class="form-label">Informasi tentang Pelaku <span class="text-danger">*</span></label>
                <textarea class="form-control" id="perpetrator-description" name="perpetrator_description" rows="4" maxlength="500" required></textarea>
                <div class="form-text">Maksimal 500 karakter.</div>
              </div>

              <div class="mb-3">
                <label for="concern-level" class="form-label">Tingkat urgensi / keparahan <span class="text-danger">*</span></label>
                <select class="form-select" id="concern-level" name="concern_level" required>
                  <option value="">Pilih tingkat urgensi</option>
                  <option value="1">1 - Rendah</option>
                  <option value="2">2 - Sedang</option>
                  <option value="3">3 - Tinggi</option>
                  <option value="4">4 - Sangat tinggi</option>
                  <option value="5">5 - Darurat</option>
                </select>
                <div class="form-text">Pilih tingkat yang menggambarkan kekhawatiran Anda.</div>
              </div>

              <div class="mb-3">
                <label for="evidence-files" class="form-label">Unggah Bukti Pendukung <span class="text-body-secondary">(Opsional)</span></label>
                <input type="file" class="form-control" id="evidence-files" name="evidences[]" accept=".jpg,.jpeg,.png,.pdf" multiple>
                <div class="form-text">Format JPG, PNG, atau PDF. Pemrosesan dan penyimpanan file belum tersedia.</div>
                <div class="small mt-2" id="evidence-file-list" aria-live="polite">Belum ada file dipilih.</div>
              </div>

              <div class="d-flex justify-content-between gap-2 mt-4">
                <button type="button" class="btn btn-outline-secondary" data-previous-step><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali</button>
                <button type="button" class="btn btn-primary" data-next-step>Lanjut ke Konfirmasi <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i></button>
              </div>
            </div>
          </section>

          <section class="card border-0 shadow-sm" data-form-step aria-labelledby="confirmation-heading" hidden>
            <div class="card-body p-4">
              <h2 class="h5 fw-bold mb-1" id="confirmation-heading">Konfirmasi Laporan</h2>
              <p class="form-text mb-4">Periksa kembali informasi yang Anda isi.</p>

              <section class="border-bottom pb-3 mb-3" aria-labelledby="confirmation-identity-heading">
                <h3 class="h6 fw-bold mb-3" id="confirmation-identity-heading">Data Diri</h3>
                <dl class="row small mb-0">
                  <dt class="col-sm-4 text-body-secondary fw-normal">Jenis Pelaporan</dt><dd class="col-sm-8 fw-semibold" data-summary="report_mode">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal" data-identity-summary-label>NIM / NIP</dt><dd class="col-sm-8 fw-semibold" data-summary="identity_number" data-identity-summary-value>-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal" data-identity-summary-label>Email</dt><dd class="col-sm-8 fw-semibold" data-summary="email" data-identity-summary-value>-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal" data-anonymous-summary-label hidden>Informasi anonim</dt><dd class="col-sm-8 fw-semibold" data-anonymous-summary-value hidden>Identitas tidak dicantumkan.</dd>
                </dl>
              </section>

              <section class="border-bottom pb-3 mb-3" aria-labelledby="confirmation-incident-heading">
                <h3 class="h6 fw-bold mb-3" id="confirmation-incident-heading">Detail Kejadian</h3>
                <dl class="row small mb-0">
                  <dt class="col-sm-4 text-body-secondary fw-normal">Kategori Kasus</dt><dd class="col-sm-8 fw-semibold" data-summary="category">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Tanggal Kejadian</dt><dd class="col-sm-8 fw-semibold" data-summary="incident_date">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Lokasi</dt><dd class="col-sm-8 fw-semibold" data-summary="location">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Kronologi</dt><dd class="col-sm-8 fw-semibold text-break" data-summary="chronology">-</dd>
                </dl>
              </section>

              <section aria-labelledby="confirmation-perpetrator-heading">
                <h3 class="h6 fw-bold mb-3" id="confirmation-perpetrator-heading">Pelaku dan Bukti</h3>
                <dl class="row small mb-0">
                  <dt class="col-sm-4 text-body-secondary fw-normal">Kategori Pelaku</dt><dd class="col-sm-8 fw-semibold" data-summary="perpetrator_category">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Deskripsi Pelaku</dt><dd class="col-sm-8 fw-semibold text-break" data-summary="perpetrator_description">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Tingkat Urgensi</dt><dd class="col-sm-8 fw-semibold" data-summary="concern_level">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Bukti Pendukung</dt><dd class="col-sm-8 fw-semibold text-break" data-summary="evidences">Belum ada bukti pendukung.</dd>
                </dl>
              </section>

              <div class="alert alert-info mt-4 mb-0 small" role="note">
                Pengiriman laporan dan penyimpanan data belum terhubung ke backend. Data ini hanya berada di halaman selama formulir terbuka.
              </div>
              <div class="alert alert-warning mt-3 mb-0 small" id="submission-notice" role="status" hidden>
                Formulir sudah ditinjau, tetapi laporan belum dikirim karena layanan pengiriman belum tersedia.
              </div>

              <div class="d-flex justify-content-between gap-2 mt-4">
                <button type="button" class="btn btn-outline-secondary" data-previous-step><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali</button>
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-paper-plane me-2" aria-hidden="true"></i>Kirim Laporan</button>
              </div>
            </div>
          </section>
        </form>
      </div>
    </div>
  </main>

  <div id="app-footer"></div>
</body>
</html>
