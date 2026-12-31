<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Admin', '../../?page=login-admin');
}

require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

start_session();
$currentAdmin = get_authenticated_user();
$currentAdminId = (int) ($currentAdmin['id_user'] ?? 0);
$userMgmtAction = tracking_project_base_path() . '/backend/processes/user_management.php';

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
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
      <div>
        <h1 class="h3 fw-bold mb-1">Manajemen Pengguna</h1>
        <p class="text-body-secondary mb-0">Kelola akun Admin, Satgas PPKS, dan Pelapor dari database.</p>
      </div>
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

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="judul-daftar-pengguna" data-user-list>
      <div class="card-body p-3 p-md-4 border-bottom">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
          <div>
            <h2 class="h5 fw-bold mb-1" id="judul-daftar-pengguna">Daftar Pengguna</h2>
            <p class="small text-body-secondary mb-0">Cari pengguna atau filter berdasarkan role dan status.</p>
          </div>
          <a href="?page=form-pengguna" class="btn btn-primary text-nowrap flex-shrink-0">
            <i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>Tambah Pengguna
          </a>
        </div>
        <form method="get" class="d-flex flex-column flex-sm-row gap-2">
          <input type="hidden" name="page" value="manajemen-pengguna">
          <div class="flex-grow-1">
            <label for="q-user" class="visually-hidden">Cari nama, email, atau NIM</label>
            <input type="search" id="q-user" name="q" class="form-control" value="<?= escape_html($searchQuery) ?>" placeholder="Cari pengguna..." data-user-search>
          </div>
          <button type="button" class="btn btn-outline-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#filter-pengguna">
            <i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Filter
          </button>
          <div class="modal fade" id="filter-pengguna" tabindex="-1" aria-labelledby="judul-filter-pengguna" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content">
                <div class="modal-header">
                  <h2 class="modal-title fs-5" id="judul-filter-pengguna">Filter Pengguna</h2>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                  <div class="mb-3">
                    <label for="role-filter" class="form-label">Role</label>
                    <select id="role-filter" name="role" class="form-select">
                      <option value="">Semua Role</option>
                      <option value="admin"<?= $roleFilter === 'admin' ? ' selected' : '' ?>>Admin</option>
                      <option value="satgas"<?= $roleFilter === 'satgas' ? ' selected' : '' ?>>Satgas PPKS</option>
                      <option value="pelapor"<?= $roleFilter === 'pelapor' ? ' selected' : '' ?>>Pelapor</option>
                    </select>
                  </div>
                  <div>
                    <label for="status-filter" class="form-label">Status</label>
                    <select id="status-filter" name="status" class="form-select">
                      <option value="">Semua Status</option>
                      <option value="active"<?= $statusFilter === 'active' ? ' selected' : '' ?>>Aktif</option>
                      <option value="inactive"<?= $statusFilter === 'inactive' ? ' selected' : '' ?>>Nonaktif</option>
                    </select>
                  </div>
                </div>
                <div class="modal-footer justify-content-between">
                  <a href="?page=manajemen-pengguna<?= $searchQuery !== '' ? '&amp;q=' . rawurlencode($searchQuery) : '' ?>" class="btn btn-outline-secondary">Reset Filter</a>
                  <button type="submit" class="btn btn-primary" data-bs-dismiss="modal">Terapkan Filter</button>
                </div>
              </div>
            </div>
          </div>
        </form>
      </div>

      <div class="list-group list-group-flush">
        <?php foreach ($users as $u):
          $roleSlug = strtolower((string) $u['role_name']);
          $roleBadge = $roleSlug === 'admin' ? 'text-bg-primary' : ($roleSlug === 'satgas' ? 'text-bg-success' : 'text-bg-info');
          $isActive = ($u['account_status'] ?? '') === 'active';
          $searchableUser = implode(' ', [
              (string) ($u['name'] ?? ''),
              (string) ($u['email'] ?? ''),
              (string) ($u['identity_number'] ?? ''),
          ]);
        ?>
          <article class="list-group-item p-3 p-md-4" data-user-row data-user-search="<?= escape_html($searchableUser) ?>">
            <div class="row g-3 align-items-center">
              <div class="col-12 col-sm-6 col-lg-3">
                <div class="small text-body-secondary mb-1">Pengguna</div>
                <h3 class="h6 fw-bold mb-1"><?= escape_html((string) ($u['name'] ?: '-')) ?></h3>
                <div class="small text-body-secondary text-break"><?= escape_html((string) $u['email']) ?></div>
              </div>
              <div class="col-6 col-lg-1">
                <div class="small text-body-secondary mb-1">Role</div>
                <span class="badge rounded-pill <?= $roleBadge ?>"><?= escape_html((string) $u['role_name']) ?></span>
              </div>
              <div class="col-6 col-lg-2">
                <div class="small text-body-secondary mb-1">NIM / NIP</div>
                <span class="small fw-semibold"><?= escape_html((string) ($u['identity_number'] ?: '-')) ?></span>
              </div>
              <div class="col-6 col-lg-1">
                <div class="small text-body-secondary mb-1">Status</div>
                <span class="badge rounded-pill <?= $isActive ? 'text-bg-success' : 'text-bg-secondary' ?>">
                  <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </div>
              <div class="col-6 col-lg-2">
                <div class="small text-body-secondary mb-1">Terdaftar</div>
                <span class="small fw-semibold"><?= escape_html(tracking_format_indonesian_date((string) $u['created_at'])) ?></span>
              </div>
              <div class="col-12 col-lg-auto ms-lg-auto d-flex align-items-center justify-content-end gap-2">
                <a href="?page=detail-pengguna&id=<?= (int) $u['id_user'] ?>" class="btn btn-sm px-1 py-1 text-nowrap btn-outline-primary">Detail</a>
                <a href="?page=form-pengguna&id=<?= (int) $u['id_user'] ?>" class="btn btn-sm px-1 py-1 text-nowrap btn-outline-secondary">Edit</a>
                <?php if ((int) $u['id_user'] !== $currentAdminId): ?>
                  <form action="<?= escape_html($userMgmtAction) ?>" method="post" class="m-0" data-user-delete data-user-name="<?= escape_html((string) ($u['name'] ?: $u['email'])) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="id_user" value="<?= (int) $u['id_user'] ?>">
                    <button type="submit" class="btn btn-sm px-1 py-1 text-nowrap btn-outline-danger" aria-label="Hapus pengguna <?= escape_html((string) ($u['name'] ?: $u['email'])) ?>">
                      <i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i>Hapus
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="<?= count($users) > 0 ? 'd-none ' : '' ?>p-4 text-center text-body-secondary" data-user-empty>
        Tidak ada pengguna ditemukan.
      </div>
    </section>
  </main>

  <div id="app-footer"></div>
  <script type="module" src="frontend/js/user-list.js"></script>
</body>
</html>
