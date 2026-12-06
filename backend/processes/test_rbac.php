<?php

/**
 * Halaman Pengujian Terpisah — Role-Based Access Control (RBAC)
 * RuangAman — Issue #34 (BE-06)
 *
 * Hanya aktif saat $app_env === 'development' (backend/config/app.php).
 * Digunakan untuk mensimulasikan authentication state $_SESSION['user'] sesuai kontrak BE-05
 * agar pengujian akses Admin, Satgas, Pelapor, Tanpa Login, dan Direct URL dapat dilakukan
 * di XAMPP sebelum BE-05 digabungkan.
 */

require_once __DIR__ . '/../../backend/config/app.php';
require_once __DIR__ . '/../includes/authorization.php';

if (($app_env ?? 'production') !== 'development') {
    render_forbidden('Halaman pengujian RBAC hanya tersedia pada environment development.');
}

auth_ensure_session();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $simulate = $_POST['simulate'] ?? '';

    if ($simulate === 'admin') {
        $_SESSION['user'] = [
            'id_user' => 1,
            'name' => 'Admin Nur',
            'email' => 'admin.nur@polibatam.ac.id',
            'role' => 'Admin',
        ];
    } elseif ($simulate === 'satgas') {
        $_SESSION['user'] = [
            'id_user' => 2,
            'name' => 'Siti Rahma',
            'email' => 'siti.rahma@polibatam.ac.id',
            'role' => 'Satgas',
        ];
    } elseif ($simulate === 'pelapor') {
        $_SESSION['user'] = [
            'id_user' => 3,
            'name' => 'Pelapor Demo',
            'email' => 'pelapor@example.com',
            'role' => 'Pelapor',
        ];
    } elseif ($simulate === 'logout') {
        unset($_SESSION['user']);
    }

    header('Location: test_rbac.php', true, 302);
    exit;
}

$currentUser = get_authenticated_user();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Uji RBAC Authorization — RuangAman</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-8">

        <div class="mb-4">
          <span class="badge text-bg-warning mb-2">BE-06 · Development RBAC Test Harness</span>
          <h1 class="h3 fw-bold mb-1">Pengujian Role-Based Access Control (RBAC)</h1>
          <p class="text-body-secondary mb-0">
            Simulasikan authentication state <code>$_SESSION['user']</code> lalu uji akses route Admin, Satgas, publik, dan akses langsung file.
          </p>
        </div>

        <section class="card border-0 shadow-sm mb-4">
          <div class="card-body">
            <h2 class="h6 fw-bold mb-3">Status Session Saat Ini</h2>
            <?php if ($currentUser !== null): ?>
              <div class="alert alert-success mb-3">
                <strong>Terautentikasi:</strong>
                <?= htmlspecialchars($currentUser['name'], ENT_QUOTES, 'UTF-8') ?>
                (<code><?= htmlspecialchars($currentUser['email'], ENT_QUOTES, 'UTF-8') ?></code>) —
                Role: <span class="badge text-bg-primary"><?= htmlspecialchars($currentUser['role'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            <?php else: ?>
              <div class="alert alert-secondary mb-3">
                <strong>Belum Login (Guest / Tanpa Session)</strong>
              </div>
            <?php endif; ?>

            <form method="post" class="d-flex flex-wrap gap-2">
              <button type="submit" name="simulate" value="admin" class="btn btn-primary btn-sm">Set Session: Admin</button>
              <button type="submit" name="simulate" value="satgas" class="btn btn-success btn-sm">Set Session: Satgas</button>
              <button type="submit" name="simulate" value="pelapor" class="btn btn-info btn-sm text-white">Set Session: Pelapor</button>
              <button type="submit" name="simulate" value="logout" class="btn btn-outline-danger btn-sm">Hapus Session (Tanpa Login)</button>
            </form>
          </div>
        </section>

        <section class="card border-0 shadow-sm">
          <div class="card-body">
            <h2 class="h6 fw-bold mb-3">Tautan Uji Akses</h2>
            <div class="list-group">
              <a href="../../?page=dashboard-admin" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span><code>/?page=dashboard-admin</code> (Hanya Admin)</span>
                <span class="badge text-bg-primary">Admin</span>
              </a>
              <a href="../../?page=dashboard-satgas" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span><code>/?page=dashboard-satgas</code> (Hanya Satgas)</span>
                <span class="badge text-bg-success">Satgas</span>
              </a>
              <a href="../../frontend/pages/dashboard-admin.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span><code>/frontend/pages/dashboard-admin.php</code> (Uji Direct URL Bypass)</span>
                <span class="badge text-bg-danger">Direct Guard</span>
              </a>
              <a href="../../frontend/pages/dashboard-satgas.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span><code>/frontend/pages/dashboard-satgas.php</code> (Uji Direct URL Bypass)</span>
                <span class="badge text-bg-danger">Direct Guard</span>
              </a>
              <a href="../../?page=beranda" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span><code>/?page=beranda</code> (Halaman Publik)</span>
                <span class="badge text-bg-secondary">Publik</span>
              </a>
            </div>
          </div>
        </section>

      </div>
    </div>
  </main>
</body>
</html>
