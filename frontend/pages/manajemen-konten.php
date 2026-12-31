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

$activeCmsTab = isset($_GET['tab']) && is_string($_GET['tab'])
    && in_array($_GET['tab'], ['categories', 'statuses', 'contacts'], true)
    ? $_GET['tab']
    : 'categories';

$flashSuccess = $_SESSION['category_mgmt_success'] ?? null;
$flashError = $_SESSION['category_mgmt_error'] ?? null;
$statusFlashSuccess = $_SESSION['status_mgmt_success'] ?? null;
$statusFlashError = $_SESSION['status_mgmt_error'] ?? null;
$contactFlashSuccess = $_SESSION['contact_mgmt_success'] ?? null;
$contactFlashError = $_SESSION['contact_mgmt_error'] ?? null;
unset(
    $_SESSION['category_mgmt_success'],
    $_SESSION['category_mgmt_error'],
    $_SESSION['status_mgmt_success'],
    $_SESSION['status_mgmt_error'],
    $_SESSION['contact_mgmt_success'],
    $_SESSION['contact_mgmt_error']
);

$categories = [];
$statuses = [];
$contacts = [];
$categoryCount = 0;
$statusCount = 0;
$articleCount = 0;
$contactCount = 0;
$categoryLoadFailed = false;
$statusLoadFailed = false;
$contactLoadFailed = false;

try {
    $pdo = getDBConnection();
    $categoryCount = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $articleCount = (int) $pdo->query('SELECT COUNT(*) FROM education_contents')->fetchColumn();
    $contactCount = (int) $pdo->query('SELECT COUNT(*) FROM emergency_contacts')->fetchColumn();
    $contacts = $pdo->query(
        'SELECT id_contact, service_name, description, location_address, operational_hours,
                phone_number, email, is_active
         FROM emergency_contacts
         ORDER BY is_active DESC, service_name ASC'
    )->fetchAll();
    $categories = $pdo->query(
        'SELECT c.id_category, c.category_name, c.description, COUNT(r.id_report) AS report_count
         FROM categories c
         LEFT JOIN reports r ON r.id_category = c.id_category
         GROUP BY c.id_category, c.category_name, c.description
         ORDER BY c.category_name ASC'
    )->fetchAll();
    $statusCount = (int) $pdo->query('SELECT COUNT(*) FROM status')->fetchColumn();
    $statuses = $pdo->query(
        'SELECT s.id_status, s.status_name, s.description, COUNT(r.id_report) AS report_count
         FROM status s
         LEFT JOIN reports r ON r.id_status = s.id_status
         GROUP BY s.id_status, s.status_name, s.description
         ORDER BY s.id_status ASC'
    )->fetchAll();
} catch (Throwable $exception) {
    error_log('Load CMS master data failed: ' . $exception->getMessage());
    $categoryLoadFailed = true;
    $statusLoadFailed = true;
    $contactLoadFailed = true;
    $flashError = 'Gagal memuat ringkasan dan daftar CMS dari database.';
    $statusFlashError = $flashError;
    $contactFlashError = $flashError;
}

