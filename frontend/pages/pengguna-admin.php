<?php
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
  <title>Manajemen Pengguna - Admin RuangAman</title>

  <!-- Bootstrap 5.3 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- FontAwesome Icon -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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
        <a class="nav-link text-secondary bg-white shadow-sm" href="?page=dashboard-admin">
            <i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>
            Dashboard
        </a>
        <a class="nav-link active shadow-sm" href="?page=pengguna-admin" aria-current="page">
            <i class="fa-solid fa-users me-1" aria-hidden="true"></i>
            Manajemen Pengguna
        </a>
    </nav>

    <!-- Page Heading -->
    <section class="mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">
                    Manajemen Pengguna
                </h1>
                <p class="text-muted mb-0">
                    Kelola akun, peran, dan hak akses pengguna RuangAman.
                </p>
            </div>

            <a href="?page=form-pengguna-admin" class="btn btn-primary px-3">
                <i class="fa-solid fa-user-plus me-2"></i>
                Tambah Pengguna
            </a>
        </div>
    </section>

    <!-- Summary -->
    <section class="row g-3 mb-4">

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark lh-1 mb-1">128</div>
                        <div class="text-muted small">Total Pengguna</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark lh-1 mb-1">116</div>
                        <div class="text-muted small">Akun Aktif</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-danger-subtle text-danger rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark lh-1 mb-1">2</div>
                        <div class="text-muted small">Administrator</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-warning-subtle text-warning border border-warning-subtle rounded-circle d-flex align-items-center justify-content-center fs-5" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="fa-solid fa-user-clock"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark lh-1 mb-1">12</div>
                        <div class="text-muted small">Akun Nonaktif</div>
                    </div>
                </div>
            </div>
        </div>

    </section>

    <!-- User Table -->
    <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4">

        <div class="mb-4">
            <h2 class="fs-5 fw-bold text-dark mb-1">
                Daftar Pengguna
            </h2>
            <p class="text-muted small mb-0">
                Cari dan kelola akun yang terdaftar di sistem.
            </p>
        </div>

        <!-- Search & Filters -->
        <form method="get" class="mb-4">
            <input type="hidden" name="page" value="pengguna-admin">
            <div class="row g-3">

                <div class="col-12 col-lg-5">
                    <label for="search-user" class="form-label small fw-semibold text-dark">
                        Cari Pengguna
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0">
                            <i class="fa-solid fa-magnifying-glass text-secondary"></i>
                        </span>
                        <input
                            type="search"
                            class="form-control bg-light border-0 shadow-none"
                            id="search-user"
                            name="q"
                            placeholder="Nama atau email pengguna..."
                        >
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <label for="filter-role" class="form-label small fw-semibold text-dark">
                        Peran
                    </label>
                    <select class="form-select bg-light border-0 shadow-none"
                            id="filter-role"
                            name="role">
                        <option value="">Semua Peran</option>
                        <option value="admin">Administrator</option>
                        <option value="satgas">Satgas PPKS</option>
                        <option value="pelapor">Pelapor</option>
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="filter-status" class="form-label small fw-semibold text-dark">
                        Status
                    </label>
                    <select class="form-select bg-light border-0 shadow-none"
                            id="filter-status"
                            name="status">
                        <option value="">Semua</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>

                <div class="col-12 col-lg-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fa-solid fa-filter me-1"></i>
                        Filter
                    </button>
                </div>

            </div>
        </form>

        <!-- Responsive Table -->
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">

                <thead class="table-light text-secondary small text-uppercase">
                    <tr>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Status</th>
                        <th scope="col">Tanggal Dibuat</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody class="small">

                    <!-- User 1 -->
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px; min-width: 38px;">
                                    SR
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">Siti Rahma</div>
                                    <div class="text-muted extra-small" style="font-size: 0.775rem;">siti.rahma@polibatam.ac.id</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 rounded-pill">
                                Satgas PPKS
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                                <i class="fa-solid fa-circle-check me-1"></i>
                                Aktif
                            </span>
                        </td>
                        <td>20 Sep 2026</td>
                        <td>
                            <a href="?page=detail-pengguna-admin"
                               class="btn btn-sm btn-outline-primary me-1"
                               aria-label="Detail Siti Rahma">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="?page=form-pengguna-admin"
                               class="btn btn-sm btn-outline-secondary"
                               aria-label="Edit Siti Rahma">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                        </td>
                    </tr>

                    <!-- User 2 -->
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px; min-width: 38px; background-color: #7c3aed;">
                                    AN
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">Admin Nur</div>
                                    <div class="text-muted extra-small" style="font-size: 0.775rem;">admin.nur@polibatam.ac.id</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge text-white px-2 py-1 rounded-pill" style="background-color: #7c3aed;">
                                Administrator
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                                <i class="fa-solid fa-circle-check me-1"></i>
                                Aktif
                            </span>
                        </td>
                        <td>15 Sep 2026</td>
                        <td>
                            <a href="?page=detail-pengguna-admin"
                               class="btn btn-sm btn-outline-primary me-1"
                               aria-label="Detail Admin Nur">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="?page=form-pengguna-admin"
                               class="btn btn-sm btn-outline-secondary"
                               aria-label="Edit Admin Nur">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                        </td>
                    </tr>

                    <!-- User 3 -->
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px; min-width: 38px;">
                                    RN
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">Raihan Nawawi</div>
                                    <div class="text-muted extra-small" style="font-size: 0.775rem;">raihan@example.com</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 rounded-pill">
                                Pelapor
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                                <i class="fa-solid fa-circle-check me-1"></i>
                                Aktif
                            </span>
                        </td>
                        <td>10 Sep 2026</td>
                        <td>
                            <a href="?page=detail-pengguna-admin"
                               class="btn btn-sm btn-outline-primary me-1"
                               aria-label="Detail Raihan Nawawi">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="?page=form-pengguna-admin"
                               class="btn btn-sm btn-outline-secondary"
                               aria-label="Edit Raihan Nawawi">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                        </td>
                    </tr>

                    <!-- User 4 -->
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px; min-width: 38px;">
                                    MF
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">Muhammad Farhan</div>
                                    <div class="text-muted extra-small" style="font-size: 0.775rem;">farhan@example.com</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 rounded-pill">
                                Pelapor
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 rounded-pill">
                                <i class="fa-solid fa-circle-xmark me-1"></i>
                                Nonaktif
                            </span>
                        </td>
                        <td>05 Sep 2026</td>
                        <td>
                            <a href="?page=detail-pengguna-admin"
                               class="btn btn-sm btn-outline-primary me-1"
                               aria-label="Detail Muhammad Farhan">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="?page=form-pengguna-admin"
                               class="btn btn-sm btn-outline-secondary"
                               aria-label="Edit Muhammad Farhan">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                        </td>
                    </tr>

                </tbody>

            </table>
        </div>

        <!-- Pagination -->
        <nav class="mt-3" aria-label="Navigasi daftar pengguna">
            <ul class="pagination pagination-sm justify-content-end mb-0">
                <li class="page-item disabled">
                    <a class="page-link" href="#" aria-label="Sebelumnya">
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>
                </li>

                <li class="page-item active">
                    <a class="page-link" href="#" aria-current="page">1</a>
                </li>

                <li class="page-item">
                    <a class="page-link" href="#">2</a>
                </li>

                <li class="page-item">
                    <a class="page-link" href="#">3</a>
                </li>

                <li class="page-item">
                    <a class="page-link" href="#" aria-label="Berikutnya">
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>

    </section>

  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>
</html>