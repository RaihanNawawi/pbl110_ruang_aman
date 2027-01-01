<?php

require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/authorization.php';
require_once __DIR__ . '/../../backend/includes/dashboard_data.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

start_session();

$user = get_authenticated_user();
$role = $user === null ? '' : normalize_role($user['role']);
$roleNames = [
    'admin' => 'Admin',
    'satgas' => 'Satgas',
    'pelapor' => 'Pelapor',
];

if ($user !== null && !isset($roleNames[$role])) {
    render_forbidden('Role akun Anda tidak memiliki izin untuk mengakses detail laporan.');
}

$dashboardPage = $role !== '' ? 'dashboard-' . $role : 'lacak-laporan';
$requestedTicket = isset($_GET['ticket']) && is_string($_GET['ticket']) ? $_GET['ticket'] : null;
$report = null;
$currentAssignment = null;
$satgasList = [];
$concernLevels = [];
$verifications = [];
$flashSuccess = null;
$flashError = null;

try {
    $pdo = getDBConnection();

    if ($role === 'admin') {
        if ($requestedTicket !== null && trim($requestedTicket) !== '') {
            $reportStmt = $pdo->prepare('SELECT id_report FROM reports WHERE ticket_code = :ticket LIMIT 1');
            $reportStmt->execute(['ticket' => strtoupper(trim($requestedTicket))]);
            $authorizedReportId = $reportStmt->fetchColumn();
        } else {
            $authorizedReportId = $pdo->query(
                'SELECT id_report FROM reports ORDER BY created_at DESC, id_report DESC LIMIT 1'
            )->fetchColumn();
        }
        $authorizedReportId = $authorizedReportId === false ? null : (int) $authorizedReportId;
    } elseif ($role === 'satgas') {
        $satgasId = (int) $user['id_user'];
        if ($requestedTicket !== null && trim($requestedTicket) !== '') {
            $reportStmt = $pdo->prepare(
                'SELECT r.id_report
                 FROM reports r
                 INNER JOIN assignments a ON a.id_report = r.id_report
                 WHERE r.ticket_code = :ticket
                   AND a.id_assignee = :id_assignee
                   AND a.unassigned_at IS NULL
                 LIMIT 1'
            );
            $reportStmt->execute([
                'ticket' => strtoupper(trim($requestedTicket)),
                'id_assignee' => $satgasId,
            ]);
        } else {
            $reportStmt = $pdo->prepare(
                'SELECT a.id_report
                 FROM assignments a
                 WHERE a.id_assignee = :id_assignee
                   AND a.unassigned_at IS NULL
                 ORDER BY a.assigned_at DESC
                 LIMIT 1'
            );
            $reportStmt->execute(['id_assignee' => $satgasId]);
        }
        $authorizedReportId = $reportStmt->fetchColumn();
        $authorizedReportId = $authorizedReportId === false ? null : (int) $authorizedReportId;
    } else {
        $authorizedReportId = tracking_get_authorized_report_id($pdo, $requestedTicket);
    }

    if ($authorizedReportId === null) {
        if ($role === '') {
            $_SESSION['track_report_errors'] = [
                '_general' => 'Silakan masukkan kode tiket dan kode akses, atau login untuk melihat detail laporan Anda.',
            ];
        }
        tracking_redirect_to($dashboardPage);
    }

    if (!tracking_can_access_report($pdo, $authorizedReportId)) {
        render_forbidden('Anda tidak memiliki izin untuk melihat laporan ini.');
    }

    $report = tracking_fetch_report_detail($pdo, $authorizedReportId);

    if ($role === 'admin') {
        $satgasList = $pdo->query(
            "SELECT u.id_user, u.name, u.email
             FROM users u
             INNER JOIN roles r ON r.id_role = u.id_role
             WHERE LOWER(r.role_name) = 'satgas'
               AND u.account_status = 'active'
             ORDER BY u.name ASC"
        )->fetchAll();

        $assignStmt = $pdo->prepare(
            'SELECT a.id_assignee, a.assigned_at, u.name AS assignee_name
             FROM assignments a
             INNER JOIN users u ON u.id_user = a.id_assignee
             WHERE a.id_report = :id_report AND a.unassigned_at IS NULL
             ORDER BY a.assigned_at DESC
             LIMIT 1'
        );
        $assignStmt->execute(['id_report' => $authorizedReportId]);
        $currentAssignment = $assignStmt->fetch() ?: null;
    }

    if ($role === 'satgas') {
        $concernLevels = $pdo->query(
            'SELECT id_concern_level, level_value, level_name
             FROM concern_level
             ORDER BY level_value ASC'
        )->fetchAll();
    }

    if ($role === 'admin' || $role === 'satgas') {
        $verifStmt = $pdo->prepare(
            'SELECT rv.*, u.name AS verifier_name, verifier_role.role_name AS verifier_role
             FROM report_verifications rv
             INNER JOIN users u ON u.id_user = rv.verified_by
             INNER JOIN roles verifier_role ON verifier_role.id_role = u.id_role
             WHERE rv.id_report = :id_report
             ORDER BY rv.verified_at DESC, rv.id_verification DESC'
        );
        $verifStmt->execute(['id_report' => $authorizedReportId]);
        $verifications = $verifStmt->fetchAll();
    }
} catch (Throwable $exception) {
    error_log('Detail laporan load failed: ' . $exception->getMessage());
    if ($role === '') {
        $_SESSION['track_report_errors'] = [
            '_general' => 'Gagal memuat detail laporan. Silakan coba beberapa saat lagi.',
        ];
    }
    tracking_redirect_to($dashboardPage);
}

