<?php

require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';

start_session();

$submission = $_SESSION['report_submission_result'] ?? null;
$hasSubmission = is_array($submission) && ($submission['report_mode'] ?? '') === 'anonymous';

$ticketCode = $hasSubmission && is_string($submission['ticket_code'] ?? null)
    ? $submission['ticket_code']
    : 'RA-DEMO-0001';
$accessCode = $hasSubmission && is_string($submission['access_code'] ?? null)
    ? $submission['access_code']
    : 'RAman2026';
$qrToken = $hasSubmission && is_string($submission['qr_token'] ?? null)
    ? $submission['qr_token']
    : '';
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

            <p class="text-body-secondary mb-4">
              Laporan Anda berhasil dicatat. Simpan tiket dan kode akses untuk
              memeriksa statusnya.
            </p>

            <div class="border rounded-3 bg-body-tertiary p-3 text-start mb-4">
              <div class="row g-3">
                <div class="col-12 col-md-6">
                  <div class="small text-body-secondary">Kode Tiket</div>
                  <div class="fs-4 fw-bold font-monospace text-primary"><?= escape_html($ticketCode) ?></div>
                </div>

                <div class="col-12 col-md-6">
                  <div class="small text-body-secondary">Kode Akses Tiket</div>
                  <div class="fs-4 fw-bold font-monospace"><?= escape_html($accessCode) ?></div>
                  <div class="form-text mt-2">
                    <?php if ($hasSubmission): ?>
                      Simpan kode akses ini dengan aman. Demi keamanan, kode akses tidak disimpan dalam bentuk plaintext dan tidak dapat dilihat kembali di kemudian hari.
                    <?php else: ?>
                      Contoh kode akses (minimal 8 karakter). Simpan dengan aman.
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="d-flex align-items-center gap-3 border-top pt-3 mt-3">
                <img
                  class="img-fluid rounded border flex-shrink-0"
                  src="frontend/images/ruang_aman-qr-image.png"
                  alt="QR Code untuk membuka status laporan"
                  width="144"
                  height="144"
                >
                <div>
                  <h2 class="h6 fw-semibold mb-1">Akses status lewat QR</h2>
                  <p class="small text-body-secondary mb-0">
                    Pindai QR untuk langsung membuka status laporan Anda.
                  </p>
                  <?php if ($qrToken !== ''): ?>
                    <p class="small text-body-secondary font-monospace text-break mt-2 mb-0">
                      Token QR: <?= escape_html($qrToken) ?>
                    </p>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <div class="d-grid gap-2">
              <a href="frontend/pdf/Bukti_Laporan_RuangAman_Anonim.pdf"
                class="btn btn-outline-primary py-3 success-action-download"
                download="Bukti_Laporan_RuangAman_Anonim.pdf">
                <i class="fa-solid fa-file-pdf me-2"></i>
                Unduh Bukti Laporan
              </a>

              <a href="?page=detail-laporan" class="btn btn-primary py-3">
                <i class="fa-solid fa-file-lines me-2"></i>
                Lacak Laporan Saya
              </a>
            </div>

          </div>
        </section>

      </div>
    </div>
  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>
</html>