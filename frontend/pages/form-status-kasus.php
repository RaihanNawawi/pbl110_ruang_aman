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

$formErrors = $_SESSION['status_mgmt_errors'] ?? [];
$oldInput = $_SESSION['status_mgmt_old'] ?? [];
unset($_SESSION['status_mgmt_errors'], $_SESSION['status_mgmt_old']);
if (!is_array($formErrors)) {
    $formErrors = [];
}
if (!is_array($oldInput)) {
    $oldInput = [];
}

$rawId = get_input('id');
$isEdit = is_valid_int($rawId, 1);
$editStatus = null;
$coreStatusNames = ['diterima', 'diverifikasi', 'diproses', 'selesai'];

if (has_get('id') && !$isEdit) {
    $_SESSION['status_mgmt_error'] = 'ID status tidak valid.';
    tracking_redirect_to('manajemen-konten');
}

try {
    $pdo = getDBConnection();
    if ($isEdit) {
        $stmt = $pdo->prepare(
            'SELECT id_status, status_name, description
             FROM status WHERE id_status = :id_status LIMIT 1'
        );
        $stmt->execute(['id_status' => (int) $rawId]);
        $editStatus = $stmt->fetch() ?: null;
        if ($editStatus === null) {
            $_SESSION['status_mgmt_error'] = 'Status kasus tidak ditemukan.';
            tracking_redirect_to('manajemen-konten');
        }
    }
} catch (Throwable $exception) {
    error_log('Load case status form failed: ' . $exception->getMessage());
    $_SESSION['status_mgmt_error'] = 'Gagal memuat formulir status kasus dari database.';
    tracking_redirect_to('manajemen-konten');
}

$isCoreStatus = is_array($editStatus)
    && in_array(strtolower(trim((string) $editStatus['status_name'])), $coreStatusNames, true);
$val = static function (string $key, string $default = '') use ($oldInput, $editStatus, $isCoreStatus): string {
    if ($key === 'status_name' && $isCoreStatus) {
        return (string) $editStatus['status_name'];
    }
    if (isset($oldInput[$key]) && is_string($oldInput[$key])) {
        return $oldInput[$key];
    }
    if (is_array($editStatus) && array_key_exists($key, $editStatus) && $editStatus[$key] !== null) {
        return (string) $editStatus[$key];
    }
    return $default;
};

$statusMgmtAction = tracking_project_base_path() . '/backend/processes/status_management.php';
$pageHeading = $isEdit ? 'Edit Status Kasus' : 'Tambah Status Kasus';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escape_html($pageHeading) ?> - Admin RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>

  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="mb-4">
          <a href="?page=manajemen-konten&amp;tab=statuses" class="small text-secondary text-decoration-none">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Manajemen Konten
          </a>
          <h1 class="h3 fw-bold mt-3 mb-1"><?= escape_html($pageHeading) ?></h1>
          <p class="text-body-secondary mb-0">Atur status dan deskripsi yang digunakan dalam alur penanganan laporan.</p>
        </div>

        <?php if ($isCoreStatus): ?>
          <div class="alert alert-info small" role="status">
            Nama status inti tidak dapat diubah karena digunakan oleh alur laporan. Deskripsinya tetap dapat diperbarui.
          </div>
        <?php endif; ?>

        <?php if (count($formErrors) > 0): ?>
          <div class="alert alert-danger small" role="alert">
            <ul class="mb-0 ps-3">
              <?php foreach ($formErrors as $error): ?>
                <li><?= escape_html((string) $error) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <section class="card border-0 shadow-sm rounded-4 p-4">
          <form action="<?= escape_html($statusMgmtAction) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $isEdit ? 'update_status' : 'create_status' ?>">
            <?php if ($isEdit): ?>
              <input type="hidden" name="id_status" value="<?= (int) $editStatus['id_status'] ?>">
            <?php endif; ?>

            <div class="mb-3">
              <label for="status-name" class="form-label small fw-semibold">Nama Status <span class="text-danger">*</span></label>
              <input type="text" id="status-name" name="status_name" class="form-control" value="<?= escape_html($val('status_name')) ?>" maxlength="50" required<?= $isCoreStatus ? ' readonly' : '' ?>>
            </div>

            <div class="mb-4">
              <label for="status-description" class="form-label small fw-semibold">Deskripsi <span class="text-danger">*</span></label>
              <textarea id="status-description" name="description" class="form-control" rows="5" maxlength="5000" required><?= escape_html($val('description')) ?></textarea>
              <div class="form-text">Jelaskan arti status dan tindak lanjut yang sedang berlangsung.</div>
            </div>

            <div class="d-flex gap-2">
              <a href="?page=manajemen-konten&amp;tab=statuses" class="btn btn-outline-secondary">Batal</a>
              <button type="submit" class="btn btn-primary flex-fill">
                <i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>
                <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Status' ?>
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