$categoryMgmtAction = tracking_project_base_path() . '/backend/processes/category_management.php';
$statusMgmtAction = tracking_project_base_path() . '/backend/processes/status_management.php';
$contactMgmtAction = tracking_project_base_path() . '/backend/processes/contact_management.php';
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
        <p class="text-body-secondary mb-0">Kelola kategori, status kasus, dan kontak layanan RuangAman dari satu halaman.</p>
      </div>
    </header>

    <section class="row g-3 mb-4" aria-label="Ringkasan CMS">
      <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-body-secondary">Kategori Kasus</div><div class="fs-4 fw-bold text-primary"><?= $categoryCount ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-body-secondary">Status Kasus</div><div class="fs-4 fw-bold text-success"><?= $statusCount ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-body-secondary">Total Artikel</div><div class="fs-4 fw-bold text-info"><?= $articleCount ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-body-secondary">Kontak</div><div class="fs-4 fw-bold text-warning-emphasis"><?= $contactCount ?></div></div></div>
    </section>

    <ul class="nav nav-tabs mb-3" role="tablist" aria-label="Pilih CMS">
      <li class="nav-item" role="presentation">
        <button
          class="nav-link<?= $activeCmsTab === 'categories' ? ' active' : '' ?>"
          id="cms-categories-tab"
          type="button"
          role="tab"
          data-cms-tab="categories"
          data-bs-toggle="tab"
          data-bs-target="#cms-categories-panel"
          aria-controls="cms-categories-panel"
          aria-selected="<?= $activeCmsTab === 'categories' ? 'true' : 'false' ?>"
        >Kategori Kasus</button>
      </li>
      <li class="nav-item" role="presentation">
        <button
          class="nav-link<?= $activeCmsTab === 'statuses' ? ' active' : '' ?>"
          id="cms-statuses-tab"
          type="button"
          role="tab"
          data-cms-tab="statuses"
          data-bs-toggle="tab"
          data-bs-target="#cms-statuses-panel"
          aria-controls="cms-statuses-panel"
          aria-selected="<?= $activeCmsTab === 'statuses' ? 'true' : 'false' ?>"
        >Status Kasus</button>
      </li>
      <li class="nav-item" role="presentation">
        <button
          class="nav-link<?= $activeCmsTab === 'contacts' ? ' active' : '' ?>"
          id="cms-contacts-tab"
          type="button"
          role="tab"
          data-cms-tab="contacts"
          data-bs-toggle="tab"
          data-bs-target="#cms-contacts-panel"
          aria-controls="cms-contacts-panel"
          aria-selected="<?= $activeCmsTab === 'contacts' ? 'true' : 'false' ?>"
        >Kontak Darurat</button>
      </li>
    </ul>

    <div class="tab-content">
      <div
        class="tab-pane fade<?= $activeCmsTab === 'categories' ? ' show active' : '' ?>"
        id="cms-categories-panel"
        role="tabpanel"
        aria-labelledby="cms-categories-tab"
        tabindex="0"
      >
    <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
      <div class="alert alert-success small" role="alert"><?= escape_html($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (is_string($flashError) && $flashError !== ''): ?>
      <div class="alert alert-danger small" role="alert"><?= escape_html($flashError) ?></div>
    <?php endif; ?>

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
      </div>
      <div
        class="tab-pane fade<?= $activeCmsTab === 'statuses' ? ' show active' : '' ?>"
        id="cms-statuses-panel"
        role="tabpanel"
        aria-labelledby="cms-statuses-tab"
        tabindex="0"
      >
    <?php if (is_string($statusFlashSuccess) && $statusFlashSuccess !== ''): ?>
      <div class="alert alert-success small" role="alert"><?= escape_html($statusFlashSuccess) ?></div>
    <?php endif; ?>
    <?php if (is_string($statusFlashError) && $statusFlashError !== ''): ?>
      <div class="alert alert-danger small" role="alert"><?= escape_html($statusFlashError) ?></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="judul-daftar-status" data-status-list>
      <div class="card-body p-3 p-md-4 border-bottom">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
          <div>
            <h2 class="h5 fw-bold mb-1" id="judul-daftar-status">Status Kasus</h2>
            <p class="small text-body-secondary mb-0">Kelola status yang tersedia pada alur penanganan laporan.</p>
          </div>
          <a href="?page=form-status-kasus" class="btn btn-primary text-nowrap flex-shrink-0">
            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Status
          </a>
        </div>
        <div>
          <label for="q-status" class="visually-hidden">Cari nama atau deskripsi status</label>
          <input type="search" id="q-status" class="form-control" placeholder="Cari status..." data-status-search>
        </div>
      </div>

      <div class="list-group list-group-flush">
        <?php foreach ($statuses as $status):
          $searchableStatus = implode(' ', [
              (string) ($status['status_name'] ?? ''),
              (string) ($status['description'] ?? ''),
          ]);
          $isCoreStatus = in_array(
              strtolower(trim((string) $status['status_name'])),
              ['diterima', 'diverifikasi', 'diproses', 'selesai'],
              true
          );
        ?>
          <article class="list-group-item p-3 p-md-4" data-status-row data-status-search="<?= escape_html($searchableStatus) ?>">
            <div class="row g-3 align-items-center">
              <div class="col-12 col-sm-7 col-lg-8">
                <div class="small text-body-secondary mb-1">Status</div>
                <h3 class="h6 fw-bold mb-1"><?= escape_html((string) $status['status_name']) ?></h3>
                <p class="small text-body-secondary mb-0"><?= escape_html((string) $status['description']) ?></p>
              </div>
              <div class="col-6 col-sm-3 col-lg-2">
                <div class="small text-body-secondary mb-1">Laporan</div>
                <span class="badge rounded-pill text-bg-info"><?= (int) $status['report_count'] ?> laporan</span>
              </div>
              <div class="col-6 col-sm-2 col-lg-2 d-flex justify-content-end gap-2">
                <a href="?page=form-status-kasus&amp;id=<?= (int) $status['id_status'] ?>" class="btn btn-sm btn-outline-secondary">
                  Edit
                </a>
                <form action="<?= escape_html($statusMgmtAction) ?>" method="post" data-status-delete>
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_status">
                  <input type="hidden" name="id_status" value="<?= (int) $status['id_status'] ?>">
                  <button
                    type="submit"
                    class="btn btn-sm btn-outline-danger"
                    <?= $isCoreStatus ? 'disabled' : '' ?>
                  >Hapus</button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="<?= count($statuses) > 0 ? 'd-none ' : '' ?>p-4 text-center text-body-secondary" data-status-empty>
        <?= $statusLoadFailed ? 'Daftar status kasus tidak dapat dimuat.' : 'Belum ada status kasus yang tercatat.' ?>
      </div>
      <?php if (count($statuses) > 0): ?>
        <div class="d-none p-4 text-center text-body-secondary" data-status-no-match>
          Tidak ada status yang cocok dengan pencarian.
        </div>
      <?php endif; ?>
    </section>
      </div>
      <div
        class="tab-pane fade<?= $activeCmsTab === 'contacts' ? ' show active' : '' ?>"
        id="cms-contacts-panel"
        role="tabpanel"
        aria-labelledby="cms-contacts-tab"
        tabindex="0"
      >
    <?php if (is_string($contactFlashSuccess) && $contactFlashSuccess !== ''): ?>
      <div class="alert alert-success small" role="alert"><?= escape_html($contactFlashSuccess) ?></div>
    <?php endif; ?>
    <?php if (is_string($contactFlashError) && $contactFlashError !== ''): ?>
      <div class="alert alert-danger small" role="alert"><?= escape_html($contactFlashError) ?></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="judul-daftar-kontak" data-contact-list>
      <div class="card-body p-3 p-md-4 border-bottom">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
          <div>
            <h2 class="h5 fw-bold mb-1" id="judul-daftar-kontak">Kontak Darurat</h2>
            <p class="small text-body-secondary mb-0">Kelola informasi layanan yang ditampilkan kepada pengguna.</p>
          </div>
          <a href="?page=form-kontak-darurat" class="btn btn-primary text-nowrap flex-shrink-0">
            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Kontak
          </a>
        </div>
        <div>
          <label for="q-contact" class="visually-hidden">Cari informasi kontak</label>
          <input type="search" id="q-contact" class="form-control" placeholder="Cari kontak..." data-contact-search>
        </div>
      </div>

      <div class="list-group list-group-flush">
        <?php foreach ($contacts as $contact):
          $searchableContact = implode(' ', [
              (string) ($contact['service_name'] ?? ''),
              (string) ($contact['description'] ?? ''),
              (string) ($contact['location_address'] ?? ''),
              (string) ($contact['operational_hours'] ?? ''),
              (string) ($contact['phone_number'] ?? ''),
              (string) ($contact['email'] ?? ''),
          ]);
        ?>
          <article class="list-group-item p-3 p-md-4" data-contact-row data-contact-search="<?= escape_html($searchableContact) ?>">
            <div class="row g-3 align-items-center">
              <div class="col-12 col-sm-7 col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <h3 class="h6 fw-bold mb-0"><?= escape_html((string) $contact['service_name']) ?></h3>
                  <span class="badge rounded-pill <?= (int) $contact['is_active'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>">
                    <?= (int) $contact['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                  </span>
                </div>
                <?php if (!empty($contact['description'])): ?>
                  <p class="small text-body-secondary mb-1"><?= escape_html((string) $contact['description']) ?></p>
                <?php endif; ?>
                <div class="small text-body-secondary">
                  <span><?= escape_html((string) $contact['phone_number']) ?></span>
                  <?php if (!empty($contact['location_address'])): ?>
                    <span class="mx-1">·</span><?= escape_html((string) $contact['location_address']) ?>
                  <?php endif; ?>
                  <?php if (!empty($contact['operational_hours'])): ?>
                    <span class="mx-1">·</span><?= escape_html((string) $contact['operational_hours']) ?>
                  <?php endif; ?>
                  <?php if (!empty($contact['email'])): ?>
                    <span class="mx-1">·</span><?= escape_html((string) $contact['email']) ?>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-12 col-sm-5 col-lg-4 d-flex justify-content-end gap-2">
                <a href="?page=form-kontak-darurat&amp;id=<?= (int) $contact['id_contact'] ?>" class="btn btn-sm btn-outline-secondary">
                  Edit
                </a>
                <form action="<?= escape_html($contactMgmtAction) ?>" method="post" data-contact-delete>
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_contact">
                  <input type="hidden" name="id_contact" value="<?= (int) $contact['id_contact'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="<?= count($contacts) > 0 ? 'd-none ' : '' ?>p-4 text-center text-body-secondary" data-contact-empty>
        <?= $contactLoadFailed ? 'Daftar kontak tidak dapat dimuat.' : 'Belum ada kontak layanan yang tercatat.' ?>
      </div>
      <?php if (count($contacts) > 0): ?>
        <div class="d-none p-4 text-center text-body-secondary" data-contact-no-match>
          Tidak ada kontak yang cocok dengan pencarian.
        </div>
      <?php endif; ?>
    </section>
      </div>
    </div>
  </main>

  <div id="app-footer"></div>
  <script type="module" src="frontend/js/cms-list.js"></script>
</body>
</html>
