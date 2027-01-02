<?php
require_once __DIR__ . '/../../backend/includes/session.php';
start_session();

$isSelfProfile = is_string($_GET['page'] ?? null) && $_GET['page'] === 'edit-profil';
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role(
        $isSelfProfile ? ['Admin', 'Satgas', 'Pelapor'] : 'Admin',
        '../../?page=login'
    );
}

require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/request.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

$formErrors = $_SESSION['user_mgmt_errors'] ?? [];
$oldInput = $_SESSION['user_mgmt_old'] ?? [];
unset($_SESSION['user_mgmt_errors'], $_SESSION['user_mgmt_old']);
if (!is_array($formErrors)) {
    $formErrors = [];
}
if (!is_array($oldInput)) {
    $oldInput = [];
}

$rawId = get_input('id');
$isEdit = !$isSelfProfile && is_valid_int($rawId, 1);
$editUser = null;
$roles = [];
$authenticatedUser = $isSelfProfile ? get_authenticated_user() : null;

try {
    $pdo = getDBConnection();
    if ($isSelfProfile) {
        $profileStatement = $pdo->prepare(
            'SELECT u.id_user, u.name, u.email, u.identity_number
             FROM users u
             INNER JOIN roles r ON r.id_role = u.id_role
             WHERE u.id_user = :id_user
               AND u.account_status = :account_status
               AND r.role_name = :role_name
             LIMIT 1'
        );
        $profileStatement->execute([
            'id_user' => (int) ($authenticatedUser['id_user'] ?? 0),
            'account_status' => 'active',
            'role_name' => (string) ($authenticatedUser['role'] ?? ''),
        ]);
        $editUser = $profileStatement->fetch() ?: null;

        if ($editUser === null) {
            unset($_SESSION['user']);
            $_SESSION['auth_error'] = 'Akun tidak lagi aktif. Silakan masuk kembali.';
            tracking_redirect_to('login');
        }
    } else {
        $roles = $pdo->query('SELECT id_role, role_name FROM roles ORDER BY id_role ASC')->fetchAll();
    }

    if ($isEdit) {
        $stmt = $pdo->prepare(
            'SELECT id_user, id_role, name, email, identity_number, account_status
             FROM users WHERE id_user = :id_user LIMIT 1'
        );
        $stmt->execute(['id_user' => (int) $rawId]);
        $editUser = $stmt->fetch() ?: null;
        if ($editUser === null) {
            tracking_redirect_to('manajemen-pengguna');
        }
    }
} catch (Throwable $exception) {
    error_log('Load user form failed: ' . $exception->getMessage());
    if ($isSelfProfile) {
        http_response_code(503);
        exit('Profil tidak dapat dimuat saat ini. Silakan coba lagi nanti.');
    }
    tracking_redirect_to('manajemen-pengguna');
}

$val = static function (string $key, string $default = '') use ($oldInput, $editUser): string {
    if (isset($oldInput[$key]) && is_string($oldInput[$key])) {
        return $oldInput[$key];
    }
    if (is_array($editUser) && array_key_exists($key, $editUser) && $editUser[$key] !== null) {
        return (string) $editUser[$key];
    }
    return $default;
};

