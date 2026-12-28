<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Admin', '../../?page=login-admin');
}

require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/request.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

start_session();

$flashSuccess = $_SESSION['user_mgmt_success'] ?? null;
$flashError = $_SESSION['user_mgmt_error'] ?? null;
unset($_SESSION['user_mgmt_success'], $_SESSION['user_mgmt_error']);

$rawId = get_input('id');
$userRecord = null;
$reportCount = 0;

try {
    $pdo = getDBConnection();
    if (is_valid_int($rawId, 1)) {
        $stmt = $pdo->prepare(
            'SELECT u.id_user, u.name, u.email, u.identity_number, u.account_status, u.created_at, r.role_name
             FROM users u
             INNER JOIN roles r ON r.id_role = u.id_role
             WHERE u.id_user = :id_user
             LIMIT 1'
        );
        $stmt->execute(['id_user' => (int) $rawId]);
        $userRecord = $stmt->fetch() ?: null;
    }

    if ($userRecord === null) {
        tracking_redirect_to('pengguna-admin');
    }

    $uid = (int) $userRecord['id_user'];
    if (strtolower((string) $userRecord['role_name']) === 'satgas') {
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM assignments WHERE id_assignee = :uid AND unassigned_at IS NULL');
        $cntStmt->execute(['uid' => $uid]);
        $reportCount = (int) $cntStmt->fetchColumn();
    } else {
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE id_user = :uid');
        $cntStmt->execute(['uid' => $uid]);
        $reportCount = (int) $cntStmt->fetchColumn();
    }
} catch (Throwable $exception) {
    error_log('Load user detail failed: ' . $exception->getMessage());
    tracking_redirect_to('pengguna-admin');
}

$isActive = ($userRecord['account_status'] ?? '') === 'active';
$userMgmtAction = tracking_project_base_path() . '/backend/processes/user_management.php';
$currentAdmin = get_authenticated_user();
$isSelf = $currentAdmin !== null && (int) $currentAdmin['id_user'] === (int) $userRecord['id_user'];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Pengguna - Admin RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>

  <main class="container py-4">
    <nav class="nav nav-pills gap-2 mb-4" aria-label="Navigasi Admin">
      <a class="nav-link text-secondary bg-white shadow-sm" href="?page=dashboard-admin">
        <i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>Dashboard
      </a>
      <a class="nav-link active shadow-sm" href="?page=pengguna-admin" aria-current="page">
        <i class="fa-solid fa-users me-1" aria-hidden="true"></i>Manajemen Pengguna
      </a>
    </nav>

    <div class="mb-4">
      <a href="?page=pengguna-admin" class="small text-secondary text-decoration-none">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Manajemen Pengguna
      </a>
      <h1 class="h3 fw-bold mt-3 mb-1">Detail Pengguna</h1>
    </div>

    <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
      <div class="alert alert-success small" role="alert"><?= escape_html($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (is_string($flashError) && $flashError !== ''): ?>
      <div class="alert alert-danger small" role="alert"><?= escape_html($flashError) ?></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm rounded-4 p-4">
      <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 border-bottom pb-3 mb-3">
        <div>
          <h2 class="h4 fw-bold mb-1"><?= escape_html((string) ($userRecord['name'] ?: '-')) ?></h2>
          <div class="d-flex flex-wrap gap-2">
            <span class="badge rounded-pill text-bg-primary"><?= escape_html((string) $userRecord['role_name']) ?></span>
            <span class="badge rounded-pill <?= $isActive ? 'text-bg-success' : 'text-bg-secondary' ?>">
              <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
            </span>
          </div>
        </div>
        <div class="d-flex gap-2">
          <a href="?page=form-pengguna-admin&id=<?= (int) $userRecord['id_user'] ?>" class="btn btn-primary btn-sm">
            <i class="fa-regular fa-pen-to-square me-1" aria-hidden="true"></i>Edit Pengguna
          </a>
          <?php if (!$isSelf): ?>
            <form action="<?= escape_html($userMgmtAction) ?>" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_status">
              <input type="hidden" name="id_user" value="<?= (int) $userRecord['id_user'] ?>">
              <input type="hidden" name="account_status" value="<?= $isActive ? 'inactive' : 'active' ?>">
              <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                <?= $isActive ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <dl class="row g-0 small mb-0">
        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">ID Pengguna</dt>
        <dd class="col-7 col-md-9 py-2 border-bottom mb-0">#<?= (int) $userRecord['id_user'] ?></dd>
        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Email</dt>
        <dd class="col-7 col-md-9 py-2 border-bottom mb-0 text-break"><?= escape_html((string) $userRecord['email']) ?></dd>
        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">NIM / NIP</dt>
        <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) ($userRecord['identity_number'] ?: '-')) ?></dd>
        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Role</dt>
        <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html((string) $userRecord['role_name']) ?></dd>
        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Terdaftar sejak</dt>
        <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= escape_html(tracking_format_indonesian_date((string) $userRecord['created_at'], true)) ?></dd>
        <dt class="col-5 col-md-3 py-2 text-body-secondary fw-normal">
          <?= strtolower((string) $userRecord['role_name']) === 'satgas' ? 'Kasus aktif ditangani' : 'Laporan terhubung' ?>
        </dt>
        <dd class="col-7 col-md-9 py-2 mb-0"><?= $reportCount ?></dd>
      </dl>
    </section>
  </main>

  <div id="app-footer"></div>
</body>
</html>
