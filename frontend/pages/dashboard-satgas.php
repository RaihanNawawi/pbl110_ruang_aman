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
$loginUrl = ($projectBase ?: '') . '/index.php?page=login-satgas';
$auth = $_SESSION['auth'] ?? [];

if (($auth['role'] ?? '') !== 'Satgas' || empty($auth['id_user'])) {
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
    error_log('Unable to load Satgas profile: ' . $exception->getMessage());
    http_response_code(503);
    exit('Profil akun tidak dapat dimuat saat ini.');
}

if (!$profile || strcasecmp((string) $profile['role_name'], 'Satgas') !== 0) {
    unset($_SESSION['auth']);
    header('Location: ' . $loginUrl);
    exit;
}

$registeredAt = date('d M Y', strtotime((string) $profile['created_at']));
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Satgas', '../../?page=login-satgas');
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Satgas | RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>

<body class="bg-light">
  <div id="app-navbar"></div>

  <main class="container py-4">
    <header class="mb-4 d-flex flex-column flex-md-row justify-content-md-between gap-3">
      <div>
        <h1 class="h3 fw-bold mb-1">Dashboard Satgas</h1>
        <p class="text-body-secondary mb-0">Pantau kasus yang ditugaskan dan tindak lanjuti pesan pelapor dari satu halaman.</p>
      </div>
      <form action="<?= htmlspecialchars($authUrl, ENT_QUOTES, 'UTF-8') ?>" method="post">
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="btn btn-outline-secondary">
          <i class="fa-solid fa-right-from-bracket me-1" aria-hidden="true"></i>
          Logout
        </button>
      </form>
    </header>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="profil-satgas">
      <div class="card-body p-3 p-md-4">
        <h2 class="h5 fw-bold mb-3" id="profil-satgas">Profil Satgas</h2>
        <dl class="row g-3 mb-0 small">
          <div class="col-12 col-md-6">
            <dt class="text-body-secondary fw-normal mb-1">Nama</dt>
            <dd class="mb-0 fw-semibold"><?= htmlspecialchars((string) $profile['name'], ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
          <div class="col-12 col-md-6">
            <dt class="text-body-secondary fw-normal mb-1">Email</dt>
            <dd class="mb-0 fw-semibold text-break"><?= htmlspecialchars((string) $profile['email'], ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
          <div class="col-12 col-md-6">
            <dt class="text-body-secondary fw-normal mb-1">Terdaftar sejak</dt>
            <dd class="mb-0 fw-semibold"><?= htmlspecialchars($registeredAt, ENT_QUOTES, 'UTF-8') ?></dd>
          </div>
          <div class="col-12 col-md-3">
            <dt class="text-body-secondary fw-normal mb-1">IP</dt>
            <dd class="mb-0 fw-semibold" aria-label="IP belum tersedia">—</dd>
          </div>
        </dl>
      </div>
    </section>

    <section class="row g-3 mb-4" aria-label="Ringkasan penugasan">
      <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body p-3">
            <div class="small text-body-secondary">Kasus Ditugaskan</div>
            <div class="fs-3 fw-bold">4</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body p-3">
            <div class="small text-body-secondary">Dalam Proses</div>
            <div class="fs-3 fw-bold text-primary">2</div>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body p-3">
            <div class="small text-body-secondary">Pesan Belum Dibaca</div>
            <div class="fs-3 fw-bold text-danger">3</div>
          </div>
        </div>
      </div>
    </section>

    <section class="card border-0 shadow-sm rounded-4 overflow-hidden" id="daftar-kasus" aria-labelledby="judul-kasus">
      <div class="card-body p-3 p-md-4 border-bottom">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
          <div>
            <h2 class="h5 fw-bold mb-1" id="judul-kasus">Kasus dan Pesan Pelapor</h2>
            <p class="small text-body-secondary mb-0">Cari tiket atau isi pesan, lalu buka kasus atau percakapan untuk menindaklanjuti.</p>
          </div>
          <div class="row g-2">
            <div class="col-12 col-sm">
              <label for="cari-kasus" class="visually-hidden">Cari tiket atau pesan</label>
              <input type="search" class="form-control" id="cari-kasus" placeholder="Cari nomor tiket atau pesan...">
            </div>
            <div class="col-12 col-sm-auto">
              <label for="filter-status" class="visually-hidden">Filter status</label>
              <select class="form-select" id="filter-status">
                <option value="">Semua Status</option>
                <option value="progress">Dalam Penanganan</option>
                <option value="waiting">Menunggu Informasi</option>
                <option value="completed">Selesai</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <div class="list-group list-group-flush" id="daftar-kasus-items">
        <article class="list-group-item p-3 p-md-4" data-case data-ticket="RA-20260928-7F3K9" data-status="progress" data-search="verbal ruang kelas baik saya akan mengirimkan informasi tambahan yang diperlukan">
          <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-5">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h3 class="h6 font-monospace fw-bold text-primary mb-0">RA-20260928-7F3K9</h3>
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Dalam Penanganan</span>
              </div>
              <p class="small text-body-secondary mb-2">Verbal <span aria-hidden="true">·</span> 28 September 2026 <span aria-hidden="true">·</span> Ruang Kelas</p>
              <span class="small text-body-secondary">Urgensi <strong class="text-body">4 / 5</strong></span>
            </div>
            <div class="col-12 col-lg-7">
              <div class="rounded-3 bg-body-tertiary p-3">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                  <span class="small fw-semibold"><i class="fa-regular fa-message text-primary me-1" aria-hidden="true"></i>Pesan terbaru dari pelapor</span>
                  <span class="d-flex align-items-center gap-2"><time class="small text-body-secondary text-nowrap" datetime="2026-10-24T14:30">14.30</time><span class="badge rounded-pill text-bg-primary">2 baru</span></span>
                </div>
                <p class="small text-body-secondary mb-3">Baik, saya akan mengirimkan informasi tambahan yang diperlukan.</p>
                <div class="d-flex flex-wrap gap-2">
                  <a href="?page=detail-laporan-satgas" class="btn btn-sm btn-outline-primary">Lihat Kasus</a>
                  <a href="?page=chat-detail&ticket=RA-20260928-7F3K9" class="btn btn-sm btn-primary">Buka Percakapan</a>
                </div>
              </div>
            </div>
          </div>
        </article>

        <article class="list-group-item p-3 p-md-4" data-case data-ticket="RA-20260927-9Q2M4" data-status="waiting" data-search="nonverbal kantin mohon bantuannya untuk melengkapi informasi terkait waktu kejadian">
          <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-5">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h3 class="h6 font-monospace fw-bold text-primary mb-0">RA-20260927-9Q2M4</h3>
                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Menunggu Informasi</span>
              </div>
              <p class="small text-body-secondary mb-2">Nonverbal <span aria-hidden="true">·</span> 27 September 2026 <span aria-hidden="true">·</span> Kantin</p>
              <span class="small text-body-secondary">Urgensi <strong class="text-body">3 / 5</strong></span>
            </div>
            <div class="col-12 col-lg-7">
              <div class="rounded-3 bg-body-tertiary p-3">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                  <span class="small fw-semibold"><i class="fa-regular fa-message text-primary me-1" aria-hidden="true"></i>Pesan terbaru dari pelapor</span>
                  <span class="d-flex align-items-center gap-2"><time class="small text-body-secondary text-nowrap" datetime="2026-10-24T11:15">11.15</time><span class="badge rounded-pill text-bg-primary">1 baru</span></span>
                </div>
                <p class="small text-body-secondary mb-3">Kejadian berlangsung sekitar waktu istirahat siang.</p>
                <div class="d-flex flex-wrap gap-2">
                  <a href="?page=detail-laporan-satgas" class="btn btn-sm btn-outline-primary">Lihat Kasus</a>
                  <a href="?page=chat-detail&ticket=RA-20260927-9Q2M4" class="btn btn-sm btn-primary">Buka Percakapan</a>
                </div>
              </div>
            </div>
          </div>
        </article>

        <article class="list-group-item p-3 p-md-4" data-case data-ticket="RA-20260926-1A8Q7" data-status="progress" data-search="cyberbullying online terima kasih atas pembaruan informasi yang telah diberikan">
          <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-5">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h3 class="h6 font-monospace fw-bold text-primary mb-0">RA-20260926-1A8Q7</h3>
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Dalam Penanganan</span>
              </div>
              <p class="small text-body-secondary mb-2">Cyberbullying <span aria-hidden="true">·</span> 26 September 2026 <span aria-hidden="true">·</span> Online</p>
              <span class="small text-body-secondary">Urgensi <strong class="text-body">5 / 5</strong></span>
            </div>
            <div class="col-12 col-lg-7">
              <div class="rounded-3 bg-body-tertiary p-3">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                  <span class="small fw-semibold"><i class="fa-regular fa-message text-primary me-1" aria-hidden="true"></i>Pesan terbaru dari pelapor</span>
                  <time class="small text-body-secondary text-nowrap" datetime="2026-10-23">Kemarin</time>
                </div>
                <p class="small text-body-secondary mb-3">Terima kasih atas pembaruan informasi yang telah diberikan.</p>
                <div class="d-flex flex-wrap gap-2">
                  <a href="?page=detail-laporan-satgas" class="btn btn-sm btn-outline-primary">Lihat Kasus</a>
                  <a href="?page=chat-detail&ticket=RA-20260926-1A8Q7" class="btn btn-sm btn-primary">Buka Percakapan</a>
                </div>
              </div>
            </div>
          </div>
        </article>

        <article class="list-group-item p-3 p-md-4" data-case data-ticket="RA-20260925-5BC21" data-status="completed" data-search="verbal ruang kelas baik terima kasih atas informasi yang diberikan">
          <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-5">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h3 class="h6 font-monospace fw-bold text-primary mb-0">RA-20260925-5BC21</h3>
                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">Selesai</span>
              </div>
              <p class="small text-body-secondary mb-2">Verbal <span aria-hidden="true">·</span> 25 September 2026 <span aria-hidden="true">·</span> Ruang Kelas</p>
              <span class="small text-body-secondary">Urgensi <strong class="text-body">2 / 5</strong></span>
            </div>
            <div class="col-12 col-lg-7">
              <div class="rounded-3 bg-body-tertiary p-3">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                  <span class="small fw-semibold"><i class="fa-regular fa-message text-primary me-1" aria-hidden="true"></i>Pesan terbaru dari pelapor</span>
                  <time class="small text-body-secondary text-nowrap" datetime="2026-09-25">25 Sep</time>
                </div>
                <p class="small text-body-secondary mb-3">Baik, terima kasih atas informasi yang diberikan.</p>
                <div class="d-flex flex-wrap gap-2">
                  <a href="?page=detail-laporan-satgas" class="btn btn-sm btn-outline-primary">Lihat Kasus</a>
                  <a href="?page=chat-detail&ticket=RA-20260925-5BC21" class="btn btn-sm btn-primary">Buka Percakapan</a>
                </div>
              </div>
            </div>
          </div>
        </article>
      </div>

      <div class="d-none p-4 text-center text-body-secondary" id="kasus-kosong">
        Tidak ada kasus yang cocok dengan pencarian atau filter.
      </div>
    </section>
  </main>

  <div id="app-footer"></div>
  <script>
    const searchInput = document.getElementById("cari-kasus");
    const statusFilter = document.getElementById("filter-status");
    const cases = [...document.querySelectorAll("[data-case]")];
    const emptyMessage = document.getElementById("kasus-kosong");

    function filterCases() {
      const query = searchInput.value.trim().toLowerCase();
      const status = statusFilter.value;
      let visible = 0;

      cases.forEach((item) => {
        const matches = (!query || `${item.dataset.ticket} ${item.dataset.search}`.toLowerCase().includes(query))
          && (!status || item.dataset.status === status);
        item.classList.toggle("d-none", !matches);
        visible += Number(matches);
      });

      emptyMessage.classList.toggle("d-none", visible > 0);
    }

    searchInput.addEventListener("input", filterCases);
    statusFilter.addEventListener("change", filterCases);
  </script>
</body>
</html>