$userMgmtAction = tracking_project_base_path() . '/backend/processes/user_management.php';
$pageHeading = $isSelfProfile ? 'Edit Profil' : ($isEdit ? 'Edit Pengguna' : 'Tambah Pengguna Baru');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escape_html($pageHeading) ?> - RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>

  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="mb-4">
          <a href="<?= $isSelfProfile ? '?page=dashboard' : '?page=manajemen-pengguna' ?>" class="small text-secondary text-decoration-none">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i><?= $isSelfProfile ? 'Kembali ke Dashboard' : 'Kembali ke Manajemen Pengguna' ?>
          </a>
          <h1 class="h3 fw-bold mt-3 mb-1"><?= escape_html($pageHeading) ?></h1>
        </div>

        <?php if (count($formErrors) > 0): ?>
          <div class="alert alert-danger small" role="alert">
            <ul class="mb-0 ps-3">
              <?php foreach ($formErrors as $err): ?>
                <li><?= escape_html((string) $err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <section class="card border-0 shadow-sm rounded-4 p-4">
          <form action="<?= escape_html($userMgmtAction) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $isSelfProfile ? 'update_profile' : ($isEdit ? 'update_user' : 'create_user') ?>">
            <?php if ($isEdit): ?>
              <input type="hidden" name="id_user" value="<?= (int) $editUser['id_user'] ?>">
            <?php endif; ?>

            <div class="mb-3">
              <label for="user-name" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" id="user-name" name="name" class="form-control" value="<?= escape_html($val('name')) ?>" maxlength="100" required>
            </div>

            <div class="mb-3">
              <label for="user-email" class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
              <input type="email" id="user-email" name="email" class="form-control" value="<?= escape_html($val('email')) ?>" maxlength="100" required>
            </div>

            <?php if (!$isSelfProfile): ?>
            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="user-role" class="form-label small fw-semibold">Role <span class="text-danger">*</span></label>
                <select id="user-role" name="id_role" class="form-select" required>
                  <option value="">Pilih role</option>
                  <?php foreach ($roles as $r): ?>
                    <option value="<?= (int) $r['id_role'] ?>"<?= $val('id_role') === (string) $r['id_role'] ? ' selected' : '' ?>>
                      <?= escape_html((string) $r['role_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12 col-md-6">
                <label for="user-status" class="form-label small fw-semibold">Status Akun <span class="text-danger">*</span></label>
                <select id="user-status" name="account_status" class="form-select" required>
                  <option value="active"<?= $val('account_status', 'active') === 'active' ? ' selected' : '' ?>>Aktif</option>
                  <option value="inactive"<?= $val('account_status') === 'inactive' ? ' selected' : '' ?>>Nonaktif</option>
                </select>
              </div>
            </div>
            <?php endif; ?>

            <div class="mb-3">
              <label for="user-identity" class="form-label small fw-semibold">NIM / NIP <span class="text-body-secondary">(Opsional)</span></label>
              <input type="text" id="user-identity" name="identity_number" class="form-control" value="<?= escape_html($val('identity_number')) ?>" maxlength="50">
            </div>

            <?php if ($isSelfProfile): ?>
              <p class="small text-body-secondary">Password saat ini: <span class="fw-semibold" aria-label="Password disembunyikan">••••••••</span></p>
              <div class="mb-3">
                <label for="current-password" class="form-label small fw-semibold">Password saat ini <span class="text-body-secondary">(Wajib jika mengubah password)</span></label>
                <input type="password" id="current-password" name="current_password" class="form-control" maxlength="100" autocomplete="current-password">
              </div>
              <div class="mb-4">
                <label for="user-password" class="form-label small fw-semibold">Password baru <span class="text-body-secondary">(Opsional)</span></label>
                <input type="password" id="user-password" name="password" class="form-control" minlength="8" maxlength="100" autocomplete="new-password">
                <div class="form-text">Minimal 8 karakter. Kosongkan jika tidak ingin mengubah password.</div>
              </div>
              <div class="mb-4">
                <label for="confirm-password" class="form-label small fw-semibold">Konfirmasi password baru</label>
                <input type="password" id="confirm-password" name="confirm_password" class="form-control" maxlength="100" autocomplete="new-password">
              </div>
            <?php else: ?>
            <div class="mb-4">
              <label for="user-password" class="form-label small fw-semibold">
                Password <?= $isEdit ? '<span class="text-body-secondary">(Kosongkan jika tidak ingin mengubah)</span>' : '<span class="text-danger">*</span>' ?>
              </label>
              <input type="password" id="user-password" name="password" class="form-control" minlength="6" maxlength="100"<?= $isEdit ? '' : ' required' ?>>
              <div class="form-text">Minimal 6 karakter. Disimpan dalam bentuk hash aman.</div>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2">
              <a href="<?= $isSelfProfile ? '?page=dashboard' : '?page=manajemen-pengguna' ?>" class="btn btn-outline-secondary">Batal</a>
              <button type="submit" class="btn btn-primary flex-fill">
                <i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>
                <?= $isSelfProfile || $isEdit ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
              </button>
            </div>
          </form>
        </section>
      </div>
    </div>
  </main>

  <div id="app-footer"></div>
</body>
</html>
