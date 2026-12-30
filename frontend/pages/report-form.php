<?php

require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/database.php';

start_session();

$loginUser = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : [];
$isAuthenticatedReporter = strcasecmp((string) ($loginUser['role'] ?? ''), 'Pelapor') === 0;
$sessionIdentityNumber = (string) ($loginUser['identity_number'] ?? '');

$formErrors = is_array($_SESSION['report_form_errors'] ?? null)
    ? $_SESSION['report_form_errors']
    : [];
$oldInput = is_array($_SESSION['report_form_old'] ?? null)
    ? $_SESSION['report_form_old']
    : [];
unset($_SESSION['report_form_errors'], $_SESSION['report_form_old']);

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$projectBase = str_contains($scriptName, '/frontend/pages/')
    ? substr($scriptName, 0, strpos($scriptName, '/frontend/pages/'))
    : rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($projectBase === '/') {
    $projectBase = '';
}
$reportActionUrl = $projectBase . '/backend/processes/report.php';

$categoryMeta = [
    'Verbal' => [
        'icon' => 'fa-comment',
        'description' => 'Cacian, hinaan, ancaman, dan sejenisnya.',
    ],
    'Nonverbal' => [
        'icon' => 'fa-hand',
        'description' => 'Tindakan fisik atau gestur yang tidak pantas.',
    ],
    'Cyberbullying' => [
        'icon' => 'fa-laptop',
        'description' => 'Pelecehan melalui media digital.',
    ],
];

$categories = array_keys($categoryMeta);
$locations = [
    'Ruang Kelas',
    'Laboratorium',
    'Perpustakaan',
    'Kantin',
    'Toilet',
    'Area Kampus Lainnya',
    'Media Digital / Online',
    'Lokasi Lainnya',
];
$concernLevels = [
    [
        'level_value' => 1,
        'level_name' => 'Rendah',
        'description' => 'Tidak ada bahaya langsung; kebutuhan informasi atau dukungan awal.',
    ],
    [
        'level_value' => 2,
        'level_name' => 'Sedang',
        'description' => 'Situasi mengganggu kenyamanan atau keamanan dan perlu ditindaklanjuti.',
    ],
    [
        'level_value' => 3,
        'level_name' => 'Tinggi',
        'description' => 'Dampak serius atau berulang yang perlu mendapat penanganan segera.',
    ],
    [
        'level_value' => 4,
        'level_name' => 'Sangat tinggi',
        'description' => 'Risiko tinggi terhadap keamanan yang membutuhkan respons cepat.',
    ],
    [
        'level_value' => 5,
        'level_name' => 'Darurat',
        'description' => 'Ada bahaya langsung atau kebutuhan pertolongan segera.',
    ],
];

