<?php
require_once __DIR__ . '/../../backend/includes/authorization.php';
$authenticatedUser = get_authenticated_user();
$role = $authenticatedUser === null
    ? ''
    : normalize_role($authenticatedUser['role']);
$isPelapor = $role === 'pelapor';
$isSatgas = $role === 'satgas';
$isAdmin = $role === 'admin';
$isAuthenticatedNavbar = $isPelapor || $isSatgas || $isAdmin;
$roleName = $isPelapor ? 'Pelapor' : ($isAdmin ? 'Admin' : 'Satgas');
$roleSlug = $isPelapor ? 'pelapor' : ($isAdmin ? 'admin' : 'satgas');
$dashboardHref = '?page=dashboard-' . $roleSlug;

if ($isPelapor) {
    $pelaporNotifications = [
        [
            'icon' => 'fa-regular fa-message',
            'icon_style' => 'bg-primary-subtle text-primary',
            'title' => 'Pesan dari Satgas',
            'date' => '24 Okt',
            'datetime' => '2026-10-24',
            'description' => 'Petugas mengirim tindak lanjut untuk laporan RA-20261018-4K7P2.',
            'action' => 'Baca pesan',
            'unread' => true,
        ],
        [
            'icon' => 'fa-solid fa-arrows-rotate',
            'icon_style' => 'bg-warning-subtle text-warning-emphasis',
            'title' => 'Status diperbarui',
            'date' => '22 Okt',
            'datetime' => '2026-10-22',
            'description' => 'Laporan RA-20261012-8M3Q1 sedang dalam penanganan oleh Satgas.',
        ],
        [
            'icon' => 'fa-solid fa-check',
            'icon_style' => 'bg-success-subtle text-success',
            'title' => 'Laporan selesai',
            'date' => '10 Okt',
            'datetime' => '2026-10-10',
            'description' => 'Penanganan laporan RA-20260928-7F3K9 telah selesai. Lihat riwayat status laporan.',
        ],
        [
            'icon' => 'fa-regular fa-file-lines',
            'icon_style' => 'bg-info-subtle text-info-emphasis',
            'title' => 'Laporan diterima',
            'date' => '8 Okt',
            'datetime' => '2026-10-08',
            'description' => 'Laporan RA-20260928-7F3K9 berhasil diterima dan sedang menunggu verifikasi.',
        ],
        [
            'icon' => 'fa-solid fa-arrows-rotate',
            'icon_style' => 'bg-warning-subtle text-warning-emphasis',
            'title' => 'Status diperbarui',
            'date' => '5 Okt',
            'datetime' => '2026-10-05',
            'description' => 'Laporan RA-20260928-7F3K9 mulai diproses oleh Satgas.',
        ],
    ];
}
?>

