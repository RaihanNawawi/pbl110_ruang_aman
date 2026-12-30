<?php

require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';

start_session();

$submission = $_SESSION['report_submission_result'] ?? null;
$reportMode = is_array($submission) && in_array(
    $submission['report_mode'] ?? null,
    ['anonymous', 'identified'],
    true
)
    ? $submission['report_mode']
    : 'anonymous';
$hasSubmission = is_array($submission)
    && ($submission['report_mode'] ?? null) === $reportMode;

$ticketCode = $hasSubmission && is_string($submission['ticket_code'] ?? null)
    ? $submission['ticket_code']
    : 'RA-DEMO-0001';
$accessCode = $reportMode === 'anonymous'
    && $hasSubmission
    && is_string($submission['access_code'] ?? null)
    ? $submission['access_code']
    : 'RAman2026';
$isAnonymous = $reportMode === 'anonymous';
$downloadFilename = $isAnonymous
    ? 'Bukti_Laporan_RuangAman_Anonim.pdf'
    : 'Bukti_Laporan_RuangAman.pdf';
?>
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

        <section class="card border-0 shadow-sm text-center">
          <div class="card-body p-4">

            <div class="d-inline-flex rounded-circle bg-success text-white p-4 mb-3">
              <i class="fa-solid fa-check fa-fw fs-2"></i>
            </div>

            <h1 class="h3 fw-bold mb-1">
              Laporan Berhasil Dikirim!
            </h1>

            <p class="text-body-secondary mb-3">
              Unduh & simpan bukti pelaporan
              sebelum melanjutkan ke pelacakan.
            </p>

            <div
              class="alert alert-warning text-start mb-4"
              id="download-required-warning"
              role="alert"
            >
              <i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i>
              <?php if ($isAnonymous): ?>
                Laporan anonim tidak terhubung ke akun. Simpan bukti laporan ini dengan aman agar Anda dapat melacak laporan.
              <?php else: ?>
                Jika ini laporan pertama Anda, unduh bukti laporan ini untuk melihat cara login ke akun Anda.
              <?php endif; ?>
            </div>

            <div class="border rounded-3 bg-body-tertiary p-3 text-start mb-4">
              <div class="row g-3">
                <div class="col-12 col-md-6">
                  <div class="small text-body-secondary">Kode Tiket</div>
                  <div class="fs-4 fw-bold font-monospace text-primary"><?= escape_html($ticketCode) ?></div>
                </div>

                <?php if ($isAnonymous): ?>
                  <div class="col-12 col-md-6">
                    <div class="small text-body-secondary">Kode Akses Tiket</div>
                    <div class="fs-4 fw-bold font-monospace"><?= escape_html($accessCode) ?></div>
                  </div>
                <?php endif; ?>
              </div>

            </div>

            <div class="d-grid gap-2">
              <a href="frontend/pdf/Bukti_Laporan_RuangAman_Anonim.pdf"
                class="btn btn-primary py-3 shadow-sm success-action-download"
                data-success-download
                aria-describedby="download-required-warning"
                download="<?= escape_html($downloadFilename) ?>">
                <i class="fa-solid fa-file-pdf me-2"></i>
                Unduh Bukti Laporan
              </a>

              <button
                type="button"
                class="btn btn-outline-primary py-3"
                data-success-track
                disabled
              >
                <i class="fa-solid fa-file-lines me-2"></i>
                Lacak Laporan Saya
              </button>
            </div>

          </div>
        </section>

      </div>
    </div>
  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
  <script src="frontend/js/berhasil.js"></script>
</body>
</html>