try {
    $pdo = getDBConnection();

    if ($isAuthenticatedReporter && $sessionIdentityNumber === '' && isset($loginUser['id_user'])) {
        $identityStmt = $pdo->prepare(
            'SELECT identity_number FROM users WHERE id_user = :id_user LIMIT 1'
        );
        $identityStmt->execute(['id_user' => (int) $loginUser['id_user']]);
        $sessionIdentityNumber = (string) ($identityStmt->fetchColumn() ?: '');
        $_SESSION['user']['identity_number'] = $sessionIdentityNumber;
    }

    $dbCategories = $pdo->query('SELECT category_name FROM categories ORDER BY id_category ASC')->fetchAll(PDO::FETCH_COLUMN);
    if (is_array($dbCategories) && count($dbCategories) > 0) {
        $categories = array_map('strval', $dbCategories);
    }

    $dbLocations = $pdo->query('SELECT location_name FROM locations ORDER BY id_location ASC')->fetchAll(PDO::FETCH_COLUMN);
    if (is_array($dbLocations) && count($dbLocations) > 0) {
        $locations = array_map('strval', $dbLocations);
    }

    $dbConcernLevels = $pdo->query(
        'SELECT level_value, level_name, description
         FROM concern_level
         ORDER BY level_value ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    if (count($dbConcernLevels) > 0) {
        $concernLevels = $dbConcernLevels;
    }
} catch (Throwable $exception) {
    error_log('Gagal memuat data master form laporan: ' . $exception->getMessage());
}

$oldReportMode = (string) ($oldInput['report_mode'] ?? ($isAuthenticatedReporter ? 'identified' : ''));
$oldIdentityNumber = $isAuthenticatedReporter
    ? $sessionIdentityNumber
    : (string) ($oldInput['identity_number'] ?? '');
$oldReporterName = (string) ($oldInput['reporter_name'] ?? ($loginUser['name'] ?? ''));
$oldEmail = $isAuthenticatedReporter
    ? (string) ($loginUser['email'] ?? '')
    : (string) ($oldInput['email'] ?? '');
$oldCategory = (string) ($oldInput['category'] ?? '');
$oldIncidentDate = (string) ($oldInput['incident_date'] ?? '');
$oldLocation = (string) ($oldInput['location'] ?? '');
$oldChronology = (string) ($oldInput['chronology'] ?? '');
$oldPerpetratorCategory = (string) ($oldInput['perpetrator_category'] ?? '');
$oldPerpetratorOther = (string) ($oldInput['perpetrator_category_other'] ?? '');
$oldPerpetratorDesc = (string) ($oldInput['perpetrator_description'] ?? '');
$oldConcernLevel = (string) ($oldInput['concern_level'] ?? '');
$todayDate = date('Y-m-d');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Formulir Pelaporan - RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
  <script src="frontend/js/report-form.js" defer></script>
</head>

<body>
  <div id="app-navbar"></div>

  <main class="container py-4">
        <h1 class="h3 fw-bold mb-1">Buat Laporan Kekerasan</h1>
        <p class="text-body-secondary mb-4">
          Lengkapi formulir berikut secara bertahap. Laporan Anda akan divalidasi dan disimpan secara aman ke sistem.
        </p>

        <?php if (count($formErrors) > 0): ?>
          <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">Laporan belum dapat disimpan. Periksa kembali data berikut:</div>
            <ul class="mb-0 ps-3 small">
              <?php foreach ($formErrors as $errorMessage): ?>
                <li><?= escape_html((string) $errorMessage) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <ol class="nav nav-pills nav-fill gap-2 mb-4 small text-center" aria-label="Tahapan pelaporan">
          <li class="nav-item">
            <span class="nav-link active d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" data-step-indicator="0" aria-current="step">
              <span class="badge rounded-pill bg-white text-primary" data-step-number>1</span><span>Data Diri</span>
            </span>
          </li>
          <li class="nav-item">
            <span class="nav-link bg-body-tertiary text-body d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" data-step-indicator="1">
              <span class="badge rounded-pill text-bg-light" data-step-number>2</span><span>Detail Kejadian</span>
            </span>
          </li>
          <li class="nav-item">
            <span class="nav-link bg-body-tertiary text-body d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" data-step-indicator="2">
              <span class="badge rounded-pill text-bg-light" data-step-number>3</span><span>Pelaku &amp; Bukti</span>
            </span>
          </li>
          <li class="nav-item">
            <span class="nav-link bg-body-tertiary text-body d-flex flex-column flex-sm-row align-items-center justify-content-center gap-1 gap-sm-2 px-1 px-sm-2" data-step-indicator="3">
              <span class="badge rounded-pill text-bg-light" data-step-number>4</span><span>Konfirmasi</span>
            </span>
          </li>
        </ol>
        <p class="visually-hidden" id="current-step-status" aria-live="polite">Tahap 1 dari 4: Data Diri</p>

        <form id="report-form" action="<?= escape_html($reportActionUrl) ?>" method="POST" enctype="multipart/form-data" novalidate>
          <?= csrf_field() ?>

          <section class="card border-0 shadow-sm" data-form-step aria-labelledby="identity-heading">
            <div class="card-body p-4">
              <h2 class="h5 fw-bold mb-1" id="identity-heading">Data Diri Pelapor</h2>
              <p class="form-text mb-4">
                Pilih apakah Anda ingin mencantumkan identitas. Data diri hanya diminta untuk laporan teridentifikasi.
              </p>

              <fieldset class="mb-4 border-0 p-0">
                <legend class="form-label">Jenis Pelaporan <span class="text-danger">*</span></legend>
                <div class="row g-2">
                  <div class="col-12 col-sm-6">
                    <input type="radio" class="btn-check" name="report_mode" id="report-mode-anonymous" value="anonymous" <?= $oldReportMode === 'anonymous' ? 'checked' : '' ?> required>
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="report-mode-anonymous">
                      <i class="fa-solid fa-user-secret fa-fw fs-4" aria-hidden="true"></i>
                      <span><span class="fw-semibold d-block">Anonim</span><span class="small d-block">Identitas tidak dicantumkan.</span></span>
                    </label>
                  </div>
                  <div class="col-12 col-sm-6">
                    <input type="radio" class="btn-check" name="report_mode" id="report-mode-identified" value="identified" <?= $oldReportMode === 'identified' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="report-mode-identified">
                      <i class="fa-solid fa-user fa-fw fs-4" aria-hidden="true"></i>
                      <span><span class="fw-semibold d-block">Teridentifikasi</span><span class="small d-block">Isi data diri agar dapat dihubungi.</span></span>
                    </label>
                  </div>
                </div>
              </fieldset>

              <div id="anonymous-message" class="alert alert-info" role="status" hidden>
                Anda memilih melapor secara anonim. Nama, NIM/NIP, dan email tidak perlu diisi.
              </div>

              <div id="identity-fields" hidden>
                <div class="mb-3">
                  <label for="reporter-name" class="form-label">Nama Pelapor <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="reporter-name" name="reporter_name" maxlength="100" value="<?= escape_html($oldReporterName) ?>" autocomplete="name" required disabled>
                </div>
                <div class="mb-3">
                  <label for="identity-number" class="form-label">NIM / NIP <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="identity-number" name="identity_number" maxlength="50" value="<?= escape_html($oldIdentityNumber) ?>" autocomplete="off" required disabled>
                </div>
                <div class="mb-3">
                  <label for="reporter-email" class="form-label">Email Aktif <span class="text-danger">*</span></label>
                  <input type="email" class="form-control" id="reporter-email" name="email" maxlength="100" value="<?= escape_html($oldEmail) ?>" autocomplete="email" required disabled>
                  <div class="form-text">Email digunakan untuk komunikasi terkait laporan.</div>
                </div>
              </div>

              <div class="d-flex justify-content-end mt-4">
                <button type="button" class="btn btn-primary" data-next-step>
                  Lanjut ke Detail Kejadian <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i>
                </button>
              </div>
            </div>
          </section>

          <section class="card border-0 shadow-sm" data-form-step aria-labelledby="incident-heading" hidden>
            <div class="card-body p-4">
              <h2 class="h5 fw-bold mb-1" id="incident-heading">Detail Kejadian</h2>
              <p class="form-text mb-4">Jelaskan informasi mengenai kejadian yang Anda laporkan.</p>

              <fieldset class="mb-4 border-0 p-0">
                <legend class="form-label">Kategori Kasus <span class="text-danger">*</span></legend>
                <div class="row g-2">
                  <?php foreach ($categories as $index => $categoryName): ?>
                    <?php
                      $catId = 'category-' . preg_replace('/[^a-z0-9]+/', '-', strtolower($categoryName));
                      $meta = $categoryMeta[$categoryName] ?? [
                          'icon' => 'fa-tag',
                          'description' => 'Kategori pelaporan kasus.',
                      ];
                    ?>
                    <div class="col-12 col-md-4">
                      <input type="radio" class="btn-check" name="category" id="<?= escape_html($catId) ?>" value="<?= escape_html($categoryName) ?>" <?= $oldCategory === $categoryName ? 'checked' : '' ?> <?= $index === 0 ? 'required' : '' ?>>
                      <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-2 text-start p-3" for="<?= escape_html($catId) ?>">
                        <i class="fa-solid <?= escape_html($meta['icon']) ?> fa-fw fs-4" aria-hidden="true"></i>
                        <span>
                          <span class="fw-semibold d-block"><?= escape_html($categoryName) ?></span>
                          <span class="small d-block"><?= escape_html($meta['description']) ?></span>
                        </span>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </fieldset>

              <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                  <label for="incident-date" class="form-label">Tanggal Kejadian <span class="text-danger">*</span></label>
                  <input type="date" class="form-control" id="incident-date" name="incident_date" max="<?= escape_html($todayDate) ?>" value="<?= escape_html($oldIncidentDate) ?>" required>
                </div>
                <div class="col-12 col-md-6">
                  <label for="incident-location" class="form-label">Lokasi Kejadian <span class="text-danger">*</span></label>
                  <select class="form-select" id="incident-location" name="location" required>
                    <option value="">Pilih lokasi</option>
                    <?php foreach ($locations as $locationName): ?>
                      <option value="<?= escape_html($locationName) ?>" <?= $oldLocation === $locationName ? 'selected' : '' ?>>
                        <?= escape_html($locationName) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="mb-3">
                <label for="chronology" class="form-label">Kronologi Kejadian <span class="text-danger">*</span></label>
                <textarea class="form-control" id="chronology" name="chronology" rows="6" maxlength="1000" required><?= escape_html($oldChronology) ?></textarea>
                <div class="form-text">Ceritakan kejadian dengan jelas, maksimal 1.000 karakter.</div>
              </div>

              <div class="d-flex justify-content-between gap-2 mt-4">
                <button type="button" class="btn btn-outline-secondary" data-previous-step><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali</button>
                <button type="button" class="btn btn-primary" data-next-step>Lanjut ke Pelaku &amp; Bukti <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i></button>
              </div>
            </div>
          </section>

          <section class="card border-0 shadow-sm" data-form-step aria-labelledby="perpetrator-heading" hidden>
            <div class="card-body p-4">
              <h2 class="h5 fw-bold mb-1" id="perpetrator-heading">Pelaku dan Bukti Pendukung</h2>
              <p class="form-text mb-4">Sampaikan sebatas yang Anda ketahui; Anda tidak perlu menebak informasi yang belum diketahui.</p>

              <fieldset class="mb-4 border-0 p-0">
                <legend class="form-label">Kategori Pelaku <span class="text-danger">*</span></legend>
                <div class="row g-2">
                  <div class="col-12 col-md-6">
                    <input type="radio" class="btn-check" name="perpetrator_category" id="perpetrator-student" value="Mahasiswa" <?= $oldPerpetratorCategory === 'Mahasiswa' ? 'checked' : '' ?> required>
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="perpetrator-student"><i class="fa-solid fa-user-graduate fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Mahasiswa</span><span class="small d-block">Mahasiswa di lingkungan kampus.</span></span></label>
                  </div>
                  <div class="col-12 col-md-6">
                    <input type="radio" class="btn-check" name="perpetrator_category" id="perpetrator-lecturer" value="Dosen" <?= $oldPerpetratorCategory === 'Dosen' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="perpetrator-lecturer"><i class="fa-solid fa-chalkboard-user fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Dosen</span><span class="small d-block">Pengajar atau dosen kampus.</span></span></label>
                  </div>
                  <div class="col-12 col-md-6">
                    <input type="radio" class="btn-check" name="perpetrator_category" id="perpetrator-staff" value="Tenaga kependidikan" <?= $oldPerpetratorCategory === 'Tenaga kependidikan' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="perpetrator-staff"><i class="fa-solid fa-briefcase fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Tenaga kependidikan</span><span class="small d-block">Staf atau pegawai kampus.</span></span></label>
                  </div>
                  <div class="col-12 col-md-6">
                    <input type="radio" class="btn-check" name="perpetrator_category" id="perpetrator-other" value="Lainnya" <?= $oldPerpetratorCategory === 'Lainnya' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary w-100 h-100 d-flex align-items-start gap-3 text-start p-3" for="perpetrator-other"><i class="fa-solid fa-ellipsis fa-fw fs-4" aria-hidden="true"></i><span><span class="fw-semibold d-block">Lainnya</span><span class="small d-block">Kategori selain pilihan di atas.</span></span></label>
                  </div>
                </div>
                <div class="mt-3" id="other-category-wrapper" hidden>
                  <label for="other-category" class="form-label">Sebutkan kategori pelaku <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="other-category" name="perpetrator_category_other" maxlength="50" value="<?= escape_html($oldPerpetratorOther) ?>" disabled>
                </div>
              </fieldset>

              <div class="mb-3">
                <label for="perpetrator-description" class="form-label">Informasi tentang Pelaku <span class="text-danger">*</span></label>
                <textarea class="form-control" id="perpetrator-description" name="perpetrator_description" rows="4" maxlength="500" required><?= escape_html($oldPerpetratorDesc) ?></textarea>
                <div class="form-text">Maksimal 500 karakter.</div>
              </div>

              <div class="mb-3">
                <label for="concern-level" class="form-label">Tingkat urgensi / keparahan <span class="text-danger">*</span></label>
                <select class="form-select" id="concern-level" name="concern_level" required>
                  <option value="">Pilih tingkat urgensi</option>
                  <?php foreach ($concernLevels as $level): ?>
                    <option
                      value="<?= (int) $level['level_value'] ?>"
                      data-description="<?= escape_html((string) $level['description']) ?>"
                      <?= $oldConcernLevel === (string) $level['level_value'] ? 'selected' : '' ?>>
                      <?= (int) $level['level_value'] ?> - <?= escape_html((string) $level['level_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <div class="form-text" id="concern-level-description" aria-live="polite">Pilih tingkat yang menggambarkan urgensi dan kebutuhan pertolongan Anda.</div>
              </div>

              <div class="mb-3">
                <label for="evidence-files" class="form-label">Unggah Bukti Pendukung <span class="text-body-secondary">(Opsional)</span></label>
                <input type="file" class="form-control" id="evidence-files" name="evidences[]" accept=".jpg,.jpeg,.png,.pdf" multiple>
                <div class="form-text">Format JPG, PNG, atau PDF; maksimal 5 file dengan ukuran maksimal 10 MB per file.</div>
                <div class="small mt-2" id="evidence-file-list" aria-live="polite">Belum ada file dipilih.</div>
              </div>

              <div class="d-flex justify-content-between gap-2 mt-4">
                <button type="button" class="btn btn-outline-secondary" data-previous-step><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali</button>
                <button type="button" class="btn btn-primary" data-next-step>Lanjut ke Konfirmasi <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i></button>
              </div>
            </div>
          </section>

          <section class="card border-0 shadow-sm" data-form-step aria-labelledby="confirmation-heading" hidden>
            <div class="card-body p-4">
              <h2 class="h5 fw-bold mb-1" id="confirmation-heading">Konfirmasi Laporan</h2>
              <p class="form-text mb-4">Periksa kembali informasi yang Anda isi sebelum dikirim.</p>

              <section class="border-bottom pb-3 mb-3" aria-labelledby="confirmation-identity-heading">
                <h3 class="h6 fw-bold mb-3" id="confirmation-identity-heading">Data Diri</h3>
                <dl class="row small mb-0">
                  <dt class="col-sm-4 text-body-secondary fw-normal">Jenis Pelaporan</dt><dd class="col-sm-8 fw-semibold" data-summary="report_mode">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal" data-identity-summary-label>Nama Pelapor</dt><dd class="col-sm-8 fw-semibold" data-summary="reporter_name" data-identity-summary-value>-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal" data-identity-summary-label>NIM / NIP</dt><dd class="col-sm-8 fw-semibold" data-summary="identity_number" data-identity-summary-value>-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal" data-identity-summary-label>Email</dt><dd class="col-sm-8 fw-semibold" data-summary="email" data-identity-summary-value>-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal" data-anonymous-summary-label hidden>Informasi anonim</dt><dd class="col-sm-8 fw-semibold" data-anonymous-summary-value hidden>Identitas tidak dicantumkan.</dd>
                </dl>
              </section>

              <section class="border-bottom pb-3 mb-3" aria-labelledby="confirmation-incident-heading">
                <h3 class="h6 fw-bold mb-3" id="confirmation-incident-heading">Detail Kejadian</h3>
                <dl class="row small mb-0">
                  <dt class="col-sm-4 text-body-secondary fw-normal">Kategori Kasus</dt><dd class="col-sm-8 fw-semibold" data-summary="category">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Tanggal Kejadian</dt><dd class="col-sm-8 fw-semibold" data-summary="incident_date">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Lokasi</dt><dd class="col-sm-8 fw-semibold" data-summary="location">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Kronologi</dt><dd class="col-sm-8 fw-semibold text-break" data-summary="chronology">-</dd>
                </dl>
              </section>

              <section aria-labelledby="confirmation-perpetrator-heading">
                <h3 class="h6 fw-bold mb-3" id="confirmation-perpetrator-heading">Pelaku dan Bukti</h3>
                <dl class="row small mb-0">
                  <dt class="col-sm-4 text-body-secondary fw-normal">Kategori Pelaku</dt><dd class="col-sm-8 fw-semibold" data-summary="perpetrator_category">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Deskripsi Pelaku</dt><dd class="col-sm-8 fw-semibold text-break" data-summary="perpetrator_description">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Tingkat Urgensi</dt><dd class="col-sm-8 fw-semibold" data-summary="concern_level">-</dd>
                  <dt class="col-sm-4 text-body-secondary fw-normal">Bukti Pendukung</dt><dd class="col-sm-8 fw-semibold text-break" data-summary="evidences">Belum ada bukti pendukung.</dd>
                </dl>
              </section>

              <div class="alert alert-info mt-4 mb-0 small" role="note">
                Pastikan seluruh informasi sudah benar. Setelah dikirim, laporan akan dicatat dan Anda akan menerima kode tiket pelaporan.
                <p class="mt-2 mb-0" data-identified-pdf-notice hidden>NIM tercetak di PDF sebagai password awal akun baru. Jaga kerahasiaannya.</p>
              </div>

              <div class="d-flex justify-content-between gap-2 mt-4">
                <button type="button" class="btn btn-outline-secondary" data-previous-step><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali</button>
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-paper-plane me-2" aria-hidden="true"></i>Kirim Laporan</button>
              </div>
            </div>
          </section>
        </form>
      </div>
    </div>
  </main>

  <div id="app-footer"></div>
</body>
</html>
