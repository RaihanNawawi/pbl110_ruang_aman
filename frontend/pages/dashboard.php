<?php
require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/authorization.php';
require_once __DIR__ . '/../../backend/includes/dashboard_data.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

start_session();

$reportMgmtSuccess = $_SESSION['report_mgmt_success'] ?? null;
$reportMgmtError = $_SESSION['report_mgmt_error'] ?? null;
$profileUpdateSuccess = $_SESSION['profile_update_success'] ?? null;
unset(
    $_SESSION['report_mgmt_success'],
    $_SESSION['report_mgmt_error'],
    $_SESSION['profile_update_success']
);

$loginUrl = defined('RUANG_AMAN_ENTRY') ? '?page=login' : '../../?page=login';
$allowedRoles = ['Admin', 'Satgas', 'Pelapor'];

require_role($allowedRoles, $loginUrl);
$user = get_authenticated_user();
$role = normalize_role($user['role'] ?? null);
$roleNames = [
    'admin' => 'Admin',
    'satgas' => 'Satgas',
    'pelapor' => 'Pelapor',
];

if (!isset($roleNames[$role])) {
    render_forbidden('Role akun Anda tidak memiliki izin untuk mengakses dashboard.');
}

try {
    $pdo = getDBConnection();
    $statement = $pdo->prepare(
        'SELECT u.name, u.email, u.identity_number, u.created_at, r.role_name
         FROM users u
         INNER JOIN roles r ON r.id_role = u.id_role
         WHERE u.id_user = :id_user
           AND u.account_status = :account_status
         LIMIT 1'
    );
    $statement->execute([
        'id_user' => (int) $user['id_user'],
        'account_status' => 'active',
    ]);
    $profile = $statement->fetch();
} catch (RuntimeException | PDOException $exception) {
    error_log('Unable to load dashboard profile: ' . $exception->getMessage());
    http_response_code(503);
    exit('Profil akun tidak dapat dimuat saat ini.');
}

if (!$profile || normalize_role((string) $profile['role_name']) !== $role) {
    unset($_SESSION['user']);
    header('Location: ' . $loginUrl);
    exit;
}

$profileName = trim((string) ($profile['name'] ?? ''));
$profileEmail = trim((string) ($profile['email'] ?? ''));
$identityNumber = trim((string) ($profile['identity_number'] ?? ''));
$registeredTimestamp = strtotime((string) ($profile['created_at'] ?? ''));
$registeredAt = $registeredTimestamp === false ? '-' : date('d M Y', $registeredTimestamp);
$profileName = $profileName !== '' ? $profileName : '-';
$profileEmail = $profileEmail !== '' ? $profileEmail : '-';
$identityNumber = $identityNumber !== '' ? $identityNumber : '-';
$profileColumnClass = $role === 'pelapor' ? 'col-12 col-md-3' : 'col-12 col-md-4';
$roleName = $roleNames[$role];
$reportMgmtAction = tracking_project_base_path() . '/backend/processes/report_management.php';
$profileEditUrl = '?page=edit-profil';
$dashboardDescriptions = [
    'admin' => 'Kelola laporan, tetapkan Satgas, dan pantau perkembangan penanganan kasus RuangAman.',
    'satgas' => 'Pantau kasus yang ditugaskan dan tindak lanjuti laporan dari satu halaman.',
    'pelapor' => 'Pantau perkembangan laporan dan informasi akun Anda.',
];

$allowedPeriods = ['semua', 'bulan-ini', 'bulan-lalu', '3-bulan', 'tahun-ini'];
$selectedPeriod = isset($_GET['periode']) && is_string($_GET['periode']) && in_array($_GET['periode'], $allowedPeriods, true)
    ? $_GET['periode']
    : 'semua';
$selectedCategory = isset($_GET['kategori']) && is_string($_GET['kategori']) ? trim($_GET['kategori']) : '';

$reports = [];
$statistics = $role === 'satgas' ? [] : dashboard_compute_statistics([]);
$masterCategories = [];
$masterStatuses = [];
$adminRecap = null;

