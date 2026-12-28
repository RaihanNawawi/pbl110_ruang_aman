<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Satgas', '../../?page=login-satgas');
}

require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/dashboard_data.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

start_session();

$satgasUser = get_authenticated_user();
$satgasId = (int) $satgasUser['id_user'];

$flashSuccess = $_SESSION['case_mgmt_success'] ?? null;
$flashError = $_SESSION['case_mgmt_error'] ?? null;
unset($_SESSION['case_mgmt_success'], $_SESSION['case_mgmt_error']);

$requestedTicket = isset($_GET['ticket']) && is_string($_GET['ticket']) ? strtoupper(trim($_GET['ticket'])) : '';
$report = null;
$concernLevels = [];
$verifications = [];

try {
    $pdo = getDBConnection();

    if ($requestedTicket !== '') {
        $stmt = $pdo->prepare(
            'SELECT r.id_report
             FROM reports r
             INNER JOIN assignments a ON a.id_report = r.id_report
             WHERE r.ticket_code = :ticket
               AND a.id_assignee = :id_assignee
               AND a.unassigned_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([
            'ticket' => $requestedTicket,
            'id_assignee' => $satgasId,
        ]);
        $reportId = $stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare(
            'SELECT a.id_report
             FROM assignments a
             WHERE a.id_assignee = :id_assignee
               AND a.unassigned_at IS NULL
             ORDER BY a.assigned_at DESC
             LIMIT 1'
        );
        $stmt->execute(['id_assignee' => $satgasId]);
        $reportId = $stmt->fetchColumn();
    }

    if ($reportId === false) {
        tracking_redirect_to('dashboard-satgas');
    }

    $report = tracking_fetch_report_detail($pdo, (int) $reportId);
    if ($report === null) {
        tracking_redirect_to('dashboard-satgas');
    }

    $concernLevels = $pdo->query(
        'SELECT id_concern_level, level_value, level_name
         FROM concern_level
         ORDER BY level_value ASC'
    )->fetchAll();

    $verifStmt = $pdo->prepare(
        'SELECT rv.*, u.name AS verifier_name
         FROM report_verifications rv
         INNER JOIN users u ON u.id_user = rv.verified_by
         WHERE rv.id_report = :id_report
         ORDER BY rv.verified_at DESC'
    );
    $verifStmt->execute(['id_report' => (int) $reportId]);
    $verifications = $verifStmt->fetchAll();
} catch (Throwable $exception) {
    error_log('Satgas detail laporan failed: ' . $exception->getMessage());
    tracking_redirect_to('dashboard-satgas');
}

$ticketCode = (string) $report['ticket_code'];
$isIdentified = ($report['report_mode'] ?? '') === 'identified';
$statusMeta = dashboard_status_meta((string) $report['status_name']);
$levelValue = (int) $report['level_value'];
$urgencyBadgeClass = $levelValue >= 4 ? 'text-bg-danger' : ($levelValue === 3 ? 'text-bg-warning' : 'text-bg-info');

$statuses = $report['statuses'];
$currentStatusId = (int) $report['id_status'];
$totalStatuses = max(count($statuses), 1);
$currentStepIndex = 0;
foreach ($statuses as $idx => $sRow) {
    if ((int) $sRow['id_status'] === $currentStatusId) {
        $currentStepIndex = $idx;
        break;
    }
}
$progressPercent = (int) round((($currentStepIndex + 1) / $totalStatuses) * 100);
$evidences = $report['evidences'];
$caseMgmtAction = tracking_project_base_path() . '/backend/processes/case_management.php';
$evidenceEndpointBase = tracking_project_base_path() . '/backend/processes/evidence.php';
$latestVerif = $verifications[0] ?? null;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Detail Laporan Satgas | RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>
  <main class="container py-4">
    <nav class="nav nav-pills gap-2 mb-4" aria-label="Navigasi Satgas">
      <a class="nav-link text-secondary bg-white shadow-sm" href="?page=dashboard-satgas"><i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>Dashboard</a>
    </nav>
    <div class="mb-4">
      <a href="?page=dashboard-satgas#daftar-laporan" class="small text-secondary text-decoration-none"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Dashboard</a>
      <h1 class="h3 fw-bold mt-3 mb-1">Detail Laporan</h1>
      <p class="text-body-secondary mb-0">Periksa informasi dan bukti, lalu lakukan verifikasi serta tindak lanjut.</p>
    </div>

    <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
      <div class="alert alert-success small" role="alert"><?= escape_html($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (is_string($flashError) && $flashError !== ''): ?>
      <div class="alert alert-danger small" role="alert"><?= escape_html($flashError) ?></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm rounded-4 mb-3" aria-label="Ringkasan laporan">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
          <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <i class="fa-regular fa-file-lines text-primary fs-4" aria-hidden="true"></i>
              <h2 class="h5 font-monospace fw-bold mb-0"><?= escape_html($ticketCode) ?></h2>
              <button type="button" class="btn btn-sm btn-outline-secondary" id="copy-ticket-btn" data-ticket="<?= escape_html($ticketCode) ?>" aria-label="Salin nomor tiket"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
              <span class="badge rounded-pill <?= escape_html($statusMeta['badge_class']) ?>"><?= escape_html((string) $report['status_name']) ?></span>
            </div>
            <p class="small text-body-secondary mb-2">Dilaporkan pada <?= escape_html(tracking_format_indonesian_date((string) $report['created_at'], true)) ?></p>
            <p class="small text-body-secondary mb-0"><?= escape_html((string) $report['category_name']) ?> <span class="mx-1">·</span> <?= escape_html((string) $report['location_name']) ?></p>
          </div>
          <div class="text-md-end">
            <div class="small text-body-secondary mb-1">Tingkat urgensi/keparahan</div>
            <span class="badge rounded-pill <?= escape_html($urgencyBadgeClass) ?> fs-6"><?= $levelValue ?> / 5 · <?= escape_html((string) $report['level_name']) ?></span>
          </div>
        </div>
      </div>
    </section>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="status-laporan">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <h2 class="h6 fw-bold mb-0" id="status-laporan">Status Laporan</h2>
        </div>
        <div class="progress mb-3" role="progressbar" aria-label="Progres penanganan laporan" aria-valuenow="<?= $progressPercent ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:<?= $progressPercent ?>%"></div></div>
        <ol class="row row-cols-2 row-cols-md-4 g-3 list-unstyled text-center mb-0">
          <?php foreach ($statuses as $idx => $sRow):
            $isCompleted = $idx < $currentStepIndex || ($idx === $currentStepIndex && $idx === $totalStatuses - 1);
            $isCurrent = $idx === $currentStepIndex && !$isCompleted;
          ?>
            <li class="col"<?= $isCurrent ? ' aria-current="step"' : '' ?>>
              <?php if ($isCompleted): ?>
                <span class="badge rounded-pill text-bg-success mb-2"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                <div class="small fw-semibold"><?= escape_html((string) $sRow['status_name']) ?></div>
              <?php elseif ($isCurrent): ?>
                <span class="badge rounded-pill text-bg-primary mb-2"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                <div class="small fw-semibold text-primary"><?= escape_html((string) $sRow['status_name']) ?></div>
              <?php else: ?>
                <span class="badge rounded-pill text-bg-secondary mb-2"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
                <div class="small text-body-secondary"><?= escape_html((string) $sRow['status_name']) ?></div>
                <div class="small text-body-secondary">Menunggu proses</div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </section>

    <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <nav class="nav nav-tabs flex-nowrap overflow-x-auto px-3 pt-2" role="tablist" aria-label="Detail laporan Satgas">
        <button class="nav-link active text-nowrap" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab" aria-controls="info" aria-selected="true"><i class="fa-regular fa-file-lines me-1" aria-hidden="true"></i>Informasi</button>
        <button class="nav-link text-nowrap" id="lampiran-tab" data-bs-toggle="tab" data-bs-target="#lampiran" type="button" role="tab" aria-controls="lampiran" aria-selected="false"><i class="fa-solid fa-paperclip me-1" aria-hidden="true"></i>Lampiran <span class="badge rounded-pill text-bg-secondary ms-1"><?= count($evidences) ?></span></button>
        <button class="nav-link text-nowrap" id="verifikasi-tab" data-bs-toggle="tab" data-bs-target="#verifikasi" type="button" role="tab" aria-controls="verifikasi" aria-selected="false"><i class="fa-solid fa-clipboard-check me-1" aria-hidden="true"></i>Verifikasi &amp; Penanganan</button>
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
              <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Email pelapor</dt>
              <dd class="col-7 col-md-9 py-2 border-bottom mb-0 text-break"><?= escape_html((string) ($report['reporter_email'] ?? '-')) ?></dd>
            <?php endif; ?>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori kasus</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) $report['category_name']) ?></dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Tanggal kejadian</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html(tracking_format_indonesian_date((string) $report['incident_date'])) ?></dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Lokasi kejadian</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) $report['location_name']) ?></dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori pelaku</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) $report['perpetrator_category']) ?></dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Informasi pelaku</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0 text-break"><?= escape_html((string) ($report['perpetrator_description'] ?? '-')) ?></dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Urgensi/keparahan</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $levelValue ?> dari 5 — <?= escape_html((string) $report['level_name']) ?></dd>
          </dl>
          <h3 class="h6 fw-bold mt-4 mb-2">Kronologi Kejadian</h3>
          <p class="small text-body-secondary text-break mb-0"><?= nl2br(escape_html((string) $report['chronology'])) ?></p>
          <div class="alert alert-info d-flex gap-3 small mt-4 mb-0" role="note"><i class="fa-solid fa-shield-halved fs-5" aria-hidden="true"></i><div><strong>Jaga kerahasiaan.</strong> Gunakan informasi laporan hanya untuk proses verifikasi dan penanganan.</div></div>
        </div>

        <div class="tab-pane fade" id="lampiran" role="tabpanel" aria-labelledby="lampiran-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-3">Bukti Pendukung</h2>
          <?php if (count($evidences) === 0): ?>
            <p class="small text-body-secondary mb-0">Belum ada berkas bukti pendukung pada laporan ini.</p>
          <?php else: ?>
            <div class="row g-3">
              <?php foreach ($evidences as $evidence):
                $evId = (int) $evidence['id_evidence'];
                $fileName = (string) $evidence['file_name'];
                $isPdf = ($evidence['file_type'] ?? '') === 'application/pdf' || strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) === 'pdf';
                $sizeLabel = tracking_format_file_size(isset($evidence['file_size']) ? (int) $evidence['file_size'] : null);
              ?>
                <div class="col-12 col-md-6">
                  <div class="d-flex align-items-center gap-3 border rounded-3 p-3">
                    <i class="fa-regular <?= $isPdf ? 'fa-file-pdf text-danger' : 'fa-image text-primary' ?> fs-3" aria-hidden="true"></i>
                    <div class="flex-grow-1 overflow-hidden">
                      <div class="fw-semibold text-truncate"><?= escape_html($fileName) ?></div>
                      <div class="small text-body-secondary"><?= $isPdf ? 'PDF' : 'Gambar' ?> · <?= escape_html($sizeLabel) ?></div>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                      <a class="btn btn-sm btn-outline-primary" href="<?= escape_html($evidenceEndpointBase . '?id=' . $evId) ?>" target="_blank" rel="noopener" aria-label="Buka <?= escape_html($fileName) ?>"><i class="fa-regular fa-eye" aria-hidden="true"></i></a>
                      <a class="btn btn-sm btn-outline-secondary" href="<?= escape_html($evidenceEndpointBase . '?id=' . $evId . '&download=1') ?>" aria-label="Unduh <?= escape_html($fileName) ?>"><i class="fa-solid fa-download" aria-hidden="true"></i></a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="verifikasi" role="tabpanel" aria-labelledby="verifikasi-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-1">Verifikasi &amp; Penanganan</h2>
          <p class="small text-body-secondary mb-3">Tandai informasi yang telah ditinjau dan catat hasil pemeriksaan.</p>
          <form action="<?= escape_html($caseMgmtAction) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="satgas_update_case">
            <input type="hidden" name="id_report" value="<?= (int) $report['id_report'] ?>">
            <input type="hidden" name="ticket" value="<?= escape_html($ticketCode) ?>">
            <div class="list-group mb-4">
              <label class="list-group-item d-flex gap-3">
                <input class="form-check-input flex-shrink-0" type="checkbox" name="checks[]" value="informasi"<?= $latestVerif && (int) $latestVerif['is_info_complete'] === 1 ? ' checked' : '' ?>>
                <span><strong>Informasi laporan lengkap</strong><span class="d-block small text-body-secondary">Kategori, tanggal, lokasi, dan kronologi telah diperiksa.</span></span>
              </label>
              <label class="list-group-item d-flex gap-3">
                <input class="form-check-input flex-shrink-0" type="checkbox" name="checks[]" value="bukti"<?= $latestVerif && (int) $latestVerif['is_evidence_checked'] === 1 ? ' checked' : '' ?>>
                <span><strong>Bukti pendukung telah diperiksa</strong><span class="d-block small text-body-secondary">Lampiran dapat diakses dan sesuai dengan keterangan.</span></span>
              </label>
              <label class="list-group-item d-flex gap-3">
                <input class="form-check-input flex-shrink-0" type="checkbox" name="checks[]" value="kronologi"<?= $latestVerif && (int) $latestVerif['is_consistency_checked'] === 1 ? ' checked' : '' ?>>
                <span><strong>Konsistensi keterangan diperiksa</strong><span class="d-block small text-body-secondary">Tentukan apakah diperlukan klarifikasi tambahan.</span></span>
              </label>
            </div>
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold" for="case-status">Status penanganan</label>
                <select class="form-select" id="case-status" name="id_status" required>
                  <?php
                  $defaultSelectStatusId = $currentStatusId;
                  if (strcasecmp((string) $report['status_name'], 'Diterima') === 0) {
                      foreach ($statuses as $sCandidate) {
                          if (strcasecmp((string) $sCandidate['status_name'], 'Diverifikasi') === 0) {
                              $defaultSelectStatusId = (int) $sCandidate['id_status'];
                              break;
                          }
                      }
                  }
                  foreach ($statuses as $sRow): ?>
                    <option value="<?= (int) $sRow['id_status'] ?>"<?= (int) $sRow['id_status'] === $defaultSelectStatusId ? ' selected' : '' ?>>
                      <?= escape_html((string) $sRow['status_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold" for="case-urgency">Tingkat urgensi</label>
                <select class="form-select" id="case-urgency" name="id_concern_level" required>
                  <?php foreach ($concernLevels as $cl): ?>
                    <option value="<?= (int) $cl['id_concern_level'] ?>"<?= (int) $cl['level_value'] === $levelValue ? ' selected' : '' ?>>
                      <?= (int) $cl['level_value'] ?> / 5 (<?= escape_html((string) $cl['level_name']) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold" for="verification-note">Catatan penanganan</label>
                <textarea class="form-control" id="verification-note" name="verification_notes" rows="3" maxlength="500" placeholder="Tuliskan hasil pemeriksaan atau informasi yang perlu diklarifikasi..." required></textarea>
              </div>
              <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                <button class="btn btn-outline-primary flex-fill" type="submit" name="verification_result" value="clarification"><i class="fa-regular fa-circle-question me-1" aria-hidden="true"></i>Minta Informasi Tambahan</button>
                <button class="btn btn-primary flex-fill" type="submit" name="verification_result" value="verified"><i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>Simpan Perubahan</button>
              </div>
            </div>
          </form>

          <?php if (count($verifications) > 0): ?>
            <h3 class="h6 fw-bold mt-4 mb-2">Riwayat Verifikasi</h3>
            <div class="list-group list-group-flush border rounded-3">
              <?php foreach ($verifications as $verif): ?>
                <div class="list-group-item small">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong><?= escape_html((string) $verif['verifier_name']) ?></strong>
                    <span class="text-body-secondary"><?= escape_html(tracking_format_indonesian_date((string) $verif['verified_at'], true)) ?></span>
                  </div>
                  <div class="mb-1">
                    <span class="badge text-bg-<?= ($verif['verification_result'] ?? '') === 'verified' ? 'success' : 'warning' ?>">
                      <?= ($verif['verification_result'] ?? '') === 'verified' ? 'Terverifikasi' : 'Butuh Klarifikasi' ?>
                    </span>
                  </div>
                  <p class="mb-0 text-body-secondary"><?= nl2br(escape_html((string) ($verif['verification_notes'] ?? ''))) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </main>
  <div id="app-footer"></div>
  <script>
    const copyBtn = document.getElementById("copy-ticket-btn");
    if (copyBtn) {
      copyBtn.addEventListener("click", async () => {
        if (!navigator.clipboard) return;
        try {
          await navigator.clipboard.writeText(copyBtn.dataset.ticket || "");
          copyBtn.innerHTML = '<i class="fa-solid fa-check text-success" aria-hidden="true"></i>';
          setTimeout(() => { copyBtn.innerHTML = '<i class="fa-regular fa-copy" aria-hidden="true"></i>'; }, 1500);
        } catch {}
      });
    }
  </script>
</body>
</html>
