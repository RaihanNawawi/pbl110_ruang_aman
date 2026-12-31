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

$formErrors = $_SESSION['education_content_mgmt_errors'] ?? [];
$oldInput = $_SESSION['education_content_mgmt_old'] ?? [];
unset($_SESSION['education_content_mgmt_errors'], $_SESSION['education_content_mgmt_old']);
if (!is_array($formErrors)) {
    $formErrors = [];
}
if (!is_array($oldInput)) {
    $oldInput = [];
}

$rawId = get_input('id');
$isEdit = is_valid_int($rawId, 1);
$editContent = null;
$educationCategories = [];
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
    $_SESSION['education_content_mgmt_error'] = 'ID artikel tidak valid.';
    $redirectToEducationCms();
}

try {
    $pdo = getDBConnection();
    $educationCategories = $pdo->query(
        'SELECT id_edu_category, category_name
         FROM education_categories
         ORDER BY category_name ASC'
    )->fetchAll();

    if ($isEdit) {
        $stmt = $pdo->prepare(
            'SELECT id_content, id_edu_category, title, slug, content, thumbnail, status
             FROM education_contents
             WHERE id_content = :id_content
             LIMIT 1'
        );
        $stmt->execute(['id_content' => (int) $rawId]);
        $editContent = $stmt->fetch() ?: null;
        if ($editContent === null) {
            $_SESSION['education_content_mgmt_error'] = 'Artikel edukasi tidak ditemukan.';
            $redirectToEducationCms();
        }
    }
} catch (Throwable $exception) {
    error_log('Load education article form failed: ' . $exception->getMessage());
    $_SESSION['education_content_mgmt_error'] = 'Gagal memuat formulir artikel edukasi dari database.';
    $redirectToEducationCms();
}

$val = static function (string $key, string $default = '') use ($oldInput, $editContent): string {
    if (isset($oldInput[$key]) && is_string($oldInput[$key])) {
        return $oldInput[$key];
    }
    if (is_array($editContent) && isset($editContent[$key]) && is_scalar($editContent[$key])) {
        return (string) $editContent[$key];
    }
    return $default;
};
$existingThumbnail = is_array($editContent) && is_string($editContent['thumbnail'] ?? null)
    ? $editContent['thumbnail']
    : '';

$contentMgmtAction = tracking_project_base_path() . '/backend/processes/education_content_management.php';
$pageHeading = $isEdit ? 'Edit Artikel Edukasi' : 'Tambah Artikel Edukasi';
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
      <div class="col-lg-8">
        <div class="mb-4">
          <a href="?page=manajemen-konten&amp;tab=education" class="small text-secondary text-decoration-none">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Manajemen Konten
          </a>
          <h1 class="h3 fw-bold mt-3 mb-1"><?= escape_html($pageHeading) ?></h1>
          <p class="text-body-secondary mb-0">Tulis artikel edukasi dan tentukan kategori serta status publikasinya.</p>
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

        <?php if (count($educationCategories) === 0): ?>
          <div class="alert alert-info" role="status">
            Buat kategori edukasi terlebih dahulu sebelum menulis artikel.
            <a href="?page=form-kategori-edukasi" class="alert-link">Tambah kategori edukasi</a>
          </div>
        <?php else: ?>
          <section class="card border-0 shadow-sm rounded-4 p-4">
            <form action="<?= escape_html($contentMgmtAction) ?>" method="post" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="<?= $isEdit ? 'update_education_content' : 'create_education_content' ?>">
              <?php if ($isEdit): ?>
                <input type="hidden" name="id_content" value="<?= (int) $editContent['id_content'] ?>">
              <?php endif; ?>

              <div class="mb-3">
                <label for="article-title" class="form-label small fw-semibold">Judul <span class="text-danger">*</span></label>
                <input type="text" id="article-title" name="title" class="form-control" value="<?= escape_html($val('title')) ?>" maxlength="200" required>
              </div>

              <div class="mb-3">
                <label for="article-slug" class="form-label small fw-semibold">Slug URL <span class="text-danger">*</span></label>
                <input type="text" id="article-slug" name="slug" class="form-control" value="<?= escape_html($val('slug')) ?>" maxlength="200" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="contoh-langkah-mencari-bantuan" required>
                <div class="form-text">Gunakan huruf kecil, angka, dan tanda hubung.</div>
              </div>

              <div class="mb-3">
                <label for="article-category" class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                <select id="article-category" name="id_edu_category" class="form-select" required>
                  <option value="">Pilih kategori</option>
                  <?php foreach ($educationCategories as $category): ?>
                    <option value="<?= (int) $category['id_edu_category'] ?>" <?= $val('id_edu_category', isset($editContent['id_edu_category']) ? (string) $editContent['id_edu_category'] : '') === (string) $category['id_edu_category'] ? 'selected' : '' ?>>
                      <?= escape_html((string) $category['category_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="mb-3">
                <label for="article-content" class="form-label small fw-semibold">Isi Artikel <span class="text-danger">*</span></label>
                <textarea id="article-content" name="content" class="form-control" rows="12" maxlength="16000" required><?= escape_html($val('content')) ?></textarea>
                <div class="form-text">Gunakan teks biasa. Baris baru akan dipertahankan saat artikel ditampilkan.</div>
              </div>

              <div class="mb-3">
                <label for="article-thumbnail" class="form-label small fw-semibold">Thumbnail Artikel <span class="text-body-secondary">(Opsional)</span></label>
                <input
                  type="file"
                  id="article-thumbnail"
                  name="thumbnail"
                  class="form-control"
                  accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >
                <div class="form-text">Pilih satu gambar JPG, PNG, atau WebP. Ukuran maksimal 5 MB. Thumbnail saat ini tetap digunakan jika file baru tidak dipilih.</div>
                <?php if ($existingThumbnail !== ''): ?>
                  <div class="mt-3">
                    <img
                      src="<?= escape_html($existingThumbnail) ?>"
                      alt="Thumbnail artikel saat ini"
                      class="img-thumbnail"
                      style="max-height: 180px;"
                    >
                    <div class="form-check mt-2">
                      <input
                        type="checkbox"
                        id="remove-article-thumbnail"
                        name="remove_thumbnail"
                        value="1"
                        class="form-check-input"
                        <?= $val('remove_thumbnail') === '1' ? 'checked' : '' ?>
                      >
                      <label for="remove-article-thumbnail" class="form-check-label small">Hapus thumbnail saat ini</label>
                    </div>
                  </div>
                <?php endif; ?>
              </div>

              <div class="mb-4">
                <label for="article-status" class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                <select id="article-status" name="status" class="form-select" required>
                  <?php foreach (['draft' => 'Draft', 'published' => 'Terbit', 'archived' => 'Arsip'] as $statusValue => $statusLabel): ?>
                    <option value="<?= escape_html($statusValue) ?>" <?= $val('status', isset($editContent['status']) ? (string) $editContent['status'] : 'draft') === $statusValue ? 'selected' : '' ?>>
                      <?= escape_html($statusLabel) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <div class="form-text">Hanya artikel berstatus Terbit yang tampil di halaman Edukasi.</div>
              </div>

              <div class="d-flex gap-2">
                <a href="?page=manajemen-konten&amp;tab=education" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary flex-fill">
                  <i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>
                  <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Artikel' ?>
                </button>
              </div>
            </form>
          </section>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <div id="app-footer"></div>
</body>
</html>
