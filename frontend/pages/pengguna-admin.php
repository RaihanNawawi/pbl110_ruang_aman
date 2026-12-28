<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Admin', '../../?page=login-admin');
}

require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

start_session();

$flashSuccess = $_SESSION['user_mgmt_success'] ?? null;
$flashError = $_SESSION['user_mgmt_error'] ?? null;
unset($_SESSION['user_mgmt_success'], $_SESSION['user_mgmt_error']);

$searchQuery = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$roleFilter = isset($_GET['role']) && is_string($_GET['role']) ? strtolower(trim($_GET['role'])) : '';
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? strtolower(trim($_GET['status'])) : '';

$users = [];
$counts = ['total' => 0, 'admin' => 0, 'satgas' => 0, 'pelapor' => 0];

try {
    $pdo = getDBConnection();

    $countRows = $pdo->query(
        'SELECT LOWER(r.role_name) AS role_slug, COUNT(*) AS cnt
         FROM users u
         INNER JOIN roles r ON r.id_role = u.id_role
         GROUP BY LOWER(r.role_name)'
    )->fetchAll();

    foreach ($countRows as $cRow) {
        $slug = (string) $cRow['role_slug'];
        $cnt = (int) $cRow['cnt'];
        $counts['total'] += $cnt;
        if (isset($counts[$slug])) {
            $counts[$slug] = $cnt;
        }
    }

    $where = [];
    $params = [];

    if ($searchQuery !== '') {
        $where[] = '(u.name LIKE :q OR u.email LIKE :q OR u.identity_number LIKE :q)';
        $params['q'] = '%' . $searchQuery . '%';
    }
    if (in_array($roleFilter, ['admin', 'satgas', 'pelapor'], true)) {
        $where[] = 'LOWER(r.role_name) = :role';
        $params['role'] = $roleFilter;
    }
    if (in_array($statusFilter, ['active', 'inactive'], true)) {
        $where[] = 'u.account_status = :status';
        $params['status'] = $statusFilter;
    }

    $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare(
        'SELECT u.id_user, u.name, u.email, u.identity_number, u.account_status, u.created_at, r.role_name
         FROM users u
         INNER JOIN roles r ON r.id_role = u.id_role'
        . $whereSql
        . ' ORDER BY u.id_user DESC'
    );
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (Throwable $exception) {
    error_log('Load users list failed: ' . $exception->getMessage());
    $flashError = 'Gagal memuat daftar pengguna dari database.';
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manajemen Pengguna - Admin RuangAman</title>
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

    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
      <div>
        <h1 class="h3 fw-bold mb-1">Manajemen Pengguna</h1>
        <p class="text-body-secondary mb-0">Kelola akun Admin, Satgas PPKS, dan Pelapor dari database.</p>
      </div>
      <a href="?page=form-pengguna-admin" class="btn btn-primary text-nowrap">
        <i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>Tambah Pengguna
      </a>
    </div>

    <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
      <div class="alert alert-success small" role="alert"><?= escape_html($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (is_string($flashError) && $flashError !== ''): ?>
      <div class="alert alert-danger small" role="alert"><?= escape_html($flashError) ?></div>
    <?php endif; ?>

    <section class="row g-3 mb-4" aria-label="Ringkasan pengguna">
      <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="small text-body-secondary">Total Pengguna</div><div class="fs-4 fw-bold"><?= $counts['total'] ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="small text-body-secondary">Admin</div><div class="fs-4 fw-bold text-primary"><?= $counts['admin'] ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="small text-body-secondary">Satgas PPKS</div><div class="fs-4 fw-bold text-success"><?= $counts['satgas'] ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3"><div class="small text-body-secondary">Pelapor</div><div class="fs-4 fw-bold text-info"><?= $counts['pelapor'] ?></div></div></div>
    </section>

    <section class="card border-0 shadow-sm rounded-4 mb-4">
      <div class="card-body p-3 p-md-4 border-bottom">
        <form method="get" class="row g-2 align-items-end">
          <input type="hidden" name="page" value="pengguna-admin">
          <div class="col-12 col-md-5">
            <label for="q-user" class="form-label small fw-semibold">Cari nama / email / NIM</label>
            <input type="search" id="q-user" name="q" class="form-control" value="<?= escape_html($searchQuery) ?>" placeholder="Cari pengguna...">
          </div>
          <div class="col-6 col-md-3">
            <label for="role-filter" class="form-label small fw-semibold">Role</label>
            <select id="role-filter" name="role" class="form-select">
              <option value="">Semua Role</option>
              <option value="admin"<?= $roleFilter === 'admin' ? ' selected' : '' ?>>Admin</option>
              <option value="satgas"<?= $roleFilter === 'satgas' ? ' selected' : '' ?>>Satgas</option>
              <option value="pelapor"<?= $roleFilter === 'pelapor' ? ' selected' : '' ?>>Pelapor</option>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <label for="status-filter" class="form-label small fw-semibold">Status</label>
            <select id="status-filter" name="status" class="form-select">
              <option value="">Semua</option>
              <option value="active"<?= $statusFilter === 'active' ? ' selected' : '' ?>>Aktif</option>
              <option value="inactive"<?= $statusFilter === 'inactive' ? ' selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
          <div class="col-12 col-md-2">
            <button type="submit" class="btn btn-outline-primary w-100"><i class="fa-solid fa-filter me-1" aria-hidden="true"></i>Filter</button>
          </div>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th class="ps-4">Pengguna</th>
              <th>Role</th>
              <th>NIM / NIP</th>
              <th>Status</th>
              <th>Terdaftar</th>
              <th class="text-end pe-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($users) === 0): ?>
              <tr><td colspan="6" class="text-center text-body-secondary py-4">Tidak ada pengguna ditemukan.</td></tr>
            <?php else: ?>
              <?php foreach ($users as $u):
                $roleSlug = strtolower((string) $u['role_name']);
                $roleBadge = $roleSlug === 'admin' ? 'text-bg-primary' : ($roleSlug === 'satgas' ? 'text-bg-success' : 'text-bg-info');
                $isActive = ($u['account_status'] ?? '') === 'active';
              ?>
                <tr>
                  <td class="ps-4">
                    <div class="fw-semibold"><?= escape_html((string) ($u['name'] ?: '-')) ?></div>
                    <div class="text-body-secondary text-break"><?= escape_html((string) $u['email']) ?></div>
                  </td>
                  <td><span class="badge rounded-pill <?= $roleBadge ?>"><?= escape_html((string) $u['role_name']) ?></span></td>
                  <td><?= escape_html((string) ($u['identity_number'] ?: '-')) ?></td>
                  <td>
                    <span class="badge rounded-pill <?= $isActive ? 'text-bg-success' : 'text-bg-secondary' ?>">
                      <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                    </span>
                  </td>
                  <td><?= escape_html(tracking_format_indonesian_date((string) $u['created_at'])) ?></td>
                  <td class="text-end pe-4 text-nowrap">
                    <a href="?page=detail-pengguna-admin&id=<?= (int) $u['id_user'] ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                    <a href="?page=form-pengguna-admin&id=<?= (int) $u['id_user'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <div id="app-footer"></div>
</body>
</html>
