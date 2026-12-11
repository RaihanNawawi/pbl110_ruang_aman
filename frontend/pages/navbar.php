<?php

require_once __DIR__ . '/../../backend/includes/session.php';

start_session();

$auth = $_SESSION['auth'] ?? null;

?>

<!-- 1. NAVBAR -->
<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container">
    <a
      class="navbar-brand d-flex align-items-center gap-2"
      href="?page=beranda">
      <img
        class="brand-logo"
        data-brand-logo
        alt="Logo RuangAman"
        width="40"
        height="42">

      <div>
        <div class="brand-name">RuangAman</div>
        <div class="brand-subtitle">by Politeknik Negeri Batam</div>
      </div>
    </a>

    <button
      class="navbar-toggler"
      type="button"
      data-bs-toggle="collapse"
      data-bs-target="#navbarMenu"
      aria-controls="navbarMenu"
      aria-expanded="false"
      aria-label="Buka menu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarMenu">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="?page=beranda"> Beranda </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="?page=data-diri"> Buat Laporan </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="?page=edukasi"> Edukasi </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="?page=kontak-darurat"> Kontak </a>
        </li>


        <li class="nav-item nav-login-item">
          <?php if ($auth !== null): ?>

            <a
              class="btn btn-outline-danger nav-login"
              href="backend/processes/logout.php">
              Logout
            </a>

          <?php else: ?>

            <a
              class="btn btn-outline-primary nav-login"
              href="?page=login">
              Masuk
            </a>

          <?php endif; ?>
        </li>

      </ul>
    </div>
  </div>
</nav>