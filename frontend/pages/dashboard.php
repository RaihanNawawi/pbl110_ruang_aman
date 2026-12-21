<?php
require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/authorization.php';

start_session();

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$marker = '/frontend/pages/';
$position = strpos($scriptName, $marker);
$projectBase = $position !== false
    ? substr($scriptName, 0, $position)
    : rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
$authUrl = ($projectBase ?: '') . '/backend/processes/auth.php';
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
    $statement = getDBConnection()->prepare(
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
$dashboardDescriptions = [
    'admin' => 'Kelola laporan, tetapkan Satgas, dan pantau perkembangan penanganan kasus RuangAman.',
    'satgas' => 'Pantau kasus yang ditugaskan dan tindak lanjuti laporan dari satu halaman.',
    'pelapor' => 'Pantau perkembangan laporan dan informasi akun Anda.',
];

$statisticsByRole = [
    'admin' => [
        ['label' => 'Total Laporan', 'value' => '66', 'icon' => 'fa-file-lines', 'color' => 'primary'],
        ['label' => 'Laporan Baru', 'value' => '12', 'icon' => 'fa-file-circle-plus', 'color' => 'warning'],
        ['label' => 'Dalam Proses', 'value' => '18', 'icon' => 'fa-spinner', 'color' => 'info'],
        ['label' => 'Selesai', 'value' => '32', 'icon' => 'fa-circle-check', 'color' => 'success'],
    ],
    'satgas' => [
        ['label' => 'Total Laporan', 'value' => '4', 'icon' => 'fa-file-lines', 'color' => 'primary'],
        ['label' => 'Laporan Baru', 'value' => '0', 'icon' => 'fa-file-circle-plus', 'color' => 'warning'],
        ['label' => 'Dalam Proses', 'value' => '2', 'icon' => 'fa-spinner', 'color' => 'info'],
        ['label' => 'Selesai', 'value' => '1', 'icon' => 'fa-circle-check', 'color' => 'success'],
    ],
    'pelapor' => [
        ['label' => 'Total Laporan', 'value' => '3', 'icon' => 'fa-file-lines', 'color' => 'primary'],
        ['label' => 'Laporan Baru', 'value' => '0', 'icon' => 'fa-file-circle-plus', 'color' => 'warning'],
        ['label' => 'Dalam Proses', 'value' => '2', 'icon' => 'fa-spinner', 'color' => 'info'],
        ['label' => 'Selesai', 'value' => '1', 'icon' => 'fa-circle-check', 'color' => 'success'],
    ],
];

$reportsByRole = [
    'admin' => [
        [
            'ticket' => 'RA-20260928-7F3K9',
            'status' => 'new',
            'status_label' => 'Laporan Baru',
            'status_class' => 'text-bg-warning',
            'category' => 'verbal',
            'category_label' => 'Verbal',
            'urgency' => '4',
            'actions' => [
                ['label' => 'Periksa', 'url' => '?page=detail-laporan-admin', 'class' => 'btn-primary'],
            ],
        ],
        [
            'ticket' => 'RA-20260928-2KBL1',
            'status' => 'new',
            'status_label' => 'Laporan Baru',
            'status_class' => 'text-bg-warning',
            'category' => 'cyberbullying',
            'category_label' => 'Cyberbullying',
            'urgency' => '5',
            'actions' => [
                ['label' => 'Periksa', 'url' => '?page=detail-laporan-admin', 'class' => 'btn-primary'],
            ],
        ],
        [
            'ticket' => 'RA-20260927-9Q2M4',
            'status' => 'new',
            'status_label' => 'Laporan Baru',
            'status_class' => 'text-bg-warning',
            'category' => 'nonverbal',
            'category_label' => 'Nonverbal',
            'urgency' => '3',
            'actions' => [
                ['label' => 'Periksa', 'url' => '?page=detail-laporan-admin', 'class' => 'btn-primary'],
            ],
        ],
    ],
    'satgas' => [
        [
            'ticket' => 'RA-20260928-7F3K9',
            'status' => 'progress',
            'status_label' => 'Dalam Penanganan',
            'status_class' => 'bg-success-subtle text-success-emphasis',
            'category' => 'verbal',
            'category_label' => 'Verbal',
            'urgency' => '4',
            'actions' => [
                ['label' => 'Kasus', 'url' => '?page=detail-laporan-satgas', 'class' => 'btn-outline-primary'],
                ['label' => 'Percakapan', 'url' => '?page=chat-detail&ticket=RA-20260928-7F3K9', 'class' => 'btn-primary'],
            ],
        ],
        [
            'ticket' => 'RA-20260927-9Q2M4',
            'status' => 'waiting',
            'status_label' => 'Menunggu Informasi',
            'status_class' => 'bg-warning-subtle text-warning-emphasis',
            'category' => 'nonverbal',
            'category_label' => 'Nonverbal',
            'urgency' => '3',
            'actions' => [
                ['label' => 'Kasus', 'url' => '?page=detail-laporan-satgas', 'class' => 'btn-outline-primary'],
                ['label' => 'Percakapan', 'url' => '?page=chat-detail&ticket=RA-20260927-9Q2M4', 'class' => 'btn-primary'],
            ],
        ],
        [
            'ticket' => 'RA-20260926-1A8Q7',
            'status' => 'progress',
            'status_label' => 'Dalam Penanganan',
            'status_class' => 'bg-success-subtle text-success-emphasis',
            'category' => 'cyberbullying',
            'category_label' => 'Cyberbullying',
            'urgency' => '5',
            'actions' => [
                ['label' => 'Kasus', 'url' => '?page=detail-laporan-satgas', 'class' => 'btn-outline-primary'],
                ['label' => 'Percakapan', 'url' => '?page=chat-detail&ticket=RA-20260926-1A8Q7', 'class' => 'btn-primary'],
            ],
        ],
        [
            'ticket' => 'RA-20260925-5BC21',
            'status' => 'completed',
            'status_label' => 'Selesai',
            'status_class' => 'bg-secondary-subtle text-secondary-emphasis',
            'category' => 'verbal',
            'category_label' => 'Verbal',
            'urgency' => '2',
            'actions' => [
                ['label' => 'Kasus', 'url' => '?page=detail-laporan-satgas', 'class' => 'btn-outline-primary'],
                ['label' => 'Percakapan', 'url' => '?page=chat-detail&ticket=RA-20260925-5BC21', 'class' => 'btn-primary'],
            ],
        ],
    ],
    'pelapor' => [
        [
            'ticket' => 'RA-20261018-4K7P2',
            'status' => 'verifying',
            'status_label' => 'Dalam Verifikasi',
            'status_class' => 'text-bg-warning',
            'category' => 'verbal',
            'category_label' => 'Verbal',
            'urgency' => '4',
            'actions' => [
                ['label' => 'Detail', 'url' => '?page=detail-laporan', 'class' => 'btn-outline-primary'],
            ],
        ],
        [
            'ticket' => 'RA-20261012-8M3Q1',
            'status' => 'progress',
            'status_label' => 'Dalam Penanganan',
            'status_class' => 'text-bg-primary',
            'category' => 'nonverbal',
            'category_label' => 'Nonverbal',
            'urgency' => '3',
            'actions' => [
                ['label' => 'Detail', 'url' => '?page=detail-laporan', 'class' => 'btn-outline-primary'],
            ],
        ],
        [
            'ticket' => 'RA-20260928-7F3K9',
            'status' => 'completed',
            'status_label' => 'Selesai',
            'status_class' => 'text-bg-success',
            'category' => 'verbal',
            'category_label' => 'Verbal',
            'urgency' => '4',
            'actions' => [
                ['label' => 'Detail', 'url' => '?page=detail-laporan', 'class' => 'btn-outline-primary'],
            ],
        ],
    ],
];

$reportCount = count($reportsByRole[$role]);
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
    <?php if ($role === 'admin'): ?>
      <nav class="nav nav-pills gap-2 mb-4" aria-label="Navigasi Admin">
        <a class="nav-link active shadow-sm" href="?page=dashboard-admin" aria-current="page">
          <i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>Dashboard
        </a>
        <a class="nav-link text-secondary bg-white shadow-sm" href="#daftar-laporan">
          <i class="fa-solid fa-file-lines me-1" aria-hidden="true"></i>Laporan
        </a>
        <a class="nav-link text-secondary bg-white shadow-sm" href="?page=pengguna-admin">
          <i class="fa-solid fa-users me-1" aria-hidden="true"></i>Manajemen Pengguna
        </a>
        <a class="nav-link text-secondary bg-white shadow-sm" href="#rekapitulasi">
          <i class="fa-solid fa-chart-column me-1" aria-hidden="true"></i>Rekapitulasi
        </a>
      </nav>
    <?php endif; ?>

    <header class="mb-4 d-flex flex-column flex-md-row justify-content-between gap-3">
      <div>
        <h1 class="h3 fw-bold mb-1">Dashboard <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-body-secondary mb-0"><?= htmlspecialchars($dashboardDescriptions[$role], ENT_QUOTES, 'UTF-8') ?></p>
      </div>
      <?php if ($role !== 'pelapor'): ?>
        <form action="<?= htmlspecialchars($authUrl, ENT_QUOTES, 'UTF-8') ?>" method="post">
          <input type="hidden" name="action" value="logout">
          <button type="submit" class="btn btn-outline-secondary">
            <i class="fa-solid fa-right-from-bracket me-1" aria-hidden="true"></i>Logout
          </button>
        </form>
      <?php endif; ?>
    </header>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="profil-pengguna">
      <div class="card-body p-3 p-md-4">
        <h2 class="h5 fw-bold mb-3" id="profil-pengguna">Profil Pengguna</h2>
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
          <?php if ($role === 'pelapor'): ?>
            <div class="<?= htmlspecialchars($profileColumnClass, ENT_QUOTES, 'UTF-8') ?>">
              <dt class="text-body-secondary fw-normal mb-1">NIM/NIP</dt>
              <dd class="mb-0 fw-semibold"><?= htmlspecialchars($identityNumber, ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
          <?php endif; ?>
        </dl>
      </div>
    </section>

    <section class="row g-3 mb-4" aria-label="Statistik laporan">
      <?php foreach ($statisticsByRole[$role] as $statistic): ?>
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
        <?php foreach ($reportsByRole[$role] as $report): ?>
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
              <div class="col-6 col-lg-3">
                <div class="small text-body-secondary mb-1">Status Laporan</div>
                <span class="badge rounded-pill <?= htmlspecialchars($report['status_class'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($report['status_label'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <div class="col-6 col-lg-3">
                <div class="small text-body-secondary mb-1">Kategori</div>
                <span class="small fw-semibold"><?= htmlspecialchars($report['category_label'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <div class="col-6 col-lg-2">
                <div class="small text-body-secondary mb-1">Urgensi</div>
                <span class="small fw-semibold"><?= htmlspecialchars($report['urgency'], ENT_QUOTES, 'UTF-8') ?> / 5</span>
              </div>
              <div class="col-6 col-lg-1 d-flex flex-column gap-2 text-sm-end">
                <?php foreach ($report['actions'] as $action): ?>
                  <a href="<?= htmlspecialchars($action['url'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm <?= htmlspecialchars($action['class'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($action['label'], ENT_QUOTES, 'UTF-8') ?></a>
                <?php endforeach; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="d-none p-4 text-center text-body-secondary" data-report-empty>
        Tidak ada laporan yang cocok dengan pencarian atau filter.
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
                  <option value="new">Laporan Baru</option>
                  <option value="verifying">Dalam Verifikasi</option>
                  <option value="progress">Dalam Penanganan</option>
                  <option value="waiting">Menunggu Informasi</option>
                  <option value="completed">Selesai</option>
                </select>
              </div>
              <div class="mb-3">
                <label for="filter-kategori-laporan" class="form-label">Kategori</label>
                <select class="form-select" id="filter-kategori-laporan" data-report-category>
                  <option value="">Semua Kategori</option>
                  <option value="verbal">Verbal</option>
                  <option value="nonverbal">Nonverbal</option>
                  <option value="cyberbullying">Cyberbullying</option>
                  <option value="lainnya">Lainnya</option>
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

    <?php if ($role === 'admin'): ?>
      <section class="mt-4" id="rekapitulasi" aria-labelledby="judul-rekapitulasi">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
          <div>
            <h2 class="h4 fw-bold text-dark mb-1" id="judul-rekapitulasi">Rekapitulasi Kasus</h2>
            <p class="text-muted small mb-0">Ringkasan laporan, distribusi kasus, dan kinerja penanganan.</p>
          </div>
          <button type="button" class="btn btn-outline-primary text-nowrap">
            <i class="fa-solid fa-download me-2" aria-hidden="true"></i>Unduh Rekapitulasi
          </button>
        </div>
        <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" aria-label="Filter rekapitulasi">
          <form action="#rekapitulasi" method="get">
            <input type="hidden" name="page" value="dashboard-admin">
            <div class="row g-3 align-items-end">
              <div class="col-12 col-md-4">
                <label for="periode-rekap" class="form-label small fw-semibold">Periode laporan</label>
                <select id="periode-rekap" name="periode" class="form-select bg-light border-0">
                  <option value="bulan-ini">Bulan Ini</option>
                  <option value="bulan-lalu">Bulan Lalu</option>
                  <option value="3-bulan">3 Bulan Terakhir</option>
                  <option value="tahun-ini">Tahun Ini</option>
                </select>
              </div>
              <div class="col-12 col-md-4">
                <label for="kategori-rekap" class="form-label small fw-semibold">Kategori kasus</label>
                <select id="kategori-rekap" name="kategori" class="form-select bg-light border-0">
                  <option value="">Semua Kategori</option>
                  <option value="verbal">Verbal</option>
                  <option value="nonverbal">Nonverbal</option>
                  <option value="cyberbullying">Cyberbullying</option>
                  <option value="lainnya">Lainnya</option>
                </select>
              </div>
              <div class="col-12 col-md-4">
                <button type="submit" class="btn btn-primary w-100">
                  <i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Terapkan Filter
                </button>
              </div>
            </div>
          </form>
        </section>

        <section class="row g-3 mb-4" aria-label="Ringkasan laporan berdasarkan status">
          <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-muted">Total Laporan</div><div class="fs-4 fw-bold">66</div></div></div>
          <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-muted">Dalam Proses</div><div class="fs-4 fw-bold text-primary">18</div></div></div>
          <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-muted">Menunggu Informasi</div><div class="fs-4 fw-bold text-warning-emphasis">6</div></div></div>
          <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-muted">Selesai</div><div class="fs-4 fw-bold text-success">32</div></div></div>
        </section>

        <section class="row g-3 mb-4" aria-label="Distribusi laporan">
          <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">
              <h3 class="h5 fw-bold mb-1">Distribusi Kategori Kasus</h3>
              <p class="small text-muted mb-4">Jumlah laporan berdasarkan kategori kejadian.</p>
              <div class="d-flex flex-column gap-3">
                <div><div class="d-flex justify-content-between small mb-1"><span>Verbal</span><strong>24</strong></div><div class="progress" role="progressbar" aria-label="Verbal 24 dari 66 laporan" aria-valuenow="36" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-primary" style="width:36.4%"></div></div></div>
                <div><div class="d-flex justify-content-between small mb-1"><span>Nonverbal</span><strong>18</strong></div><div class="progress" role="progressbar" aria-label="Nonverbal 18 dari 66 laporan" aria-valuenow="27" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width:27.3%"></div></div></div>
                <div><div class="d-flex justify-content-between small mb-1"><span>Cyberbullying</span><strong>12</strong></div><div class="progress" role="progressbar" aria-label="Cyberbullying 12 dari 66 laporan" aria-valuenow="18" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-warning" style="width:18.2%"></div></div></div>
                <div><div class="d-flex justify-content-between small mb-1"><span>Kategori Lainnya</span><strong>12</strong></div><div class="progress" role="progressbar" aria-label="Kategori lainnya 12 dari 66 laporan" aria-valuenow="18" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-info" style="width:18.2%"></div></div></div>
              </div>
            </div>
          </div>
          <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">
              <h3 class="h5 fw-bold mb-1">Distribusi Status Laporan</h3>
              <p class="small text-muted mb-4">Perkembangan laporan berdasarkan status penanganan.</p>
              <div class="d-flex flex-column gap-3">
                <div><div class="d-flex justify-content-between small mb-1"><span>Laporan Baru</span><strong>10</strong></div><div class="progress" role="progressbar" aria-label="10 laporan baru dari 66" aria-valuenow="15" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-warning" style="width:15.2%"></div></div></div>
                <div><div class="d-flex justify-content-between small mb-1"><span>Dalam Penanganan</span><strong>18</strong></div><div class="progress" role="progressbar" aria-label="18 laporan dalam penanganan dari 66" aria-valuenow="27" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-primary" style="width:27.3%"></div></div></div>
                <div><div class="d-flex justify-content-between small mb-1"><span>Menunggu Informasi</span><strong>6</strong></div><div class="progress" role="progressbar" aria-label="6 laporan menunggu informasi dari 66" aria-valuenow="9" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-info" style="width:9.1%"></div></div></div>
                <div><div class="d-flex justify-content-between small mb-1"><span>Selesai</span><strong>32</strong></div><div class="progress" role="progressbar" aria-label="32 laporan selesai dari 66" aria-valuenow="48" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width:48.5%"></div></div></div>
              </div>
            </div>
          </div>
        </section>

        <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
          <h3 class="h5 fw-bold mb-1">Tren Laporan Bulanan</h3>
          <p class="small text-muted mb-3">Jumlah laporan dalam enam bulan terakhir.</p>
          <div class="row row-cols-6 g-2 align-items-end text-center" style="height:180px">
            <div class="col d-flex flex-column align-items-center justify-content-end"><span class="small">8</span><div class="bg-primary rounded-top w-100 mt-2" style="height:55px;max-width:48px"></div><span class="small text-muted mt-2">Apr</span></div>
            <div class="col d-flex flex-column align-items-center justify-content-end"><span class="small">12</span><div class="bg-primary rounded-top w-100 mt-2" style="height:82px;max-width:48px"></div><span class="small text-muted mt-2">Mei</span></div>
            <div class="col d-flex flex-column align-items-center justify-content-end"><span class="small">10</span><div class="bg-primary rounded-top w-100 mt-2" style="height:68px;max-width:48px"></div><span class="small text-muted mt-2">Jun</span></div>
            <div class="col d-flex flex-column align-items-center justify-content-end"><span class="small">15</span><div class="bg-primary rounded-top w-100 mt-2" style="height:100px;max-width:48px"></div><span class="small text-muted mt-2">Jul</span></div>
            <div class="col d-flex flex-column align-items-center justify-content-end"><span class="small">9</span><div class="bg-primary rounded-top w-100 mt-2" style="height:62px;max-width:48px"></div><span class="small text-muted mt-2">Agu</span></div>
            <div class="col d-flex flex-column align-items-center justify-content-end"><span class="small">12</span><div class="bg-primary rounded-top w-100 mt-2" style="height:82px;max-width:48px"></div><span class="small text-muted mt-2">Sep</span></div>
          </div>
          <p class="small text-muted mb-0 mt-3">Catatan: data grafik merupakan ilustrasi untuk MVP.</p>
        </section>
      </section>

      <section class="row g-3 mb-4" aria-labelledby="distribusi-satgas">
        <div class="col-12 col-lg-6">
          <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">
            <h2 class="h5 fw-bold mb-4" id="distribusi-satgas">Distribusi Laporan Satgas</h2>
            <div class="d-flex align-items-center gap-3 mb-3">
              <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:40px;height:40px;min-width:40px"><i class="fa-solid fa-user" aria-hidden="true"></i></div>
              <div class="flex-grow-1"><div class="fw-semibold small">Siti Rahma</div><div class="text-muted small">3 laporan · 2 dalam proses</div><div class="progress mt-2" style="height:6px"><div class="progress-bar" style="width:60%"></div></div></div>
              <span class="small fw-semibold">60%</span>
            </div>
            <div class="d-flex align-items-center gap-3 mb-3">
              <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:40px;height:40px;min-width:40px"><i class="fa-solid fa-user" aria-hidden="true"></i></div>
              <div class="flex-grow-1"><div class="fw-semibold small">Ahmad Fauzi</div><div class="text-muted small">5 laporan · 3 dalam proses</div><div class="progress mt-2" style="height:6px"><div class="progress-bar bg-success" style="width:60%"></div></div></div>
              <span class="small fw-semibold">60%</span>
            </div>
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width:40px;height:40px;min-width:40px"><i class="fa-solid fa-user" aria-hidden="true"></i></div>
              <div class="flex-grow-1"><div class="fw-semibold small">Dewi Putri</div><div class="text-muted small">4 laporan · 1 dalam proses</div><div class="progress mt-2" style="height:6px"><div class="progress-bar bg-warning" style="width:25%"></div></div></div>
              <span class="small fw-semibold">25%</span>
            </div>
          </div>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <div id="app-footer"></div>
  <script type="module" src="frontend/js/report-list.js"></script>
</body>
</html>
