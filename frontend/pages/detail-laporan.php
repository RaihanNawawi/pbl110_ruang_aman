<?php

require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/authorization.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

start_session();

$requestedTicket = isset($_GET['ticket']) && is_string($_GET['ticket']) ? $_GET['ticket'] : null;
$report = null;

try {
    $pdo = getDBConnection();
    $authorizedReportId = tracking_get_authorized_report_id($pdo, $requestedTicket);

    if ($authorizedReportId === null) {
        $_SESSION['track_report_errors'] = [
            '_general' => 'Silakan masukkan kode tiket dan kode akses, atau login untuk melihat detail laporan Anda.',
        ];
        tracking_redirect_to('lacak-laporan');
    }

    $report = tracking_fetch_report_detail($pdo, $authorizedReportId);
} catch (Throwable $exception) {
    error_log('Detail laporan load failed: ' . $exception->getMessage());
    $_SESSION['track_report_errors'] = [
        '_general' => 'Gagal memuat detail laporan. Silakan coba beberapa saat lagi.',
    ];
    tracking_redirect_to('lacak-laporan');
}

if ($report === null) {
    $_SESSION['track_report_errors'] = [
        '_general' => 'Data laporan tidak ditemukan.',
    ];
    tracking_redirect_to('lacak-laporan');
}

$ticketCode = (string) $report['ticket_code'];
$isIdentified = ($report['report_mode'] ?? '') === 'identified';
$levelValue = (int) ($report['level_value'] ?? 1);
$levelName = (string) ($report['level_name'] ?? 'Rendah');

$urgencyBadgeClass = 'text-bg-info';
if ($levelValue >= 4) {
    $urgencyBadgeClass = 'text-bg-danger';
} elseif ($levelValue === 3) {
    $urgencyBadgeClass = 'text-bg-warning';
}

$statuses = $report['statuses'];
$currentStatusId = (int) $report['id_status'];
$totalStatuses = max(count($statuses), 1);
$currentStepIndex = 0;

foreach ($statuses as $idx => $statusRow) {
    if ((int) $statusRow['id_status'] === $currentStatusId) {
        $currentStepIndex = $idx;
        break;
    }
}

