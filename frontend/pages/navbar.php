<?php
require_once __DIR__ . '/../../backend/includes/authorization.php';
require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/notifications.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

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
$notificationFeed = ['notifications' => [], 'unread_count' => 0];
$notificationLoadError = false;
$notificationAction = tracking_project_base_path() . '/backend/processes/notifications.php';

if ($isAuthenticatedNavbar) {
    try {
        $notificationFeed = notification_fetch_for_user(
            getDBConnection(),
            (int) $authenticatedUser['id_user']
        );
    } catch (RuntimeException $exception) {
        error_log('Unable to load navbar notifications: ' . $exception->getMessage());
        $notificationLoadError = true;
    }
}

$notificationVisuals = [
    'report_received' => ['fa-regular fa-file-lines', 'bg-info-subtle text-info-emphasis'],
    'new_report' => ['fa-regular fa-file-lines', 'bg-info-subtle text-info-emphasis'],
    'report_assigned' => ['fa-solid fa-briefcase', 'bg-primary-subtle text-primary'],
    'status_updated' => ['fa-solid fa-arrows-rotate', 'bg-warning-subtle text-warning-emphasis'],
    'new_message' => ['fa-regular fa-message', 'bg-primary-subtle text-primary'],
];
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
        <div class="dropdown pelapor-notifications">
          <?php
          $notificationButtonId = 'tombolNotifikasi' . ucfirst($roleSlug);
          $notificationMenuId = 'notifikasi' . ucfirst($roleSlug);
          $unreadCount = $notificationFeed['unread_count'];
          ?>
          <button
            class="btn btn-link link-secondary position-relative p-2"
            type="button"
            id="<?= htmlspecialchars($notificationButtonId, ENT_QUOTES, 'UTF-8') ?>"
            data-bs-toggle="dropdown"
            aria-expanded="false"
            aria-controls="<?= htmlspecialchars($notificationMenuId, ENT_QUOTES, 'UTF-8') ?>"
            aria-label="<?= $unreadCount > 0 ? 'Buka ' . $unreadCount . ' notifikasi belum dibaca' : 'Buka notifikasi' ?>"
          >
            <i class="fa-regular fa-bell fs-5" aria-hidden="true"></i>
            <?php if ($unreadCount > 0): ?>
              <span class="position-absolute top-0 end-0 translate-middle badge rounded-pill text-bg-danger">
                <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
              </span>
            <?php endif; ?>
          </button>
          <div
            class="dropdown-menu dropdown-menu-end p-0 shadow-sm pelapor-notification-menu"
            id="<?= htmlspecialchars($notificationMenuId, ENT_QUOTES, 'UTF-8') ?>"
            aria-labelledby="<?= htmlspecialchars($notificationButtonId, ENT_QUOTES, 'UTF-8') ?>"
            aria-label="Daftar notifikasi"
          >
            <div class="p-3 border-bottom d-flex justify-content-between align-items-start gap-2">
              <div>
                <h2 class="h6 fw-semibold mb-1">Notifikasi</h2>
                <p class="small text-body-secondary mb-0">Pembaruan laporan dan pesan masuk</p>
              </div>
              <?php if ($unreadCount > 0): ?>
                <form action="<?= htmlspecialchars($notificationAction, ENT_QUOTES, 'UTF-8') ?>" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="mark_all_read">
                  <button class="btn btn-link btn-sm p-0 text-nowrap" type="submit">Tandai semua dibaca</button>
                </form>
              <?php endif; ?>
            </div>
            <?php if ($notificationLoadError): ?>
              <p class="p-3 small text-danger mb-0">Notifikasi gagal dimuat. Silakan muat ulang halaman.</p>
            <?php elseif (count($notificationFeed['notifications']) === 0): ?>
              <p class="p-3 small text-body-secondary mb-0">Belum ada notifikasi untuk ditampilkan.</p>
            <?php else: ?>
              <?php foreach (array_slice($notificationFeed['notifications'], 0, 3) as $notification): ?>
                <?php
                  $visual = $notificationVisuals[$notification['type']]
                      ?? ['fa-regular fa-bell', 'bg-secondary-subtle text-secondary'];
                  $createdAt = strtotime((string) $notification['created_at']);
                ?>
                <form action="<?= htmlspecialchars($notificationAction, ENT_QUOTES, 'UTF-8') ?>" method="post" class="list-group list-group-flush">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="mark_read">
                  <input type="hidden" name="id_notification" value="<?= (int) $notification['id_notification'] ?>">
                  <button
                    class="list-group-item list-group-item-action p-3 w-100 text-start border-0<?= $notification['is_read'] ? '' : ' bg-body-tertiary' ?>"
                    type="submit"
                  >
                    <div class="d-flex gap-3">
                      <div class="rounded-3 <?= htmlspecialchars($visual[1], ENT_QUOTES, 'UTF-8') ?> d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px">
                        <i class="<?= htmlspecialchars($visual[0], ENT_QUOTES, 'UTF-8') ?> fs-5" aria-hidden="true"></i>
                      </div>
                      <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                          <span class="small fw-semibold"><?= htmlspecialchars((string) $notification['title'], ENT_QUOTES, 'UTF-8') ?></span>
                          <?php if ($createdAt !== false): ?>
                            <time class="small text-body-secondary text-nowrap" datetime="<?= htmlspecialchars((string) $notification['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= date('d/m H:i', $createdAt) ?></time>
                          <?php endif; ?>
                        </div>
                        <p class="small text-body-secondary mb-0"><?= htmlspecialchars((string) $notification['message'], ENT_QUOTES, 'UTF-8') ?></p>
                      </div>
                      <?php if (!$notification['is_read']): ?>
                        <span class="rounded-circle bg-primary flex-shrink-0 mt-1" style="width: 8px; height: 8px" aria-label="Belum dibaca" title="Belum dibaca"></span>
                      <?php endif; ?>
                    </div>
                  </button>
                </form>
              <?php endforeach; ?>
              <div class="list-group list-group-flush pelapor-extra-notifications" id="notifikasiTambahan" hidden>
                <?php foreach (array_slice($notificationFeed['notifications'], 3) as $notification): ?>
                  <?php
                    $visual = $notificationVisuals[$notification['type']]
                        ?? ['fa-regular fa-bell', 'bg-secondary-subtle text-secondary'];
                    $createdAt = strtotime((string) $notification['created_at']);
                  ?>
                  <form action="<?= htmlspecialchars($notificationAction, ENT_QUOTES, 'UTF-8') ?>" method="post" class="list-group list-group-flush">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_read">
                    <input type="hidden" name="id_notification" value="<?= (int) $notification['id_notification'] ?>">
                    <button
                      class="list-group-item list-group-item-action p-3 w-100 text-start border-0<?= $notification['is_read'] ? '' : ' bg-body-tertiary' ?>"
                      type="submit"
                    >
                      <div class="d-flex gap-3">
                        <div class="rounded-3 <?= htmlspecialchars($visual[1], ENT_QUOTES, 'UTF-8') ?> d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px">
                          <i class="<?= htmlspecialchars($visual[0], ENT_QUOTES, 'UTF-8') ?> fs-5" aria-hidden="true"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                          <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <span class="small fw-semibold"><?= htmlspecialchars((string) $notification['title'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($createdAt !== false): ?>
                              <time class="small text-body-secondary text-nowrap" datetime="<?= htmlspecialchars((string) $notification['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= date('d/m H:i', $createdAt) ?></time>
                            <?php endif; ?>
                          </div>
                          <p class="small text-body-secondary mb-0"><?= htmlspecialchars((string) $notification['message'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <?php if (!$notification['is_read']): ?>
                          <span class="rounded-circle bg-primary flex-shrink-0 mt-1" style="width: 8px; height: 8px" aria-label="Belum dibaca" title="Belum dibaca"></span>
                        <?php endif; ?>
                      </div>
                    </button>
                  </form>
                <?php endforeach; ?>
              </div>
              <?php if (count($notificationFeed['notifications']) > 3): ?>
                <button class="btn btn-light w-100 rounded-0 py-2 small fw-semibold" type="button" id="lihatSemuaNotifikasi" aria-expanded="false" aria-controls="notifikasiTambahan">
                  <span>Lihat Semua Notifikasi</span>
                  <i class="fa-solid fa-chevron-down ms-1" aria-hidden="true"></i>
                </button>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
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