try {
    $reports = dashboard_fetch_reports($pdo, $role, (int) $user['id_user']);
    if ($role !== 'satgas') {
        $statistics = dashboard_compute_statistics($reports);
    }
    $masterCategories = dashboard_fetch_categories($pdo);
    $masterStatuses = $pdo->query(
        'SELECT status_name FROM status ORDER BY id_status ASC'
    )->fetchAll(PDO::FETCH_COLUMN);

    if ($role === 'admin') {
        $adminRecap = dashboard_fetch_admin_recap($pdo, $selectedPeriod, $selectedCategory);
    }
} catch (Throwable $exception) {
    error_log('Unable to load dashboard reports: ' . $exception->getMessage());
}

$reportCount = count($reports);
$pageTitle = 'Dashboard ' . $roleName . ' | RuangAman';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>

  <main class="container py-4">
    <header class="mb-4 d-flex flex-column flex-md-row justify-content-between gap-3">
      <div>
        <h1 class="h3 fw-bold mb-1">Dashboard <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-body-secondary mb-0"><?= htmlspecialchars($dashboardDescriptions[$role], ENT_QUOTES, 'UTF-8') ?></p>
      </div>
    </header>

    <?php if (is_string($reportMgmtSuccess) && $reportMgmtSuccess !== ''): ?>
      <div class="alert alert-success small" role="alert"><?= htmlspecialchars($reportMgmtSuccess, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if (is_string($reportMgmtError) && $reportMgmtError !== ''): ?>
      <div class="alert alert-danger small" role="alert"><?= htmlspecialchars($reportMgmtError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="profil-pengguna">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
          <h2 class="h5 fw-bold mb-0" id="profil-pengguna">Profil Pengguna</h2>
          <a href="<?= htmlspecialchars($profileEditUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary btn-sm align-self-start align-self-sm-auto">
            <i class="fa-regular fa-pen-to-square me-1" aria-hidden="true"></i>Edit Profil
          </a>
        </div>
        <?php if (is_string($profileUpdateSuccess) && $profileUpdateSuccess !== ''): ?>
          <div class="alert alert-success small" role="status"><?= htmlspecialchars($profileUpdateSuccess, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <dl class="row g-3 mb-0 small">
          <div class="<?= htmlspecialchars($profileColumnClass, ENT_QUOTES, 'UTF-8') ?>">
            <dt class="text-body-secondary fw-normal mb-1">Nama</dt>
            <dd class="mb-0 fw-semibold"><?= htmlspecialchars($profileName, ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
          <div class="<?= htmlspecialchars($profileColumnClass, ENT_QUOTES, 'UTF-8') ?>">
            <dt class="text-body-secondary fw-normal mb-1">Email</dt>
            <dd class="mb-0 fw-semibold text-break"><?= htmlspecialchars($profileEmail, ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
          <div class="<?= htmlspecialchars($profileColumnClass, ENT_QUOTES, 'UTF-8') ?>">
            <dt class="text-body-secondary fw-normal mb-1">Terdaftar sejak</dt>
            <dd class="mb-0 fw-semibold"><?= htmlspecialchars($registeredAt, ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
          <?php if (in_array($role, ['admin', 'pelapor', 'satgas'], true)): ?>
            <div class="<?= htmlspecialchars($profileColumnClass, ENT_QUOTES, 'UTF-8') ?>">
              <dt class="text-body-secondary fw-normal mb-1">NIM/NIP</dt>
              <dd class="mb-0 fw-semibold"><?= htmlspecialchars($identityNumber, ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
          <?php endif; ?>
          <div class="<?= htmlspecialchars($profileColumnClass, ENT_QUOTES, 'UTF-8') ?>">
            <dt class="text-body-secondary fw-normal mb-1">Password</dt>
            <dd class="mb-0 fw-semibold" aria-label="Password disembunyikan">••••••••</dd>
          </div>
        </dl>
      </div>
    </section>

    <?php if ($role !== 'satgas'): ?>
    <section class="row g-3 mb-4" aria-label="Statistik laporan">
      <?php foreach ($statistics as $statistic): ?>
        <div class="col-6 col-lg-3">
          <article class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center gap-3">
              <span class="rounded-circle bg-<?= htmlspecialchars($statistic['color'], ENT_QUOTES, 'UTF-8') ?>-subtle text-<?= htmlspecialchars($statistic['color'], ENT_QUOTES, 'UTF-8') ?> d-flex align-items-center justify-content-center fs-5 flex-shrink-0" style="width: 44px; height: 44px;">
                <i class="fa-solid <?= htmlspecialchars($statistic['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
              </span>
              <div>
                <div class="fs-4 fw-bold lh-1"><?= htmlspecialchars($statistic['value'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="small text-body-secondary mt-1"><?= htmlspecialchars($statistic['label'], ENT_QUOTES, 'UTF-8') ?></div>
              </div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
    <section class="card border-0 shadow-sm rounded-4 mb-4" id="daftar-laporan" aria-labelledby="judul-daftar-laporan" data-report-list>
      <div class="card-body p-3 p-md-4 border-bottom">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
          <div>
            <h2 class="h5 fw-bold mb-1" id="judul-daftar-laporan"><?= $role === 'pelapor' ? 'Laporan Saya' : 'Daftar Laporan' ?></h2>
            <p class="small text-body-secondary mb-0">Cari nomor tiket atau filter status, kategori, dan urgensi laporan.</p>
          </div>
          <?php if ($role === 'pelapor'): ?>
            <a href="?page=report-form" class="btn btn-primary flex-shrink-0">
              <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Buat Laporan
            </a>
          <?php endif; ?>
        </div>
        <div class="d-flex flex-column flex-sm-row gap-2">
          <div class="flex-grow-1">
            <label for="cari-nomor-laporan" class="visually-hidden">Cari nomor tiket</label>
            <input type="search" class="form-control" id="cari-nomor-laporan" data-report-search placeholder="Cari nomor tiket...">
          </div>
          <button type="button" class="btn btn-outline-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#filter-laporan">
            <i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Filter
          </button>
        </div>
      </div>
      <div class="list-group list-group-flush">
        <?php foreach ($reports as $report): ?>
          <article
            class="list-group-item p-3 p-md-4"
            data-report-card
            data-ticket="<?= htmlspecialchars($report['ticket'], ENT_QUOTES, 'UTF-8') ?>"
            data-status="<?= htmlspecialchars($report['status'], ENT_QUOTES, 'UTF-8') ?>"
            data-category="<?= htmlspecialchars($report['category'], ENT_QUOTES, 'UTF-8') ?>"
            data-urgency="<?= htmlspecialchars($report['urgency'], ENT_QUOTES, 'UTF-8') ?>"
          >
            <div class="row g-3 align-items-center">
              <div class="col-12 col-sm-6 col-lg-3">
                <div class="small text-body-secondary mb-1">Nomor Tiket</div>
                <h3 class="h6 font-monospace fw-bold text-primary mb-0"><?= htmlspecialchars($report['ticket'], ENT_QUOTES, 'UTF-8') ?></h3>
              </div>
              <div class="col-6 col-lg-2">
                <div class="small text-body-secondary mb-1">Status Laporan</div>
                <span class="badge rounded-pill <?= htmlspecialchars($report['status_class'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($report['status_label'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <div class="col-6 col-lg-2">
                <div class="small text-body-secondary mb-1">Kategori</div>
                <span class="small fw-semibold"><?= htmlspecialchars($report['category_label'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <div class="col-6 col-lg-2">
                <div class="small text-body-secondary mb-1">Urgensi</div>
                <span class="small fw-semibold"><?= htmlspecialchars($report['urgency'], ENT_QUOTES, 'UTF-8') ?> / 5</span>
              </div>
              <div class="col-6 col-lg-auto ms-lg-auto d-flex align-items-center justify-content-end gap-2">
                <?php foreach ($report['actions'] as $action): ?>
                  <a href="<?= htmlspecialchars($action['url'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm px-1 py-1 text-nowrap <?= htmlspecialchars($action['class'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($action['label'], ENT_QUOTES, 'UTF-8') ?></a>
                <?php endforeach; ?>
                <?php if ($role === 'admin'): ?>
                  <form action="<?= htmlspecialchars($reportMgmtAction, ENT_QUOTES, 'UTF-8') ?>" method="post" class="m-0" data-report-delete data-report-ticket="<?= htmlspecialchars($report['ticket'], ENT_QUOTES, 'UTF-8') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_report">
                    <input type="hidden" name="id_report" value="<?= (int) $report['id_report'] ?>">
                    <button type="submit" class="btn btn-sm px-1 py-1 text-nowrap btn-outline-danger" aria-label="Hapus laporan tiket <?= htmlspecialchars($report['ticket'], ENT_QUOTES, 'UTF-8') ?>">
                      <i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i>Hapus
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="<?= $reportCount > 0 ? 'd-none ' : '' ?>p-4 text-center text-body-secondary" data-report-empty>
        <?= $reportCount === 0 ? 'Belum ada laporan yang tercatat.' : 'Tidak ada laporan yang cocok dengan pencarian atau filter.' ?>
      </div>
      <div class="modal fade" id="filter-laporan" tabindex="-1" aria-labelledby="judul-filter-laporan" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h2 class="modal-title fs-5" id="judul-filter-laporan">Filter Laporan</h2>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label for="filter-status-laporan" class="form-label">Status Laporan</label>
                <select class="form-select" id="filter-status-laporan" data-report-status>
                  <option value="">Semua Status</option>
                  <?php foreach ($masterStatuses as $statusName):
                    $statusMeta = dashboard_status_meta((string) $statusName);
                  ?>
                    <option value="<?= htmlspecialchars($statusMeta['slug'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $statusName, ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label for="filter-kategori-laporan" class="form-label">Kategori</label>
                <select class="form-select" id="filter-kategori-laporan" data-report-category>
                  <option value="">Semua Kategori</option>
                  <?php foreach ($masterCategories as $catName): ?>
                    <option value="<?= htmlspecialchars(strtolower($catName), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label for="filter-urgensi-laporan" class="form-label">Urgensi</label>
                <select class="form-select" id="filter-urgensi-laporan" data-report-urgency>
                  <option value="">Semua Tingkat</option>
                  <option value="1">1 / 5</option>
                  <option value="2">2 / 5</option>
                  <option value="3">3 / 5</option>
                  <option value="4">4 / 5</option>
                  <option value="5">5 / 5</option>
                </select>
              </div>
            </div>
            <div class="modal-footer justify-content-between">
              <button type="button" class="btn btn-outline-secondary" data-report-reset>Reset Filter</button>
              <button type="button" class="btn btn-primary" data-report-apply data-bs-dismiss="modal">Terapkan Filter</button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <?php if ($role === 'admin' && is_array($adminRecap)): ?>
      <section class="mt-4" id="rekapitulasi" aria-labelledby="judul-rekapitulasi">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
          <div>
            <h2 class="h4 fw-bold text-dark mb-1" id="judul-rekapitulasi">Rekapitulasi Kasus</h2>
            <p class="text-muted small mb-0">Ringkasan laporan, distribusi kasus, dan kinerja penanganan satgas.</p>
          </div>
          <a
            href="<?= htmlspecialchars(
                tracking_project_base_path()
                . '/backend/processes/admin_recap_pdf.php?periode=' . rawurlencode($selectedPeriod)
                . '&kategori=' . rawurlencode($selectedCategory),
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            class="btn btn-outline-primary flex-shrink-0"
          >
            <i class="fa-solid fa-download me-2" aria-hidden="true"></i>Unduh Rekap PDF
          </a>
        </div>

        <section class="row g-3 mb-4" aria-label="Distribusi laporan">
          <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">
              <h3 class="h5 fw-bold mb-1">Distribusi Kategori Kasus</h3>
              <p class="small text-muted mb-4">Jumlah laporan berdasarkan kategori kejadian.</p>
              <div class="d-flex flex-column gap-3">
                <?php foreach ($adminRecap['category_distribution'] as $catItem): ?>
                  <div>
                    <div class="d-flex justify-content-between small mb-1">
                      <span><?= htmlspecialchars($catItem['label'], ENT_QUOTES, 'UTF-8') ?></span>
                      <strong><?= (int) $catItem['count'] ?></strong>
                    </div>
                    <div class="progress" role="progressbar" aria-label="<?= htmlspecialchars($catItem['label'], ENT_QUOTES, 'UTF-8') ?>" aria-valuenow="<?= (int) round($catItem['percent']) ?>" aria-valuemin="0" aria-valuemax="100">
                      <div class="progress-bar <?= htmlspecialchars($catItem['bar_class'], ENT_QUOTES, 'UTF-8') ?>" style="width:<?= htmlspecialchars((string) $catItem['percent'], ENT_QUOTES, 'UTF-8') ?>%"></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">
              <h3 class="h5 fw-bold mb-1">Distribusi Status Laporan</h3>
              <p class="small text-muted mb-4">Perkembangan laporan berdasarkan status penanganan.</p>
              <div class="d-flex flex-column gap-3">
                <?php foreach ($adminRecap['status_distribution'] as $statusItem): ?>
                  <div>
                    <div class="d-flex justify-content-between small mb-1">
                      <span><?= htmlspecialchars($statusItem['label'], ENT_QUOTES, 'UTF-8') ?></span>
                      <strong><?= (int) $statusItem['count'] ?></strong>
                    </div>
                    <div class="progress" role="progressbar" aria-label="<?= htmlspecialchars($statusItem['label'], ENT_QUOTES, 'UTF-8') ?>" aria-valuenow="<?= (int) round($statusItem['percent']) ?>" aria-valuemin="0" aria-valuemax="100">
                      <div class="progress-bar <?= htmlspecialchars($statusItem['bar_class'], ENT_QUOTES, 'UTF-8') ?>" style="width:<?= htmlspecialchars((string) $statusItem['percent'], ENT_QUOTES, 'UTF-8') ?>%"></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </section>

        <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
          <h3 class="h5 fw-bold mb-1">Tren Laporan Bulanan</h3>
          <p class="small text-muted mb-3">Jumlah laporan dalam enam bulan terakhir.</p>
          <div class="row row-cols-6 g-2 align-items-end text-center" style="height:180px">
            <?php foreach ($adminRecap['monthly_trend'] as $monthItem): ?>
              <div class="col d-flex flex-column align-items-center justify-content-end">
                <span class="small"><?= (int) $monthItem['count'] ?></span>
                <div class="bg-primary rounded-top w-100 mt-2" style="height:<?= (int) $monthItem['height_px'] ?>px;max-width:48px"></div>
                <span class="small text-muted mt-2"><?= htmlspecialchars($monthItem['label'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </section>

      <section class="row g-3 mb-4" aria-labelledby="distribusi-satgas">
        <div class="col-12">
          <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">
            <h2 class="h5 fw-bold mb-4" id="distribusi-satgas">Distribusi Laporan Satgas</h2>
            <?php if (count($adminRecap['satgas_distribution']) === 0): ?>
              <p class="small text-muted mb-0">Belum ada akun Satgas aktif yang terdaftar.</p>
            <?php else: ?>
              <?php foreach ($adminRecap['satgas_distribution'] as $idx => $satgasItem): ?>
                <div class="d-flex align-items-center gap-3<?= $idx < count($adminRecap['satgas_distribution']) - 1 ? ' mb-3' : '' ?>">
                  <div class="rounded-circle bg-<?= htmlspecialchars($satgasItem['color'], ENT_QUOTES, 'UTF-8') ?>-subtle text-<?= htmlspecialchars($satgasItem['color'], ENT_QUOTES, 'UTF-8') ?> d-flex align-items-center justify-content-center" style="width:40px;height:40px;min-width:40px"><i class="fa-solid fa-user" aria-hidden="true"></i></div>
                  <div class="flex-grow-1">
                    <div class="fw-semibold small"><?= htmlspecialchars($satgasItem['name'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="text-muted small"><?= (int) $satgasItem['active_cases'] ?> sedang ditangani · <?= (int) $satgasItem['completed_cases'] ?> selesai dari <?= (int) $satgasItem['total_assigned'] ?> laporan</div>
                    <div class="small text-body-secondary mt-2">Tingkat penyelesaian: <strong><?= (int) $satgasItem['completion_percent'] ?>%</strong></div>
                    <div class="progress mt-1" style="height:8px" role="progressbar" aria-label="Tingkat penyelesaian laporan <?= htmlspecialchars($satgasItem['name'], ENT_QUOTES, 'UTF-8') ?>" aria-valuenow="<?= (int) $satgasItem['completion_percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                      <div class="progress-bar bg-success" style="width:<?= (int) $satgasItem['completion_percent'] ?>%"></div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <div id="app-footer"></div>
  <script type="module" src="frontend/js/report-list.js"></script>
</body>
</html>