$progressPercent = (int) round((($currentStepIndex + 1) / $totalStatuses) * 100);
$evidences = $report['evidences'];
$evidenceEndpointBase = tracking_project_base_path() . '/backend/processes/evidence.php';
$assigneeName = is_array($report['assignee']) && is_string($report['assignee']['assignee_name'] ?? null)
    ? $report['assignee']['assignee_name']
    : null;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Detail Laporan | RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>
  <main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
      <div>
        <h1 class="h3 fw-bold mt-3 mb-1">Detail Laporan</h1>
        <p class="text-body-secondary mb-0">Pantau status dan informasi laporan yang Anda kirimkan.</p>
      </div>
      <a href="?page=lacak-laporan" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Lacak Laporan Lain
      </a>
    </div>

    <section class="card border-0 shadow-sm rounded-4 mb-3" aria-label="Ringkasan laporan">
      <div class="card-body p-3 p-md-4">
        <div class="row align-items-center g-2">
          <div class="col">
            <div class="small text-body-secondary mb-1">Nomor Tiket</div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <i class="fa-regular fa-file-lines text-primary fs-4" aria-hidden="true"></i>
              <h2 class="h5 font-monospace fw-bold text-break mb-0"><?= escape_html($ticketCode) ?></h2>
              <button
                type="button"
                class="btn btn-sm btn-outline-secondary"
                id="copy-ticket-btn"
                data-ticket="<?= escape_html($ticketCode) ?>"
                aria-label="Salin nomor tiket">
                <i class="fa-regular fa-copy" aria-hidden="true"></i>
              </button>
            </div>
            <div class="small text-body-secondary">
              Dilaporkan pada <?= escape_html(tracking_format_indonesian_date((string) $report['created_at'], true)) ?>
            </div>
          </div>
          <div class="col-auto text-end">
            <div class="small text-body-secondary mb-1">Tingkat Urgensi Kasus</div>
            <span class="badge rounded-pill <?= escape_html($urgencyBadgeClass) ?> fs-6">
              <?= $levelValue ?> / 5 · <?= escape_html($levelName) ?>
            </span>
          </div>
        </div>
      </div>
    </section>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="status-laporan">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
          <h2 class="h6 fw-bold mb-0" id="status-laporan">Status Laporan</h2>
          <span class="badge text-bg-primary"><?= escape_html((string) $report['status_name']) ?></span>
        </div>
        <p class="small text-body-secondary mb-3"><?= escape_html((string) $report['status_description']) ?></p>

        <div
          class="progress mb-3"
          role="progressbar"
          aria-label="Progres penanganan laporan"
          aria-valuenow="<?= $progressPercent ?>"
          aria-valuemin="0"
          aria-valuemax="100">
          <div class="progress-bar" style="width: <?= $progressPercent ?>%;"></div>
        </div>

        <ol class="row row-cols-2 row-cols-md-4 g-3 list-unstyled text-center mb-0">
          <?php foreach ($statuses as $idx => $statusRow):
            $isCompleted = $idx < $currentStepIndex || ($idx === $currentStepIndex && $idx === $totalStatuses - 1);
            $isCurrent = $idx === $currentStepIndex && !$isCompleted;
          ?>
            <li class="col"<?= $isCurrent ? ' aria-current="step"' : '' ?>>
              <?php if ($isCompleted): ?>
                <span class="badge rounded-pill text-bg-success mb-2"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                <div class="small fw-semibold"><?= escape_html((string) $statusRow['status_name']) ?></div>
              <?php elseif ($isCurrent): ?>
                <span class="badge rounded-pill text-bg-primary mb-2"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                <div class="small fw-semibold text-primary"><?= escape_html((string) $statusRow['status_name']) ?></div>
              <?php else: ?>
                <span class="badge rounded-pill text-bg-secondary mb-2"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
                <div class="small text-body-secondary"><?= escape_html((string) $statusRow['status_name']) ?></div>
                <div class="small text-body-secondary">Menunggu proses</div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </section>

    <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <nav class="nav nav-tabs flex-nowrap overflow-x-auto px-3 pt-2" role="tablist" aria-label="Detail laporan">
        <button class="nav-link active text-nowrap" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab" aria-controls="info" aria-selected="true">
          <i class="fa-regular fa-file-lines me-1" aria-hidden="true"></i>Informasi
        </button>
        <button class="nav-link text-nowrap" id="lampiran-tab" data-bs-toggle="tab" data-bs-target="#lampiran" type="button" role="tab" aria-controls="lampiran" aria-selected="false">
          <i class="fa-solid fa-paperclip me-1" aria-hidden="true"></i>Lampiran
          <span class="badge rounded-pill text-bg-secondary ms-1"><?= count($evidences) ?></span>
        </button>
        <button class="nav-link text-nowrap" id="percakapan-tab" data-bs-toggle="tab" data-bs-target="#percakapan" type="button" role="tab" aria-controls="percakapan" aria-selected="false">
          <i class="fa-regular fa-message me-1" aria-hidden="true"></i>Percakapan
        </button>
      </nav>

      <div class="tab-content p-3 p-md-4">
        <div class="tab-pane fade show active" id="info" role="tabpanel" aria-labelledby="info-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-3">Informasi Laporan</h2>
          <dl class="row g-0 small mb-0">
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Jenis pelaporan</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $isIdentified ? 'Teridentifikasi' : 'Anonim' ?></dd>

            <?php if ($isIdentified): ?>
              <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Nama pelapor</dt>
              <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) ($report['reporter_name'] ?? '-')) ?></dd>

              <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">NIM / NIP</dt>
              <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) ($report['reporter_identity_number'] ?? '-')) ?></dd>

              <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Email aktif</dt>
              <dd class="col-7 col-md-9 py-2 border-bottom mb-0 text-break"><?= escape_html((string) ($report['reporter_email'] ?? '-')) ?></dd>
            <?php endif; ?>

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Tanggal kejadian</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html(tracking_format_indonesian_date((string) $report['incident_date'])) ?></dd>

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori kasus</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) $report['category_name']) ?></dd>

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Lokasi kejadian</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) $report['location_name']) ?></dd>

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori pelaku</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) $report['perpetrator_category']) ?></dd>

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Informasi pelaku</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0 text-break"><?= escape_html((string) ($report['perpetrator_description'] ?? '-')) ?></dd>

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Petugas penanganan</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html($assigneeName ?? 'Belum ditugaskan') ?></dd>
          </dl>

          <h3 class="h6 fw-bold mt-4 mb-2">Kronologi Kejadian</h3>
          <p class="small text-body-secondary text-break mb-0"><?= nl2br(escape_html((string) $report['chronology'])) ?></p>

          <div class="alert alert-info d-flex gap-3 small mt-4 mb-0" role="note">
            <i class="fa-solid fa-shield-halved fs-5" aria-hidden="true"></i>
            <div><strong>Jaga kerahasiaan tiket.</strong> Jangan bagikan kode tiket atau kode akses kepada orang lain.</div>
          </div>
        </div>

        <div class="tab-pane fade" id="lampiran" role="tabpanel" aria-labelledby="lampiran-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-3">Bukti Pendukung</h2>
          <?php if (count($evidences) === 0): ?>
            <p class="small text-body-secondary mb-0">Belum ada berkas bukti pendukung yang dilampirkan pada laporan ini.</p>
          <?php else: ?>
            <p class="small text-body-secondary">Berkas yang dilampirkan pada laporan disimpan secara aman dan hanya dapat diakses oleh pihak berwenang.</p>
            <div class="row g-3">
              <?php foreach ($evidences as $evidence):
                $evidenceId = (int) $evidence['id_evidence'];
                $fileName = (string) $evidence['file_name'];
                $fileType = (string) ($evidence['file_type'] ?? '');
                $isPdf = $fileType === 'application/pdf' || strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) === 'pdf';
                $previewType = $isPdf ? 'pdf' : 'image';
                $typeLabel = $isPdf ? 'PDF' : strtoupper(pathinfo($fileName, PATHINFO_EXTENSION) ?: 'IMG');
                $sizeLabel = tracking_format_file_size(isset($evidence['file_size']) ? (int) $evidence['file_size'] : null);
                $previewUrl = $evidenceEndpointBase . '?id=' . $evidenceId;
                $downloadUrl = $evidenceEndpointBase . '?id=' . $evidenceId . '&download=1';
              ?>
                <div class="col-12 col-md-6">
                  <div class="d-flex align-items-center gap-3 border rounded-3 p-3">
                    <i class="fa-regular <?= $isPdf ? 'fa-file-pdf text-danger' : 'fa-image text-primary' ?> fs-3" aria-hidden="true"></i>
                    <div class="flex-grow-1 overflow-hidden">
                      <div class="fw-semibold text-truncate" title="<?= escape_html($fileName) ?>"><?= escape_html($fileName) ?></div>
                      <div class="small text-body-secondary"><?= escape_html($typeLabel) ?> · <?= escape_html($sizeLabel) ?></div>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                      <button
                        class="btn btn-sm btn-outline-primary"
                        type="button"
                        data-bs-toggle="modal"
                        data-bs-target="#preview-modal"
                        data-preview-src="<?= escape_html($previewUrl) ?>"
                        data-preview-type="<?= escape_html($previewType) ?>"
                        data-preview-name="<?= escape_html($fileName) ?>"
                        aria-label="Pratinjau <?= escape_html($fileName) ?>">
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                      </button>
                      <a
                        class="btn btn-sm btn-outline-secondary"
                        href="<?= escape_html($downloadUrl) ?>"
                        aria-label="Unduh <?= escape_html($fileName) ?>">
                        <i class="fa-solid fa-download" aria-hidden="true"></i>
                      </a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="percakapan" role="tabpanel" aria-labelledby="percakapan-tab" tabindex="0">
          <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-3">
            <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center p-3">
              <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
            </span>
            <div>
              <h2 class="h6 fw-bold mb-1">Petugas PPKS</h2>
              <span class="small text-body-secondary">
                <?= $assigneeName !== null ? 'Ditangani oleh ' . escape_html($assigneeName) : 'Menunggu penugasan petugas' ?>
              </span>
            </div>
          </div>
          <div class="alert alert-secondary small mb-0" role="note">
            <i class="fa-solid fa-circle-info me-2" aria-hidden="true"></i>
            Fitur percakapan langsung dengan petugas Satgas PPKS masih dalam tahap pengembangan.
          </div>
        </div>
      </div>
    </section>
  </main>
  <div id="app-footer"></div>

  <div class="modal fade" id="preview-modal" tabindex="-1" aria-labelledby="preview-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-lg-down">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title fs-5 text-break" id="preview-title">Pratinjau bukti</h2>
          <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body text-center">
          <div class="alert alert-danger d-none" id="preview-error" role="alert">Berkas tidak tersedia untuk pratinjau.</div>
          <img class="img-fluid d-none mx-auto" id="preview-image" alt="">
          <div class="ratio ratio-4x3 d-none" id="preview-pdf"><iframe title="Pratinjau dokumen PDF"></iframe></div>
        </div>
      </div>
    </div>
  </div>

  <script>
    const copyTicketBtn = document.getElementById("copy-ticket-btn");
    if (copyTicketBtn) {
      copyTicketBtn.addEventListener("click", async () => {
        const ticket = copyTicketBtn.dataset.ticket || "";
        if (!ticket || !navigator.clipboard) return;
        try {
          await navigator.clipboard.writeText(ticket);
          copyTicketBtn.innerHTML = '<i class="fa-solid fa-check text-success" aria-hidden="true"></i>';
          setTimeout(() => {
            copyTicketBtn.innerHTML = '<i class="fa-regular fa-copy" aria-hidden="true"></i>';
          }, 1500);
        } catch {
          // Abaikan jika clipboard diblokir browser.
        }
      });
    }

    const previewModal = document.getElementById("preview-modal");
    const previewImage = document.getElementById("preview-image");
    const previewPdf = document.querySelector("#preview-pdf iframe");
    const previewError = document.getElementById("preview-error");

    if (previewModal) {
      previewModal.addEventListener("show.bs.modal", (event) => {
        const { previewSrc, previewType, previewName } = event.relatedTarget.dataset;
        document.getElementById("preview-title").textContent = previewName;
        previewError.classList.add("d-none");
        previewImage.classList.add("d-none");
        document.getElementById("preview-pdf").classList.add("d-none");
        if (previewType === "image") {
          previewImage.onload = () => previewImage.classList.remove("d-none");
          previewImage.onerror = () => previewError.classList.remove("d-none");
          previewImage.src = previewSrc;
          previewImage.alt = `Pratinjau ${previewName}`;
        } else {
          document.getElementById("preview-pdf").classList.remove("d-none");
          previewPdf.src = previewSrc;
        }
      });

      previewModal.addEventListener("hidden.bs.modal", () => {
        previewImage.removeAttribute("src");
        previewPdf.removeAttribute("src");
      });
    }
  </script>
</body>
</html>
