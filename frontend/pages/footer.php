<?php
require_once __DIR__ . '/../../backend/includes/session.php';
start_session();
require_once __DIR__ . '/../../backend/includes/authorization.php';

$footerUser = get_authenticated_user();
$showCreateReportLink = $footerUser === null
    || normalize_role($footerUser['role']) === 'pelapor';
?>

    <!-- FOOTER -->
    <footer class="app-footer">
      <div class="container">
        <div class="row g-4">
          <!-- Identitas Aplikasi -->
          <div class="col-12 col-md-6 col-lg-5">
            <div class="footer-brand">
              <img
                class="footer-brand-logo"
                data-brand-logo
                alt="Logo RuangAman"
                width="36"
                height="38"
              >

              <div class="footer-brand-name">RuangAman</div>
            </div>

            <p class="footer-description">
              Platform pelaporan dan edukasi untuk membantu menciptakan
              lingkungan kampus yang aman, nyaman, dan bebas dari kekerasan.
            </p>
          </div>

          <!-- Navigasi -->
          <div class="col-6 col-md-3 col-lg-3">
            <h2 class="footer-heading">Navigasi</h2>

            <div class="footer-links">
              <a href="?page=beranda"> Beranda </a>

              <?php if ($showCreateReportLink): ?>
                <a href="?page=report-form"> Buat Laporan </a>
              <?php endif; ?>

              <a href="?page=lacak-laporan"> Lacak Laporan </a>

              <a href="?page=edukasi"> Informasi Edukasi </a>
            </div>
          </div>

          <!-- Bantuan -->
          <div class="col-6 col-md-3 col-lg-4">
            <h2 class="footer-heading">Bantuan</h2>

            <div class="footer-links">
              <a href="?page=kontak-darurat"> Kontak Darurat </a>

              <a href="?page=detail-edukasi"> Panduan Pelaporan </a>
            </div>
          </div>
        </div>

        <!-- Copyright -->
        <div class="footer-bottom">
          <p class="mb-2 text-center">
            &copy; 2026 RuangAman. Seluruh hak cipta dilindungi.
          </p>
        </div>
      </div>
    </footer>