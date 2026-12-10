<?php
require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
start_session();

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$marker = '/frontend/pages/';
$position = strpos($scriptName, $marker);
$projectBase = $position !== false
    ? substr($scriptName, 0, $position)
    : rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
$authUrl = ($projectBase ?: '') . '/backend/processes/auth.php';
$loginUrl = ($projectBase ?: '') . '/index.php?page=login-admin';
$auth = $_SESSION['auth'] ?? [];

if (($auth['role'] ?? '') !== 'Admin' || empty($auth['id_user'])) {
    header('Location: ' . $loginUrl);
    exit;
}

try {
    $statement = getDBConnection()->prepare(
        'SELECT u.name, u.email, u.created_at, r.role_name
         FROM users u
         INNER JOIN roles r ON r.id_role = u.id_role
         WHERE u.id_user = :id_user
           AND u.account_status = :account_status
         LIMIT 1'
    );
    $statement->execute([
        'id_user' => (int) $auth['id_user'],
        'account_status' => 'active',
    ]);
    $profile = $statement->fetch();
} catch (RuntimeException | PDOException $exception) {
    error_log('Unable to load Admin profile: ' . $exception->getMessage());
    http_response_code(503);
    exit('Profil akun tidak dapat dimuat saat ini.');
}

if (!$profile || strcasecmp((string) $profile['role_name'], 'Admin') !== 0) {
    unset($_SESSION['auth']);
    header('Location: ' . $loginUrl);
    exit;
}

$registeredAt = date('d M Y', strtotime((string) $profile['created_at']));
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Admin', '../../?page=login-admin');
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin - RuangAman</title>

  <script
    type="module"
    src="frontend/js/layout.js"
  ></script>
</head>

