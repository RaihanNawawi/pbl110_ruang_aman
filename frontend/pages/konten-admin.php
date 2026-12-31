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
  <title>Manajemen Konten - Admin RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>

  <main class="container py-4">
    <header class="mb-4">
      <h1 class="h3 fw-bold mb-1">Manajemen Konten</h1>
      <p class="text-body-secondary mb-0">Pengelolaan konten edukasi akan tersedia di halaman ini.</p>
    </header>

    <section class="card border-0 shadow-sm rounded-4">
      <div class="card-body p-4 text-body-secondary">
        Halaman ini merupakan template dan belum memiliki fitur pengelolaan konten.
      </div>
    </section>
  </main>

  <div id="app-footer"></div>
</body>
</html>