if ($report === null) {
    tracking_redirect_to($dashboardPage);
}

$flashSuccess = $_SESSION['case_mgmt_success'] ?? null;
$flashError = $_SESSION['case_mgmt_error'] ?? null;
unset($_SESSION['case_mgmt_success'], $_SESSION['case_mgmt_error']);

$ticketCode = (string) $report['ticket_code'];
$isIdentified = ($report['report_mode'] ?? '') === 'identified';
$reportId = (int) $report['id_report'];
$submissionForCurrentReport = is_array($_SESSION['report_submission_result'] ?? null)
    && (int) ($_SESSION['report_submission_result']['id_report'] ?? 0) === $reportId;
$trackedCurrentReport = is_array($_SESSION['tracked_report'] ?? null)
    && (int) ($_SESSION['tracked_report']['id_report'] ?? 0) === $reportId;
$hasAnonymousPdfAccess = !$isIdentified
    && (
        ($submissionForCurrentReport
            && is_string($_SESSION['report_submission_result']['access_code'] ?? null)
            && $_SESSION['report_submission_result']['access_code'] !== '')
        || ($trackedCurrentReport
            && is_string($_SESSION['tracked_report']['access_code'] ?? null)
            && $_SESSION['tracked_report']['access_code'] !== '')
    );
$canDownloadReportPdf = ($role === 'pelapor' && $isIdentified)
    || (in_array($role, ['', 'pelapor'], true) && $hasAnonymousPdfAccess);
$reportPdfUrl = tracking_project_base_path()
    . '/backend/processes/report_pdf.php?ticket='
    . rawurlencode($ticketCode);
$levelValue = (int) ($report['level_value'] ?? 1);
$levelName = (string) ($report['level_name'] ?? 'Rendah');
$statusMeta = dashboard_status_meta((string) $report['status_name']);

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
$currentStatusId = (int) $report['id_status'];
$caseMgmtAction = tracking_project_base_path() . '/backend/processes/case_management.php';
$latestVerif = $verifications[0] ?? null;
$canViewConversation = in_array($role, ['', 'pelapor', 'satgas'], true);
$allowedDetailTabs = in_array($role, ['admin', 'satgas'], true)
    ? ['kelola', 'riwayat']
    : [];