<body class="bg-light">

  <!-- Navbar reusable -->
  <div id="app-navbar"></div>

  <!-- Main Content -->
  <main class="container py-4">

    <!-- Role Navigation -->
    <nav class="nav nav-pills gap-2 mb-4" aria-label="Navigasi Admin">
        <a class="nav-link active shadow-sm" href="?page=dashboard-admin" aria-current="page">
            <i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>
            Dashboard
        </a>
        <a class="nav-link text-secondary bg-white shadow-sm" href="#laporan-baru">
            <i class="fa-solid fa-file-lines me-1" aria-hidden="true"></i>
            Laporan
        </a>
        <a class="nav-link text-secondary bg-white shadow-sm" href="?page=pengguna-admin">
            <i class="fa-solid fa-users me-1" aria-hidden="true"></i>
            Manajemen Pengguna
        </a>
        <a class="nav-link text-secondary bg-white shadow-sm" href="#rekapitulasi">
            <i class="fa-solid fa-chart-column me-1" aria-hidden="true"></i>
            Rekapitulasi
        </a>
        <form action="<?= htmlspecialchars($authUrl, ENT_QUOTES, 'UTF-8') ?>" method="post" class="ms-lg-auto">
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="nav-link text-secondary bg-white shadow-sm border-0">
                <i class="fa-solid fa-right-from-bracket me-1" aria-hidden="true"></i>
                Logout
            </button>
        </form>
    </nav>

    <!-- Heading -->
    <section class="mb-4">
        <h1 class="h3 fw-bold text-dark mb-1">Dashboard Admin</h1>
        <p class="text-muted mb-0">
            Kelola laporan, tetapkan Satgas, dan pantau perkembangan penanganan kasus RuangAman.
        </p>
    </section>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="profil-admin">
        <div class="card-body p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3" id="profil-admin">Profil Admin</h2>
            <dl class="row g-3 mb-0 small">
                <div class="col-12 col-md-4">
                    <dt class="text-body-secondary fw-normal mb-1">Nama</dt>
                    <dd class="mb-0 fw-semibold"><?= htmlspecialchars((string) $profile['name'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="col-12 col-md-4">
                    <dt class="text-body-secondary fw-normal mb-1">Email</dt>
                    <dd class="mb-0 fw-semibold text-break"><?= htmlspecialchars((string) $profile['email'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="col-12 col-md-4">
                    <dt class="text-body-secondary fw-normal mb-1">Terdaftar sejak</dt>
                    <dd class="mb-0 fw-semibold"><?= htmlspecialchars($registeredAt, ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="col-12 col-md-4">
                    <dt class="text-body-secondary fw-normal mb-1">IP</dt>
                    <dd class="mb-0 fw-semibold" aria-label="IP belum tersedia">—</dd>
                </div>
            </dl>
        </div>
    </section>

    <!-- Statistik -->
    <section class="row g-3 mb-4">

        <!-- Laporan Baru -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-warning-subtle text-warning rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="fa-solid fa-file-circle-plus"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark lh-1">12</div>
                        <div class="text-muted small mt-1">Laporan Baru</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dalam Proses -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="fa-solid fa-spinner"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark lh-1">18</div>
                        <div class="text-muted small mt-1">Dalam Proses</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Prioritas Tinggi -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-danger-subtle text-danger rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark lh-1">4</div>
                        <div class="text-muted small mt-1">Prioritas Tinggi</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Selesai -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark lh-1">32</div>
                        <div class="text-muted small mt-1">Selesai</div>
                    </div>
                </div>
            </div>
        </div>

    </section>

    <!-- Laporan Baru -->
    <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" id="laporan-baru">

        <div class="mb-3">
            <h2 class="fs-5 fw-bold text-dark mb-0">Laporan Baru</h2>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">

                <thead class="table-light text-secondary small text-uppercase">
                    <tr>
                        <th scope="col">No. Tiket</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Tingkat</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody class="small">

                    <tr>
                        <td>
                            <span class="font-monospace fw-semibold text-primary">
                                RA-20260928-7F3K9
                            </span>
                        </td>
                        <td>Verbal</td>
                        <td>28 Sep 2026</td>
                        <td>
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 rounded-pill">
                                4 / 5
                            </span>
                        </td>
                        <td>
                            <a href="?page=detail-laporan-admin" class="btn btn-primary btn-sm px-3">
                                Periksa
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="font-monospace fw-semibold text-primary">
                                RA-20260928-2KBL1
                            </span>
                        </td>
                        <td>Cyberbullying</td>
                        <td>28 Sep 2026</td>
                        <td>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 rounded-pill">
                                5 / 5
                            </span>
                        </td>
                        <td>
                            <a href="?page=detail-laporan-admin" class="btn btn-primary btn-sm px-3">
                                Periksa
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="font-monospace fw-semibold text-primary">
                                RA-20260927-9Q2M4
                            </span>
                        </td>
                        <td>Nonverbal</td>
                        <td>27 Sep 2026</td>
                        <td>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1 rounded-pill">
                                3 / 5
                            </span>
                        </td>
                        <td>
                            <a href="?page=detail-laporan-admin" class="btn btn-primary btn-sm px-3">
                                Periksa
                            </a>
                        </td>
                    </tr>

                </tbody>

            </table>
        </div>

    </section>

    <!-- Rekapitulasi kasus khusus admin -->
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
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                    <div class="small text-muted">Total Laporan</div><div class="fs-4 fw-bold">66</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                    <div class="small text-muted">Dalam Proses</div><div class="fs-4 fw-bold text-primary">18</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                    <div class="small text-muted">Menunggu Informasi</div><div class="fs-4 fw-bold text-warning-emphasis">6</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                    <div class="small text-muted">Selesai</div><div class="fs-4 fw-bold text-success">32</div>
                </div>
            </div>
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

    <!-- Distribusi dan Statistik Satgas -->
    <section class="row g-3">

        <!-- Distribusi Satgas -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">

                <h2 class="fs-5 fw-bold text-dark mb-4">
                    Distribusi Laporan Satgas
                </h2>

                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold small text-dark">Siti Rahma</div>
                        <div class="text-muted extra-small">
                            3 laporan · 2 dalam proses
                        </div>
                        <div class="progress mt-2" style="height: 6px;">
                            <div class="progress-bar" style="width: 60%;"></div>
                        </div>
                    </div>
                    <span class="small fw-semibold text-dark">60%</span>
                </div>

                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold small text-dark">Ahmad Fauzi</div>
                        <div class="text-muted extra-small">
                            5 laporan · 3 dalam proses
                        </div>
                        <div class="progress mt-2" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: 60%;"></div>
                        </div>
                    </div>
                    <span class="small fw-semibold text-dark">60%</span>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold small text-dark">Dewi Putri</div>
                        <div class="text-muted extra-small">
                            4 laporan · 1 dalam proses
                        </div>
                        <div class="progress mt-2" style="height: 6px;">
                            <div class="progress-bar bg-warning" style="width: 25%;"></div>
                        </div>
                    </div>
                    <span class="small fw-semibold text-dark">25%</span>
                </div>

            </div>
        </div>

    </section>

  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>
</html>