<?php
require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
start_session();

if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Pelapor', '../../?page=login');
}

$user = $_SESSION['user'] ?? [];
$loginUrl = defined('RUANG_AMAN_ENTRY') ? '?page=login' : '../../?page=login';

if (($user['role'] ?? '') !== 'Pelapor' || empty($user['id_user'])) {
    header('Location: ' . $loginUrl);
    exit;
}

try {
    $statement = getDBConnection()->prepare(
        'SELECT u.email, u.identity_number, u.created_at, u.email_verified_at, r.role_name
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
    error_log('Unable to load Pelapor profile: ' . $exception->getMessage());
    http_response_code(503);
    exit('Profil akun tidak dapat dimuat saat ini.');
}

if (!$profile || strcasecmp((string) $profile['role_name'], 'Pelapor') !== 0) {
    unset($_SESSION['user']);
    header('Location: ' . $loginUrl);
    exit;
}

$registeredAt = date('d M Y', strtotime((string) $profile['created_at']));
$isEmailVerified = !empty($profile['email_verified_at']);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Pelapor | RuangAman</title>
    <script type="module" src="frontend/js/layout.js"></script>
  </head>

  <body>
    <div id="app-navbar"></div>

    <main class="container py-4">
      <div class="row justify-content-center">
        <div class="col-12">
          <section
            class="card border-0 shadow-sm mb-4"
            aria-labelledby="profil-pelapor"
          >
            <div class="card-body p-3 p-md-4">
              <h2 class="h4 fw-bold mb-3" id="profil-pelapor">
                Profil Pelapor
              </h2>
              <dl class="row g-3 mb-0 small">
                <div class="col-12 col-md-5">
                  <dt class="text-body-secondary fw-normal mb-1">Email</dt>
                  <dd class="mb-0 fw-semibold text-break">
                    <?= htmlspecialchars((string) $profile['email'], ENT_QUOTES, 'UTF-8') ?>
                    <span
                      class="badge rounded-pill <?= $isEmailVerified ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?> ms-1"
                    >
                      <i
                        class="fa-solid <?= $isEmailVerified ? 'fa-circle-check' : 'fa-circle-exclamation' ?> me-1"
                        aria-hidden="true"
                      ></i
                      ><?= $isEmailVerified ? 'Terverifikasi' : 'Belum Terverifikasi' ?>
                    </span>
                  </dd>
                </div>
                <div class="col-6 col-md-3">
                  <dt class="text-body-secondary fw-normal mb-1">NIM</dt>
                  <dd class="mb-0 fw-semibold"><?= htmlspecialchars((string) ($profile['identity_number'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="col-6 col-md-4">
                  <dt class="text-body-secondary fw-normal mb-1">
                    Terdaftar sejak
                  </dt>
                  <dd class="mb-0 fw-semibold"><?= htmlspecialchars($registeredAt, ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
              </dl>
            </div>
          </section>
          <section class="row g-3 mb-4" aria-label="Ringkasan laporan">
            <div class="col-6 col-md-4">
              <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                  <div class="small text-body-secondary">Total Laporan</div>
                  <div class="fs-3 fw-bold">3</div>
                </div>
              </div>
            </div>
            <div class="col-6 col-md-4">
              <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                  <div class="small text-body-secondary">Dalam Proses</div>
                  <div class="fs-3 fw-bold text-primary">2</div>
                </div>
              </div>
            </div>
            <div class="col-12 col-md-4">
              <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                  <div class="small text-body-secondary">Selesai</div>
                  <div class="fs-3 fw-bold text-success">1</div>
                </div>
              </div>
            </div>
          </section>

          <section aria-labelledby="daftar-laporan">
            <div
              class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-3 mb-3"
            >
              <div class="flex-grow-1">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                  <h2 class="h5 fw-bold mb-0" id="daftar-laporan">
                    Laporan Saya
                  </h2>
                </div>
                <p class="small text-body-secondary mb-0">
                  Pilih laporan untuk melihat Detail dan riwayat penanganannya.
                </p>
              </div>
              <div class="d-grid d-sm-flex">
                <a href="?page=report-form" class="btn btn-primary flex-shrink-0">
                  <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Buat
                  Laporan
                </a>
              </div>
            </div>

            <div class="d-flex flex-column gap-3">
              <a
                href="?page=detail-laporan"
                class="card border-0 shadow-sm text-decoration-none"
              >
                <div class="card-body p-3 p-md-4">
                  <div
                    class="d-flex justify-content-between align-items-start gap-3"
                  >
                    <div class="flex-grow-1">
                      <h3 class="h6 font-monospace fw-bold text-primary mb-1">
                        RA-20261018-4K7P2
                      </h3>
                      <div class="small text-body-secondary">
                        Verbal · 18 Oktober 2026 · Ruang Kelas
                      </div>
                    </div>
                    <span
                      class="badge rounded-pill text-bg-warning flex-shrink-0"
                      >Dalam Verifikasi</span
                    >
                  </div>
                  <div
                    class="d-flex justify-content-between align-items-center border-top mt-3 pt-3"
                  >
                    <span class="small text-body-secondary"
                      >Diperbarui 18 Oktober 2026</span
                    >
                    <span class="small fw-semibold text-primary"
                      >Lihat Detail
                      <i
                        class="fa-solid fa-arrow-right ms-1"
                        aria-hidden="true"
                      ></i
                    ></span>
                  </div>
                </div>
              </a>

              <a
                href="?page=detail-laporan"
                class="card border-0 shadow-sm text-decoration-none"
              >
                <div class="card-body p-3 p-md-4">
                  <div
                    class="d-flex justify-content-between align-items-start gap-3"
                  >
                    <div class="flex-grow-1">
                      <h3 class="h6 font-monospace fw-bold text-primary mb-1">
                        RA-20261012-8M3Q1
                      </h3>
                      <div class="small text-body-secondary">
                        Nonverbal · 12 Oktober 2026 · Area Kampus
                      </div>
                    </div>
                    <span
                      class="badge rounded-pill text-bg-primary flex-shrink-0"
                      >Dalam Penanganan</span
                    >
                  </div>
                  <div
                    class="d-flex justify-content-between align-items-center border-top mt-3 pt-3"
                  >
                    <span class="small text-body-secondary"
                      >Diperbarui 16 Oktober 2026</span
                    >
                    <span class="small fw-semibold text-primary"
                      >Lihat Detail
                      <i
                        class="fa-solid fa-arrow-right ms-1"
                        aria-hidden="true"
                      ></i
                    ></span>
                  </div>
                </div>
              </a>

              <a
                href="?page=detail-laporan"
                class="card border-0 shadow-sm text-decoration-none"
              >
                <div class="card-body p-3 p-md-4">
                  <div
                    class="d-flex justify-content-between align-items-start gap-3"
                  >
                    <div class="flex-grow-1">
                      <h3 class="h6 font-monospace fw-bold text-primary mb-1">
                        RA-20260928-7F3K9
                      </h3>
                      <div class="small text-body-secondary">
                        Verbal · 28 September 2026 · Ruang Kelas
                      </div>
                    </div>
                    <span
                      class="badge rounded-pill text-bg-success flex-shrink-0"
                      >Selesai</span
                    >
                  </div>
                  <div
                    class="d-flex justify-content-between align-items-center border-top mt-3 pt-3"
                  >
                    <span class="small text-body-secondary"
                      >Diperbarui 10 Oktober 2026</span
                    >
                    <span class="small fw-semibold text-primary"
                      >Lihat Detail
                      <i
                        class="fa-solid fa-arrow-right ms-1"
                        aria-hidden="true"
                      ></i
                    ></span>
                  </div>
                </div>
              </a>
            </div>
          </section>
        </div>
      </div>
    </main>

    <footer class="app-footer">
      <div class="container">
        <div class="row g-4">
          <div class="col-12 col-md-6 col-lg-5">
            <div class="footer-brand">
              <img
                class="footer-brand-logo"
                src="frontend/images/ruang_aman_logo.jpeg"
                alt="Logo RuangAman"
                width="36"
                height="38"
              />
              <div class="footer-brand-name">RuangAman</div>
            </div>
            <p class="footer-description">
              Platform pelaporan dan edukasi untuk membantu menciptakan
              lingkungan kampus yang aman, nyaman, dan bebas dari kekerasan.
            </p>
          </div>
          <div class="col-6 col-md-3 col-lg-3">
            <h2 class="footer-heading">Navigasi</h2>
            <div class="footer-links">
              <a href="?page=beranda">Beranda</a>
              <a href="?page=report-form">Buat Laporan</a>
              <a href="?page=lacak-laporan">Lacak Laporan</a>
              <a href="?page=edukasi">Informasi Edukasi</a>
            </div>
          </div>
          <div class="col-6 col-md-3 col-lg-4">
            <h2 class="footer-heading">Bantuan</h2>
            <div class="footer-links">
              <a href="?page=kontak-darurat">Kontak Darurat</a>
              <a href="?page=detail-edukasi">Panduan Pelaporan</a>
            </div>
          </div>
        </div>
        <div class="footer-bottom">
          <p class="mb-2 text-center">
            &copy; 2026 RuangAman. Seluruh hak cipta dilindungi.
          </p>
        </div>
      </div>
    </footer>

  </body>
</html>