if ($canViewConversation) {
    $allowedDetailTabs[] = 'percakapan';
}
$requestedDetailTab = $_GET['tab'] ?? null;
$activeDetailTab = is_string($requestedDetailTab) && in_array($requestedDetailTab, $allowedDetailTabs, true)
    ? $requestedDetailTab
    : 'info';
$pageTitle = 'Detail Laporan' . ($role !== '' ? ' ' . $roleNames[$role] : '');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape_html($pageTitle) ?> | RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>
  <main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
      <div>
        <h1 class="h3 fw-bold mt-3 mb-1">Detail Laporan</h1>
        <p class="text-body-secondary mb-0"><?php
          if ($role === 'admin') {
              echo 'Tinjau laporan, kelola penugasan Satgas, dan pantau perkembangannya.';
          } elseif ($role === 'satgas') {
              echo 'Periksa informasi dan bukti, lalu lakukan verifikasi serta tindak lanjut.';
          } else {
              echo 'Pantau status dan informasi laporan yang Anda kirimkan.';
          }
        ?></p>
      </div>
      <?php if ($role === ''): ?>
        <a href="?page=lacak-laporan" class="btn btn-outline-secondary btn-sm">
          <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Lacak Laporan Lain
        </a>
      <?php endif; ?>
    </div>

    <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
      <div class="alert alert-success small" role="alert"><?= escape_html($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (is_string($flashError) && $flashError !== ''): ?>
      <div class="alert alert-danger small" role="alert"><?= escape_html($flashError) ?></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm rounded-4 mb-3" aria-label="Ringkasan laporan">
      <div class="card-body p-3 p-md-4">
        <div class="row align-items-center g-3">
          <div class="col-12 col-md">
            <div class="small text-body-secondary mb-1">Nomor Tiket</div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <i class="fa-regular fa-file-lines text-primary fs-4 flex-shrink-0" aria-hidden="true"></i>
              <h2 class="h5 font-monospace fw-bold text-break mb-0"><?= escape_html($ticketCode) ?></h2>
            </div>
            <div class="small text-body-secondary">
              Dilaporkan pada <?= escape_html(tracking_format_indonesian_date((string) $report['created_at'], true)) ?>
            </div>
          </div>
          <div class="col-12 col-md-auto text-md-end">
            <div class="small text-body-secondary mb-1">Tingkat Urgensi Kasus</div>
            <span class="badge rounded-pill <?= escape_html($urgencyBadgeClass) ?> fs-6 d-inline-flex align-items-center">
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
          <span class="badge <?= escape_html($statusMeta['badge_class']) ?>"><?= escape_html((string) $report['status_name']) ?></span>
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
            $isCompleted = $idx < $currentStepIndex || $idx === $currentStepIndex && $idx === $totalStatuses - 1;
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
        <button class="nav-link <?= $activeDetailTab === 'info' ? 'active ' : '' ?>text-nowrap" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab" aria-controls="info" aria-selected="<?= $activeDetailTab === 'info' ? 'true' : 'false' ?>">
          <i class="fa-regular fa-file-lines me-1" aria-hidden="true"></i>Informasi
        </button>
        <?php if ($role === 'admin' || $role === 'satgas'): ?>
          <button class="nav-link <?= $activeDetailTab === 'kelola' ? 'active ' : '' ?>text-nowrap" id="kelola-tab" data-bs-toggle="tab" data-bs-target="#kelola" type="button" role="tab" aria-controls="kelola" aria-selected="<?= $activeDetailTab === 'kelola' ? 'true' : 'false' ?>">
            <i class="fa-solid fa-gear me-1" aria-hidden="true"></i>Kelola Kasus
          </button>
          <button class="nav-link <?= $activeDetailTab === 'riwayat' ? 'active ' : '' ?>text-nowrap" id="riwayat-tab" data-bs-toggle="tab" data-bs-target="#riwayat" type="button" role="tab" aria-controls="riwayat" aria-selected="<?= $activeDetailTab === 'riwayat' ? 'true' : 'false' ?>">
            <i class="fa-solid fa-clock-rotate-left me-1" aria-hidden="true"></i>Riwayat
          </button>
        <?php endif; ?>
        <?php if ($canViewConversation): ?>
          <button class="nav-link <?= $activeDetailTab === 'percakapan' ? 'active ' : '' ?>text-nowrap" id="percakapan-tab" data-bs-toggle="tab" data-bs-target="#percakapan" type="button" role="tab" aria-controls="percakapan" aria-selected="<?= $activeDetailTab === 'percakapan' ? 'true' : 'false' ?>">
            <i class="fa-regular fa-message me-1" aria-hidden="true"></i>Percakapan
          </button>
        <?php endif; ?>
      </nav>

      <div class="tab-content p-3 p-md-4">
        <div class="tab-pane fade <?= $activeDetailTab === 'info' ? 'show active' : '' ?>" id="info" role="tabpanel" aria-labelledby="info-tab" tabindex="0">
          <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 fw-bold mb-0">Informasi Laporan</h2>
            <?php if ($canDownloadReportPdf): ?>
              <a
                href="<?= escape_html($reportPdfUrl) ?>"
                class="btn btn-outline-primary btn-sm text-nowrap"
                aria-label="Unduh Bukti Laporan"
                download>
                <i class="fa-solid fa-download me-2" aria-hidden="true"></i>
                Bukti Laporan
              </a>
            <?php endif; ?>
          </div>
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

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kronologi Kejadian</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0 text-break"><?= nl2br(escape_html((string) $report['chronology'])) ?></dd>

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori pelaku</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) $report['perpetrator_category']) ?></dd>

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Informasi pelaku</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0 text-break"><?= escape_html((string) ($report['perpetrator_description'] ?? '-')) ?></dd>

            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Petugas penanganan</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html($assigneeName ?? 'Belum ditugaskan') ?></dd>
          </dl>

          <h3 class="h6 fw-bold mt-4 mb-2">Bukti Pendukung</h3>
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
                    <i class="fa-regular <?= $isPdf ? 'fa-file-pdf text-danger' : 'fa-image text-primary' ?> fs-3 flex-shrink-0" aria-hidden="true"></i>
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

          <div class="alert alert-info d-flex gap-3 small mt-4 mb-0" role="note">
            <i class="fa-solid fa-shield-halved fs-5" aria-hidden="true"></i>
            <?php if ($role === 'admin' || $role === 'satgas'): ?>
              <div><strong>Jaga kerahasiaan.</strong> Gunakan informasi laporan hanya untuk proses verifikasi dan penanganan.</div>
            <?php else: ?>
              <div><strong>Jaga kerahasiaan tiket.</strong> Jangan bagikan informasi laporan ini kepada orang lain.</div>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($role === 'admin'): ?>
          <div class="tab-pane fade <?= $activeDetailTab === 'kelola' ? 'show active' : '' ?>" id="kelola" role="tabpanel" aria-labelledby="kelola-tab" tabindex="0">
            <h2 class="h5 fw-bold mb-3">Kelola Kasus</h2>
            <form action="<?= escape_html($caseMgmtAction) ?>" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="admin_update_case">
              <input type="hidden" name="id_report" value="<?= (int) $report['id_report'] ?>">
              <input type="hidden" name="ticket" value="<?= escape_html($ticketCode) ?>">
              <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                  <label class="form-label small fw-semibold" for="assigned-staff">Satgas penanggung jawab</label>
                  <div class="input-group">
                    <span class="input-group-text" aria-hidden="true"><i class="fa-solid fa-user-shield"></i></span>
                    <select class="form-select" id="assigned-staff" name="id_assignee">
                      <option value="">Belum ditugaskan</option>
                      <?php foreach ($satgasList as $satgas):
                        $satgasId = (int) $satgas['id_user'];
                        $selected = $currentAssignment !== null && (int) $currentAssignment['id_assignee'] === $satgasId;
                      ?>
                        <option value="<?= $satgasId ?>"<?= $selected ? ' selected' : '' ?>>
                          <?= escape_html((string) ($satgas['name'] ?: $satgas['email'])) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-12 col-md-6">
                  <label class="form-label small fw-semibold" for="admin-status">Status laporan</label>
                  <select class="form-select" id="admin-status" name="id_status" required>
                    <?php foreach ($statuses as $statusRow): ?>
                      <option value="<?= (int) $statusRow['id_status'] ?>"<?= (int) $statusRow['id_status'] === $currentStatusId ? ' selected' : '' ?>>
                        <?= escape_html((string) $statusRow['status_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <h3 class="h6 fw-bold mb-2">Checklist Verifikasi</h3>
              <div class="row g-2 mb-4">
                <div class="col-12 col-md-4">
                  <label class="border rounded-3 p-3 h-100 d-flex align-items-start gap-2">
                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="checks[]" value="informasi"<?= $latestVerif && (int) $latestVerif['is_info_complete'] === 1 ? ' checked' : '' ?>>
                    <span>
                      <span class="small fw-semibold d-block">Informasi laporan lengkap</span>
                      <span class="small text-body-secondary d-block mt-1">Cek kategori, waktu, lokasi, dan kronologi laporan sudah terisi.</span>
                    </span>
                  </label>
                </div>
                <div class="col-12 col-md-4">
                  <label class="border rounded-3 p-3 h-100 d-flex align-items-start gap-2">
                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="checks[]" value="bukti"<?= $latestVerif && (int) $latestVerif['is_evidence_checked'] === 1 ? ' checked' : '' ?>>
                    <span>
                      <span class="small fw-semibold d-block">Bukti pendukung diperiksa</span>
                      <span class="small text-body-secondary d-block mt-1">Pastikan lampiran dapat dibuka, terbaca, dan relevan dengan laporan.</span>
                    </span>
                  </label>
                </div>
                <div class="col-12 col-md-4">
                  <label class="border rounded-3 p-3 h-100 d-flex align-items-start gap-2">
                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="checks[]" value="kronologi"<?= $latestVerif && (int) $latestVerif['is_consistency_checked'] === 1 ? ' checked' : '' ?>>
                    <span>
                      <span class="small fw-semibold d-block">Konsistensi keterangan diperiksa</span>
                      <span class="small text-body-secondary d-block mt-1">Cocokkan kronologi dengan bukti dan rincian laporan.</span>
                    </span>
                  </label>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold" for="admin-verification-note">Catatan penanganan <span class="text-danger">*</span></label>
                <textarea class="form-control" id="admin-verification-note" name="verification_notes" rows="3" maxlength="500" required></textarea>
              </div>
              <div class="d-flex justify-content-end">
                <button class="btn btn-primary" type="submit"><i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>Simpan Perubahan</button>
              </div>
            </form>
          </div>
        <?php elseif ($role === 'satgas'): ?>
          <div class="tab-pane fade <?= $activeDetailTab === 'kelola' ? 'show active' : '' ?>" id="kelola" role="tabpanel" aria-labelledby="kelola-tab" tabindex="0">
            <h2 class="h5 fw-bold mb-3">Kelola Kasus</h2>
            <form action="<?= escape_html($caseMgmtAction) ?>" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="satgas_update_case">
              <input type="hidden" name="id_report" value="<?= (int) $report['id_report'] ?>">
              <input type="hidden" name="ticket" value="<?= escape_html($ticketCode) ?>">
              <?php
              $defaultSelectStatusId = $currentStatusId;
              if (strcasecmp((string) $report['status_name'], 'Diterima') === 0) {
                  foreach ($statuses as $candidateStatus) {
                      if (strcasecmp((string) $candidateStatus['status_name'], 'Diverifikasi') === 0) {
                          $defaultSelectStatusId = (int) $candidateStatus['id_status'];
                          break;
                      }
                  }
              }
              ?>
              <div class="row g-3">
                <div class="col-12 col-md-6">
                  <label class="form-label small fw-semibold" for="case-status">Status penanganan</label>
                  <select class="form-select" id="case-status" name="id_status" required>
                    <?php foreach ($statuses as $statusRow): ?>
                      <option value="<?= (int) $statusRow['id_status'] ?>"<?= (int) $statusRow['id_status'] === $defaultSelectStatusId ? ' selected' : '' ?>>
                        <?= escape_html((string) $statusRow['status_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-12 col-md-6">
                  <label class="form-label small fw-semibold" for="case-urgency">Tingkat urgensi</label>
                  <select class="form-select" id="case-urgency" name="id_concern_level" required>
                    <?php foreach ($concernLevels as $concernLevel): ?>
                      <option value="<?= (int) $concernLevel['id_concern_level'] ?>"<?= (int) $concernLevel['level_value'] === $levelValue ? ' selected' : '' ?>>
                        <?= (int) $concernLevel['level_value'] ?> / 5 (<?= escape_html((string) $concernLevel['level_name']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold" for="verification-note">Catatan penanganan</label>
                  <textarea class="form-control" id="verification-note" name="verification_notes" rows="3" maxlength="500" required placeholder="Tuliskan hasil pemeriksaan atau informasi yang perlu diklarifikasi..."></textarea>
                </div>
                <div class="col-12 d-flex justify-content-end">
                  <button class="btn btn-primary" type="submit" name="verification_result" value="verified"><i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>Simpan Perubahan</button>
                </div>
              </div>
            </form>
          </div>
        <?php endif; ?>

        <?php if ($role === 'admin' || $role === 'satgas'): ?>
          <div class="tab-pane fade <?= $activeDetailTab === 'riwayat' ? 'show active' : '' ?>" id="riwayat" role="tabpanel" aria-labelledby="riwayat-tab" tabindex="0">
            <h2 class="h5 fw-bold mb-3">Riwayat</h2>
            <?php if (count($verifications) === 0): ?>
              <p class="small text-body-secondary mb-0">Belum ada riwayat penanganan.</p>
            <?php else: ?>
              <div class="list-group list-group-flush border rounded-3">
                <?php foreach ($verifications as $verif): ?>
                  <?php
                  $historyResult = (string) ($verif['verification_result'] ?? '');
                  $isAdminChecklist = strtolower((string) ($verif['verifier_role'] ?? '')) === 'admin';
                  $historyResultBadgeClass = $historyResult === 'verified'
                      ? 'text-bg-success'
                      : ($historyResult === 'checklist_updated' ? 'text-bg-light text-body-secondary' : 'text-bg-warning');
                  $historyResultLabel = $historyResult === 'verified'
                      ? 'Terverifikasi'
                      : ($historyResult === 'checklist_updated' ? 'Checklist diperbarui' : 'Butuh Klarifikasi');
                  ?>
                  <article class="list-group-item p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                      <div class="d-flex align-items-center gap-2">
                        <strong class="small"><?= escape_html((string) $verif['verifier_name']) ?></strong>
                        <span class="badge text-bg-light text-body-secondary"><?= escape_html((string) $verif['verifier_role']) ?></span>
                      </div>
                      <time class="small text-body-secondary" datetime="<?= escape_html((string) $verif['verified_at']) ?>">
                        <?= escape_html(tracking_format_indonesian_date((string) $verif['verified_at'], true)) ?>
                      </time>
                    </div>
                    <?php if ($isAdminChecklist): ?>
                      <span class="badge <?= escape_html($historyResultBadgeClass) ?>">
                        <?= escape_html($historyResultLabel) ?>
                      </span>
                      <div class="d-flex flex-wrap gap-2 my-2 small">
                        <span class="badge <?= (int) ($verif['is_info_complete'] ?? 0) === 1 ? 'text-bg-success' : 'text-bg-light text-body-secondary' ?>">Informasi lengkap</span>
                        <span class="badge <?= (int) ($verif['is_evidence_checked'] ?? 0) === 1 ? 'text-bg-success' : 'text-bg-light text-body-secondary' ?>">Bukti diperiksa</span>
                        <span class="badge <?= (int) ($verif['is_consistency_checked'] ?? 0) === 1 ? 'text-bg-success' : 'text-bg-light text-body-secondary' ?>">Konsistensi diperiksa</span>
                      </div>
                    <?php endif; ?>
                    <p class="small text-body-secondary mb-0"><?= nl2br(escape_html((string) ($verif['verification_notes'] ?? ''))) ?></p>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <?php if ($canViewConversation):
          $conversationContactName = $role === 'satgas'
              ? (is_string($report['reporter_name'] ?? null) && $report['reporter_name'] !== ''
                  ? $report['reporter_name']
                  : 'Pelapor anonim')
              : 'Petugas PPKS';
          $conversationContactRole = $role === 'satgas'
              ? 'Pelapor'
              : ($assigneeName !== null
                  ? 'Ditangani oleh ' . $assigneeName
                  : 'Menunggu penugasan petugas');
          $conversationContactIcon = $role === 'satgas' ? 'fa-user' : 'fa-user-shield';
        ?>
          <div class="tab-pane fade <?= $activeDetailTab === 'percakapan' ? 'show active' : '' ?>" id="percakapan" role="tabpanel" aria-labelledby="percakapan-tab" tabindex="0">
            <section aria-labelledby="conversation-title">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom pb-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                  <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                    <i class="fa-solid <?= escape_html($conversationContactIcon) ?>" aria-hidden="true"></i>
                  </span>
                  <div>
                    <h2 class="h6 fw-bold mb-1" id="conversation-title"><?= escape_html($conversationContactName) ?></h2>
                    <span class="small text-body-secondary"><?= escape_html($conversationContactRole) ?></span>
                  </div>
                </div>
              </div>

              <div class="border rounded-4 bg-body-tertiary p-3 p-md-4 mb-3" aria-label="Contoh tampilan pesan chat">
                <div class="d-flex justify-content-start mb-3">
                  <article class="bg-white border rounded-4 rounded-bottom-start-0 px-3 py-2" style="max-width: min(85%, 32rem);">
                    <p class="small mb-1"><?php if ($role === 'satgas'): ?>Apakah ada informasi tambahan yang perlu saya ketahui terkait laporan ini?<?php else: ?>Kami sedang meninjau laporan Anda. Jika ada informasi tambahan, silakan sampaikan di sini.<?php endif; ?></p>
                    <time class="d-block text-end text-body-secondary" style="font-size: .75rem;">09.30</time>
                  </article>
                </div>
                <div class="d-flex justify-content-end">
                  <article class="bg-primary text-white rounded-4 rounded-bottom-end-0 px-3 py-2" style="max-width: min(85%, 32rem);">
                    <p class="small mb-1"><?php if ($role === 'satgas'): ?>Terima kasih, saya akan menindaklanjuti laporan ini dan memberi kabar melalui percakapan ini.<?php else: ?>Terima kasih atas informasinya. Saya akan mengirimkan detail tambahan jika diperlukan.<?php endif; ?></p>
                    <time class="d-block text-end text-white-50" style="font-size: .75rem;">09.32</time>
                  </article>
                </div>
              </div>

              <div class="alert alert-info d-flex gap-2 small mb-3" role="note">
                <i class="fa-solid fa-circle-info mt-1" aria-hidden="true"></i>
                <span>Pesan di atas hanya contoh tampilan. Pengiriman dan penyimpanan pesan belum tersedia.</span>
              </div>

              <div class="input-group">
                <label class="visually-hidden" for="conversation-message">Tulis pesan</label>
                <input class="form-control" id="conversation-message" type="text" placeholder="Tulis pesan..." disabled aria-describedby="conversation-status">
                <button class="btn btn-primary" type="button" disabled aria-label="Kirim pesan">
                  <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                </button>
              </div>
              <p class="small text-body-secondary mt-2 mb-0" id="conversation-status">Kolom pesan akan dapat digunakan setelah fitur chat aktif.</p>
            </section>
          </div>
        <?php endif; ?>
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