<?php if ($isAuthenticatedNavbar): ?>
  <nav class="navbar sticky-top" data-navbar-role="<?= htmlspecialchars($roleSlug, ENT_QUOTES, 'UTF-8') ?>">
    <div class="container">
      <div class="navbar-brand d-flex align-items-center gap-2 mb-0">
        <a
          class="navbar-brand d-flex align-items-center gap-2 mb-0"
          href="?page=beranda"
          aria-label="RuangAman - Beranda"
        >
          <img
            class="brand-logo"
            data-brand-logo
            alt="Logo RuangAman"
            width="40"
            height="42"
          />
          <span>
            <span class="brand-name d-block">RuangAman</span>
            <span class="brand-subtitle d-block">by Politeknik Negeri Batam</span>
          </span>
        </a>
      </div>

      <nav class="pelapor-desktop-nav" aria-label="Navigasi <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($isAdmin): ?>
        <a class="nav-link navbar-animated-link" data-admin-nav="dashboard" href="?page=dashboard-admin">Dashboard</a>
        <a class="nav-link navbar-animated-link" data-admin-nav="users" href="?page=manajemen-pengguna">Manajemen Pengguna</a>
        <a class="nav-link navbar-animated-link" data-admin-nav="content" href="?page=manajemen-konten">Manajemen Konten</a>
        <?php else: ?>
        <a
          class="nav-link navbar-animated-link"
          <?= $isPelapor ? 'data-pelapor-nav="reports"' : 'data-satgas-nav="cases"' ?>
          href="<?= htmlspecialchars($dashboardHref, ENT_QUOTES, 'UTF-8') ?>"
        ><?= $isPelapor ? 'Laporan Saya' : 'Laporan Ditugaskan' ?></a>
        <a class="nav-link navbar-animated-link" href="?page=edukasi">Edukasi</a>
        <a
          class="nav-link navbar-animated-link"
          href="?page=kontak-darurat"
        >Kontak Darurat</a>
        <?php endif; ?>
      </nav>

      <div class="d-flex align-items-center gap-2 ms-auto pelapor-navbar-actions">
        <?php if ($isSatgas || $isAdmin): ?>
        <?php
          $notificationId = $isAdmin ? 'Admin' : 'Satgas';
          $notificationButtonId = 'tombolNotifikasi' . $notificationId;
          $notificationMenuId = 'notifikasi' . $notificationId;
        ?>
        <div class="dropdown pelapor-notifications">
          <button
            class="btn btn-link link-secondary position-relative p-2"
            type="button"
            id="<?= htmlspecialchars($notificationButtonId, ENT_QUOTES, 'UTF-8') ?>"
            data-bs-toggle="dropdown"
            aria-expanded="false"
            aria-controls="<?= htmlspecialchars($notificationMenuId, ENT_QUOTES, 'UTF-8') ?>"
            aria-label="Buka notifikasi"
          >
            <i class="fa-regular fa-bell fs-5" aria-hidden="true"></i>
          </button>
          <div
            class="dropdown-menu dropdown-menu-end p-0 shadow-sm"
            id="<?= htmlspecialchars($notificationMenuId, ENT_QUOTES, 'UTF-8') ?>"
            aria-labelledby="<?= htmlspecialchars($notificationButtonId, ENT_QUOTES, 'UTF-8') ?>"
            aria-label="Daftar notifikasi"
          >
            <div class="p-3">
              <h2 class="h6 fw-semibold mb-1">Notifikasi</h2>
              <p class="small text-body-secondary mb-0">Belum ada notifikasi untuk ditampilkan.</p>
            </div>
          </div>
        </div>
        <?php endif; ?>
        <?php if ($isPelapor): ?>
        <div class="dropdown pelapor-notifications">
          <button
            class="btn btn-link link-secondary position-relative p-2"
            type="button"
            id="tombolNotifikasiPelapor"
            data-bs-toggle="dropdown"
            data-bs-auto-close="outside"
            data-bs-display="static"
            aria-expanded="false"
            aria-controls="notifikasiPelapor"
            aria-label="Buka 3 notifikasi"
          >
            <i class="fa-regular fa-bell fs-5" aria-hidden="true"></i>
            <span class="position-absolute top-0 end-0 translate-middle badge rounded-pill text-bg-danger">3</span>
          </button>
          <div
            class="dropdown-menu dropdown-menu-end p-0 shadow-sm pelapor-notification-menu"
            id="notifikasiPelapor"
            aria-labelledby="tombolNotifikasiPelapor"
            aria-label="Daftar notifikasi"
          >
            <div class="p-3 border-bottom">
              <h2 class="h6 fw-semibold mb-1">Notifikasi</h2>
              <p class="small text-body-secondary mb-0">
                Pembaruan laporan dan pesan dari petugas
              </p>
            </div>
            <div class="list-group list-group-flush">
              <?php foreach (array_slice($pelaporNotifications, 0, 3) as $notification): ?>
                <a
                  href="?page=detail-laporan"
                  class="list-group-item list-group-item-action p-3"
                >
                  <div class="d-flex gap-3">
                    <div
                      class="rounded-3 <?= htmlspecialchars($notification['icon_style'], ENT_QUOTES, 'UTF-8') ?> d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width: 40px; height: 40px"
                    >
                      <i class="<?= htmlspecialchars($notification['icon'], ENT_QUOTES, 'UTF-8') ?> fs-5" aria-hidden="true"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                      <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <span class="small fw-semibold"><?= htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8') ?></span>
                        <time class="small text-body-secondary text-nowrap" datetime="<?= htmlspecialchars($notification['datetime'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($notification['date'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                      </div>
                      <p class="small text-body-secondary mb-<?= isset($notification['action']) ? '1' : '0' ?>">
                        <?= htmlspecialchars($notification['description'], ENT_QUOTES, 'UTF-8') ?>
                      </p>
                      <?php if (isset($notification['action'])): ?>
                        <span class="small text-primary fw-medium">
                          <?= htmlspecialchars($notification['action'], ENT_QUOTES, 'UTF-8') ?>
                          <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                        </span>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($notification['unread'])): ?>
                      <span
                        class="rounded-circle bg-primary flex-shrink-0 mt-1"
                        style="width: 8px; height: 8px"
                        aria-label="Belum dibaca"
                        title="Belum dibaca"
                      ></span>
                    <?php endif; ?>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
            <div
              class="list-group list-group-flush pelapor-extra-notifications"
              id="notifikasiTambahan"
              hidden
            >
              <?php foreach (array_slice($pelaporNotifications, 3) as $notification): ?>
                <a
                  href="?page=detail-laporan"
                  class="list-group-item list-group-item-action p-3"
                >
                  <div class="d-flex gap-3">
                    <div
                      class="rounded-3 <?= htmlspecialchars($notification['icon_style'], ENT_QUOTES, 'UTF-8') ?> d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width: 40px; height: 40px"
                    >
                      <i class="<?= htmlspecialchars($notification['icon'], ENT_QUOTES, 'UTF-8') ?> fs-5" aria-hidden="true"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                      <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <span class="small fw-semibold"><?= htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8') ?></span>
                        <time class="small text-body-secondary text-nowrap" datetime="<?= htmlspecialchars($notification['datetime'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($notification['date'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                      </div>
                      <p class="small text-body-secondary mb-0">
                        <?= htmlspecialchars($notification['description'], ENT_QUOTES, 'UTF-8') ?>
                      </p>
                    </div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
            <button
              class="btn btn-light w-100 rounded-0 py-2 small fw-semibold"
              type="button"
              id="lihatSemuaNotifikasi"
              aria-expanded="false"
              aria-controls="notifikasiTambahan"
            >
              <span>Lihat Semua Notifikasi</span>
              <i class="fa-solid fa-chevron-down ms-1" aria-hidden="true"></i>
            </button>
          </div>
        </div>
        <?php endif; ?>
        <span class="pelapor-navbar-divider" aria-hidden="true"></span>
        <div class="dropdown pelapor-desktop-profile">
          <button
            class="btn btn-link link-secondary text-decoration-none d-inline-flex align-items-center gap-2 p-2"
            type="button"
            id="tombolProfilPengguna"
            data-bs-toggle="dropdown"
            aria-expanded="false"
            aria-haspopup="true"
            aria-label="Buka menu Profil <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?>"
          >
            <span class="pelapor-profile-avatar" aria-hidden="true"><?= $isPelapor ? 'PP' : ($isAdmin ? 'AD' : 'ST') ?></span>
            <span>Profil <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="pelapor-profile-chevron" aria-hidden="true"></span>
          </button>
          <ul
            class="dropdown-menu dropdown-menu-end shadow-sm"
            aria-labelledby="tombolProfilPengguna"
          >
            <li>
              <a
                class="dropdown-item"
                <?= $isPelapor ? 'data-pelapor-nav="profile"' : ($isAdmin ? 'data-admin-nav="profile"' : 'data-satgas-nav="profile"') ?>
                href="<?= htmlspecialchars($dashboardHref, ENT_QUOTES, 'UTF-8') ?><?= $isPelapor ? '' : '#profil-pengguna' ?>"
              >Profil <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?></a>
            </li>
            <li><hr class="dropdown-divider" /></li>
            <li>
              <form action="backend/processes/auth.php" method="post">
                <input type="hidden" name="action" value="logout" />
                <button class="dropdown-item text-danger" type="submit">
                  Logout
                </button>
              </form>
            </li>
          </ul>
        </div>
        <button
          class="btn btn-link link-secondary p-2 pelapor-mobile-menu-trigger"
          type="button"
          data-bs-toggle="offcanvas"
          data-bs-target="#menuPengguna"
          aria-controls="menuPengguna"
          aria-label="Buka menu navigasi"
        >
          <i class="fa-solid fa-bars fs-5" aria-hidden="true"></i>
        </button>
      </div>
    </div>
  </nav>

  <div
    class="offcanvas offcanvas-end pelapor-sidebar"
    tabindex="-1"
    id="menuPengguna"
    aria-labelledby="judulMenuPengguna"
  >
    <div class="offcanvas-header border-bottom py-3">
      <div class="d-flex align-items-center gap-2">
        <a
          class="navbar-brand d-flex align-items-center gap-2 mb-0"
          href="?page=beranda"
          aria-label="RuangAman - Beranda"
        >
          <img
            class="brand-logo"
            data-brand-logo
            alt="Logo RuangAman"
            width="40"
            height="42"
          />
          <span>
            <span class="brand-name d-block" id="judulMenuPengguna">RuangAman</span>
            <span class="brand-subtitle d-block">by Politeknik Negeri Batam</span>
          </span>
        </a>
      </div>
      <button
        type="button"
        class="btn-close"
        data-bs-dismiss="offcanvas"
        aria-label="Tutup menu"
      ></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
      <nav class="nav flex-column" aria-label="Menu <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($isAdmin): ?>
          <a class="nav-link navbar-animated-link" data-admin-nav="dashboard" href="?page=dashboard-admin">Dashboard</a>
          <a class="nav-link navbar-animated-link" data-admin-nav="users" href="?page=manajemen-pengguna">Manajemen Pengguna</a>
          <a class="nav-link navbar-animated-link" data-admin-nav="content" href="?page=manajemen-konten">Manajemen Konten</a>
        <?php elseif ($isSatgas): ?>
          <a
            class="nav-link navbar-animated-link"
            data-satgas-nav="cases"
            href="<?= htmlspecialchars($dashboardHref, ENT_QUOTES, 'UTF-8') ?>"
          >Laporan Ditugaskan</a>
        <?php endif; ?>
        <?php if (!$isAdmin): ?>
          <a class="nav-link navbar-animated-link" href="?page=edukasi">Edukasi</a>
          <a class="nav-link navbar-animated-link" href="?page=kontak-darurat">
            Kontak Darurat
          </a>
        <?php endif; ?>
        <hr class="my-3" />
        <a
          class="nav-link navbar-animated-link"
          <?= $isPelapor ? 'data-pelapor-nav="profile"' : ($isAdmin ? 'data-admin-nav="profile"' : 'data-satgas-nav="profile"') ?>
          href="<?= htmlspecialchars($dashboardHref, ENT_QUOTES, 'UTF-8') ?><?= $isPelapor ? '' : '#profil-pengguna' ?>"
        >Profil <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?></a>
        <?php if ($isPelapor): ?>
          <a
            class="nav-link navbar-animated-link"
            data-pelapor-nav="reports"
            href="<?= htmlspecialchars($dashboardHref, ENT_QUOTES, 'UTF-8') ?>"
          >Laporan Saya</a>
        <?php endif; ?>
        <form action="backend/processes/auth.php" method="post">
          <input type="hidden" name="action" value="logout" />
          <button class="nav-link text-danger w-100 text-start" type="submit">
            Logout
          </button>
        </form>
      </nav>
    </div>
  </div>
<?php else: ?>
    <!-- 1. NAVBAR -->
    <nav class="navbar navbar-expand-lg sticky-top">
      <div class="container">
        <a
          class="navbar-brand d-flex align-items-center gap-2"
          href="?page=beranda"
        >
          <img
            class="brand-logo"
            data-brand-logo
            alt="Logo RuangAman"
            width="40"
            height="42"
          >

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
          aria-label="Buka menu"
        >
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item">
              <a class="nav-link navbar-animated-link" href="?page=beranda">
                Beranda
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link navbar-animated-link" href="?page=report-form">
                Buat Laporan
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link navbar-animated-link" href="?page=edukasi">
                Edukasi
              </a>
            </li>

            <li class="nav-item">
              <a
                class="nav-link navbar-animated-link"
                href="?page=kontak-darurat"
              >
                Kontak
              </a>
            </li>

            <li class="nav-item nav-login-item">
              <a
                class="btn btn-outline-primary nav-login"
                href="?page=login">Masuk</a>
            </li>
          </ul>
        </div>
      </div>
    </nav>
<?php endif; ?>