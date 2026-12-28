<?php

require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/authorization.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

start_session();

$trackErrors = $_SESSION['track_report_errors'] ?? [];
$trackOld = $_SESSION['track_report_old'] ?? [];
unset($_SESSION['track_report_errors'], $_SESSION['track_report_old']);

if (!is_array($trackErrors)) {
    $trackErrors = [];
}
if (!is_array($trackOld)) {
    $trackOld = [];
}

$oldTicket = is_string($trackOld['ticket'] ?? null) ? $trackOld['ticket'] : '';
$trackAction = tracking_project_base_path() . '/backend/processes/track_report.php';
$isPelaporLoggedIn = has_role('Pelapor');
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <script
    type="module"
    src="frontend/js/layout.js"></script>
</head>

<body class="bg-light d-flex flex-column min-vh-100">
  <!-- Navbar reusable -->
  <div id="app-navbar"></div>

  <!-- Main Content -->
  <main class="container d-flex flex-grow-1 align-items-center justify-content-center py-5">
    <section class="card border-0 shadow-sm rounded-4 p-4 p-md-5 w-100" style="max-width: 480px;" aria-labelledby="lookup-title">
      <div class="text-center mb-4">
        <div class="d-inline-flex rounded-circle bg-primary-subtle text-primary p-3 mb-3">
          <i class="fa-solid fa-magnifying-glass-chart fa-fw fs-3" aria-hidden="true"></i>
        </div>
        <h1 class="h3 fw-bold mb-2" id="lookup-title">Lacak laporan</h1>
      </div>

      <ul class="nav nav-pills nav-fill gap-2 mb-3" id="lookupModes" role="tablist">
        <li class="nav-item" role="presentation">
          <button
            class="nav-link active small fw-semibold"
            id="anonymous-mode-tab"
            data-bs-toggle="pill"
            data-bs-target="#anonymous-mode"
            type="button"
            role="tab"
            aria-controls="anonymous-mode"
            aria-selected="true">
            <i class="fa-solid fa-user-secret me-1" aria-hidden="true"></i>
            Anonim
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button
            class="nav-link small fw-semibold"
            id="identified-mode-tab"
            data-bs-toggle="pill"
            data-bs-target="#identified-mode"
            type="button"
            role="tab"
            aria-controls="identified-mode"
            aria-selected="false">
            <i class="fa-solid fa-user me-1" aria-hidden="true"></i>
            Teridentifikasi
          </button>
        </li>
      </ul>

      <div class="tab-content">
        <div
          class="tab-pane fade show active"
          id="anonymous-mode"
          role="tabpanel"
          aria-labelledby="anonymous-mode-tab"
          tabindex="0">
          <p class="small text-body-secondary mb-3">
            Gunakan data pada bukti laporan yang Anda terima.
          </p>

          <?php if (count($trackErrors) > 0): ?>
            <div class="alert alert-danger small" role="alert">
              <?php if (count($trackErrors) === 1): ?>
                <?= escape_html((string) reset($trackErrors)) ?>
              <?php else: ?>
                <ul class="mb-0 ps-3">
                  <?php foreach ($trackErrors as $errorMessage): ?>
                    <li><?= escape_html((string) $errorMessage) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <form action="<?= escape_html($trackAction) ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-12 col-sm-6">
                <label for="anonymous-ticket" class="form-label small fw-semibold">
                  Kode Tiket <span class="text-danger">*</span>
                </label>
                <input
                  type="text"
                  class="form-control py-2"
                  id="anonymous-ticket"
                  name="ticket"
                  value="<?= escape_html($oldTicket) ?>"
                  placeholder="RA-20261228-7F3K9A2B"
                  maxlength="30"
                  required>
              </div>

              <div class="col-12 col-sm-6">
                <label for="anonymous-access-code" class="form-label small fw-semibold">
                  Kode Akses Tiket <span class="text-danger">*</span>
                </label>
                <input
                  type="password"
                  class="form-control py-2"
                  id="anonymous-access-code"
                  name="access_code"
                  placeholder="Masukkan kode akses"
                  autocomplete="off"
                  required>
              </div>

              <div class="col-12">
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                  <i class="fa-solid fa-magnifying-glass me-2" aria-hidden="true"></i>
                  Lihat Status Laporan
                </button>
              </div>
            </div>
          </form>
        </div>

        <div
          class="tab-pane fade"
          id="identified-mode"
          role="tabpanel"
          aria-labelledby="identified-mode-tab"
          tabindex="0">
          <div class="alert alert-info d-flex align-items-start gap-3 mb-3" role="note">
            <i class="fa-solid fa-circle-info mt-1" aria-hidden="true"></i>
            <p class="small mb-0">
              Anda dapat login untuk melihat seluruh status dan perkembangan laporan Anda.
            </p>
          </div>
          <?php if ($isPelaporLoggedIn): ?>
            <a href="?page=dashboard-pelapor" class="btn btn-primary w-100 py-2 fw-semibold">
              <i class="fa-solid fa-list-check me-2" aria-hidden="true"></i>
              Buka Dashboard Pelapor
            </a>
          <?php else: ?>
            <a href="?page=login" class="btn btn-primary w-100 py-2 fw-semibold">
              <i class="fa-solid fa-right-to-bracket me-2" aria-hidden="true"></i>
              Login Sekarang
            </a>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>

</html>
