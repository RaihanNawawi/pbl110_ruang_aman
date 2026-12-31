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

$formErrors = $_SESSION['education_category_mgmt_errors'] ?? [];
$oldInput = $_SESSION['education_category_mgmt_old'] ?? [];
unset($_SESSION['education_category_mgmt_errors'], $_SESSION['education_category_mgmt_old']);
if (!is_array($formErrors)) {
    $formErrors = [];
}
if (!is_array($oldInput)) {
    $oldInput = [];
}

$rawId = get_input('id');
$isEdit = is_valid_int($rawId, 1);
$editCategory = null;
$redirectToEducationCms = static function (): void {
    $basePath = tracking_project_base_path();
    header(
        'Location: ' . $basePath . '/index.php?' . http_build_query(['page' => 'manajemen-konten', 'tab' => 'education']),
        true,
        302
    );
    exit;
};

if (has_get('id') && !$isEdit) {
    $_SESSION['education_category_mgmt_error'] = 'ID kategori edukasi tidak valid.';
    $redirectToEducationCms();
}

try {
    $pdo = getDBConnection();
    if ($isEdit) {
        $stmt = $pdo->prepare(
            'SELECT id_edu_category, category_name, description
             FROM education_categories
             WHERE id_edu_category = :id_edu_category
             LIMIT 1'
        );
        $stmt->execute(['id_edu_category' => (int) $rawId]);
        $editCategory = $stmt->fetch() ?: null;
        if ($editCategory === null) {
            $_SESSION['education_category_mgmt_error'] = 'Kategori edukasi tidak ditemukan.';
            $redirectToEducationCms();
        }
    }
} catch (Throwable $exception) {
    error_log('Load education category form failed: ' . $exception->getMessage());
    $_SESSION['education_category_mgmt_error'] = 'Gagal memuat formulir kategori edukasi dari database.';
    $redirectToEducationCms();
}

$val = static function (string $key) use ($oldInput, $editCategory): string {
    if (isset($oldInput[$key]) && is_string($oldInput[$key])) {
        return $oldInput[$key];
    }
    if (is_array($editCategory) && isset($editCategory[$key]) && is_string($editCategory[$key])) {
        return $editCategory[$key];
    }
    return '';
};

$categoryMgmtAction = tracking_project_base_path() . '/backend/processes/education_category_management.php';
$pageHeading = $isEdit ? 'Edit Kategori Edukasi' : 'Tambah Kategori Edukasi';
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
          <a href="?page=manajemen-konten&amp;tab=education" class="small text-secondary text-decoration-none">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Manajemen Konten
          </a>
          <h1 class="h3 fw-bold mt-3 mb-1"><?= escape_html($pageHeading) ?></h1>
          <p class="text-body-secondary mb-0">Atur kategori yang digunakan untuk mengelompokkan artikel edukasi.</p>
        </div>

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
          <form action="<?= escape_html($categoryMgmtAction) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $isEdit ? 'update_education_category' : 'create_education_category' ?>">
            <?php if ($isEdit): ?>
              <input type="hidden" name="id_edu_category" value="<?= (int) $editCategory['id_edu_category'] ?>">
            <?php endif; ?>

            <div class="mb-3">
              <label for="category-name" class="form-label small fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
              <input type="text" id="category-name" name="category_name" class="form-control" value="<?= escape_html($val('category_name')) ?>" maxlength="100" required>
            </div>

            <div class="mb-4">
              <label for="category-description" class="form-label small fw-semibold">Deskripsi <span class="text-body-secondary">(Opsional)</span></label>
              <textarea id="category-description" name="description" class="form-control" rows="4" maxlength="255"><?= escape_html($val('description')) ?></textarea>
            </div>

            <div class="d-flex gap-2">
              <a href="?page=manajemen-konten&amp;tab=education" class="btn btn-outline-secondary">Batal</a>
              <button type="submit" class="btn btn-primary flex-fill">
                <i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>
                <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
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
