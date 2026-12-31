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

$flashSuccess = $_SESSION['category_mgmt_success'] ?? null;
$flashError = $_SESSION['category_mgmt_error'] ?? null;
unset(
    $_SESSION['category_mgmt_success'],
    $_SESSION['category_mgmt_error']
);

$categories = [];
$categoryCount = 0;
$reportCount = 0;
$categoryLoadFailed = false;

try {
    $pdo = getDBConnection();
    $categoryCount = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $reportCount = (int) $pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn();
    $categories = $pdo->query(
        'SELECT c.id_category, c.category_name, c.description, COUNT(r.id_report) AS report_count
         FROM categories c
         LEFT JOIN reports r ON r.id_category = c.id_category
         GROUP BY c.id_category, c.category_name, c.description
         ORDER BY c.category_name ASC'
    )->fetchAll();
} catch (Throwable $exception) {
    error_log('Load CMS case categories failed: ' . $exception->getMessage());
    $categoryLoadFailed = true;
    $flashError = 'Gagal memuat daftar kategori kasus dari database.';
}

$categoryMgmtAction = tracking_project_base_path() . '/backend/processes/category_management.php';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manajemen Konten - Admin RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>

  <main class="container py-4">
    <header class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
      <div>
        <h1 class="h3 fw-bold mb-1">Manajemen Konten</h1>
        <p class="text-body-secondary mb-0">Kelola kategori kasus dan konten CMS RuangAman dari satu halaman.</p>
      </div>
    </header>

    <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
      <div class="alert alert-success small" role="alert"><?= escape_html($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (is_string($flashError) && $flashError !== ''): ?>
      <div class="alert alert-danger small" role="alert"><?= escape_html($flashError) ?></div>
    <?php endif; ?>

    <section class="row g-3 mb-4" aria-label="Ringkasan kategori kasus">
      <div class="col-6 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-3">
          <div class="small text-body-secondary">Total Kategori Kasus</div>
          <div class="fs-4 fw-bold text-primary"><?= $categoryCount ?></div>
        </div>
      </div>
      <div class="col-6 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-3">
          <div class="small text-body-secondary">Total Laporan</div>
          <div class="fs-4 fw-bold text-success"><?= $reportCount ?></div>
        </div>
      </div>
    </section>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="judul-daftar-kategori" data-category-list>
      <div class="card-body p-3 p-md-4 border-bottom">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
          <div>
            <h2 class="h5 fw-bold mb-1" id="judul-daftar-kategori">Kategori Kasus</h2>
            <p class="small text-body-secondary mb-0">Kelola kategori kasus yang tersedia pada formulir laporan.</p>
          </div>
          <a href="?page=form-kategori-kasus" class="btn btn-primary text-nowrap flex-shrink-0">
            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Kategori
          </a>
        </div>
        <div>
          <label for="q-category" class="visually-hidden">Cari nama atau deskripsi kategori</label>
          <input type="search" id="q-category" class="form-control" placeholder="Cari kategori..." data-category-search>
        </div>
      </div>

      <div class="list-group list-group-flush">
        <?php foreach ($categories as $category):
          $searchableCategory = implode(' ', [
              (string) ($category['category_name'] ?? ''),
              (string) ($category['description'] ?? ''),
          ]);
        ?>
          <article class="list-group-item p-3 p-md-4" data-category-row data-category-search="<?= escape_html($searchableCategory) ?>">
            <div class="row g-3 align-items-center">
              <div class="col-12 col-sm-7 col-lg-8">
                <div class="small text-body-secondary mb-1">Kategori</div>
                <h3 class="h6 fw-bold mb-1"><?= escape_html((string) $category['category_name']) ?></h3>
                <p class="small text-body-secondary mb-0">
                  <?= escape_html((string) ($category['description'] ?? '')) ?: 'Belum ada deskripsi.' ?>
                </p>
              </div>
              <div class="col-6 col-sm-3 col-lg-2">
                <div class="small text-body-secondary mb-1">Laporan</div>
                <span class="badge rounded-pill text-bg-info"><?= (int) $category['report_count'] ?> laporan</span>
              </div>
              <div class="col-12 col-sm-2 col-lg-2 d-flex justify-content-end gap-2">
                <a href="?page=form-kategori-kasus&amp;id=<?= (int) $category['id_category'] ?>" class="btn btn-sm btn-outline-secondary">
                  Edit
                </a>
                <form action="<?= escape_html($categoryMgmtAction) ?>" method="post" data-category-delete>
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_category">
                  <input type="hidden" name="id_category" value="<?= (int) $category['id_category'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="<?= count($categories) > 0 ? 'd-none ' : '' ?>p-4 text-center text-body-secondary" data-category-empty>
        <?= $categoryLoadFailed ? 'Daftar kategori kasus tidak dapat dimuat.' : 'Belum ada kategori kasus yang tercatat.' ?>
      </div>
      <?php if (count($categories) > 0): ?>
        <div class="d-none p-4 text-center text-body-secondary" data-category-no-match>
          Tidak ada kategori yang cocok dengan pencarian.
        </div>
      <?php endif; ?>
    </section>
  </main>

  <div id="app-footer"></div>
  <script type="module" src="frontend/js/category-list.js"></script>
</body>
</html>
