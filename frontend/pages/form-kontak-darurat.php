<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Admin', '../../?page=login-admin');
}

require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/session.php';
require_once __DIR__ . '/../../backend/includes/csrf.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/request.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

start_session();

$formErrors = $_SESSION['contact_mgmt_errors'] ?? [];
$oldInput = $_SESSION['contact_mgmt_old'] ?? [];
unset($_SESSION['contact_mgmt_errors'], $_SESSION['contact_mgmt_old']);
if (!is_array($formErrors)) {
    $formErrors = [];
}
if (!is_array($oldInput)) {
    $oldInput = [];
}

$rawId = get_input('id');
$isEdit = is_valid_int($rawId, 1);
$editContact = null;
$redirectToContactList = static function (): void {
    $basePath = tracking_project_base_path();
    header(
        'Location: ' . $basePath . '/index.php?' . http_build_query(['page' => 'manajemen-konten', 'tab' => 'contacts']),
        true,
        302
    );
    exit;
};

if (has_get('id') && !$isEdit) {
    $_SESSION['contact_mgmt_error'] = 'ID kontak tidak valid.';
    $redirectToContactList();
}

try {
    $pdo = getDBConnection();
    if ($isEdit) {
        $stmt = $pdo->prepare(
            'SELECT id_contact, service_name, description, location_address, operational_hours,
                    phone_number, email, is_active
             FROM emergency_contacts WHERE id_contact = :id_contact LIMIT 1'
        );
        $stmt->execute(['id_contact' => (int) $rawId]);
        $editContact = $stmt->fetch() ?: null;
        if ($editContact === null) {
            $_SESSION['contact_mgmt_error'] = 'Kontak layanan tidak ditemukan.';
            $redirectToContactList();
        }
    }
} catch (Throwable $exception) {
    error_log('Load emergency contact form failed: ' . $exception->getMessage());
    $_SESSION['contact_mgmt_error'] = 'Gagal memuat formulir kontak dari database.';
    $redirectToContactList();
}

$val = static function (string $key, string $default = '') use ($oldInput, $editContact): string {
    if (isset($oldInput[$key]) && is_string($oldInput[$key])) {
        return $oldInput[$key];
    }
    if (is_array($editContact) && array_key_exists($key, $editContact) && $editContact[$key] !== null) {
        return (string) $editContact[$key];
    }
    return $default;
};

$storedOperationalHours = is_array($editContact)
    && is_string($editContact['operational_hours'] ?? null)
    ? trim($editContact['operational_hours'])
    : '';
$initialHoursMode = 'none';
$initialHoursStart = '';
$initialHoursEnd = '';
$initialHoursCustom = '';
if (preg_match('/\A((?:[01]\d|2[0-3]):[0-5]\d)-((?:[01]\d|2[0-3]):[0-5]\d)\z/', $storedOperationalHours, $hoursMatch) === 1) {
    $initialHoursMode = 'range';
    $initialHoursStart = $hoursMatch[1];
    $initialHoursEnd = $hoursMatch[2];
} elseif (strcasecmp($storedOperationalHours, '24 jam') === 0) {
    $initialHoursMode = '24h';
} elseif ($storedOperationalHours !== '') {
    $initialHoursMode = 'custom';
    $initialHoursCustom = $storedOperationalHours;
}

$contactMgmtAction = tracking_project_base_path() . '/backend/processes/contact_management.php';
$pageHeading = $isEdit ? 'Edit Kontak Darurat' : 'Tambah Kontak Darurat';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escape_html($pageHeading) ?> - Admin RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>

  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="mb-4">
          <a href="?page=manajemen-konten&amp;tab=contacts" class="small text-secondary text-decoration-none">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Manajemen Konten
          </a>
          <h1 class="h3 fw-bold mt-3 mb-1"><?= escape_html($pageHeading) ?></h1>
          <p class="text-body-secondary mb-0">Atur informasi layanan bantuan dan kontak yang dapat dihubungi.</p>
        </div>

        <?php if (count($formErrors) > 0): ?>
          <div class="alert alert-danger small" role="alert">
            <ul class="mb-0 ps-3">
              <?php foreach ($formErrors as $error): ?>
                <li><?= escape_html((string) $error) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <section class="card border-0 shadow-sm rounded-4 p-4">
          <form action="<?= escape_html($contactMgmtAction) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $isEdit ? 'update_contact' : 'create_contact' ?>">
            <?php if ($isEdit): ?>
              <input type="hidden" name="id_contact" value="<?= (int) $editContact['id_contact'] ?>">
            <?php endif; ?>

            <div class="mb-3">
              <label for="service-name" class="form-label small fw-semibold">Nama Layanan <span class="text-danger">*</span></label>
              <input type="text" id="service-name" name="service_name" class="form-control" value="<?= escape_html($val('service_name')) ?>" maxlength="150" required>
            </div>

            <div class="mb-3">
              <label for="phone-number" class="form-label small fw-semibold">Nomor Telepon <span class="text-danger">*</span></label>
              <input type="tel" id="phone-number" name="phone_number" class="form-control" value="<?= escape_html($val('phone_number')) ?>" maxlength="50" required>
            </div>

            <div class="mb-3">
              <label for="contact-description" class="form-label small fw-semibold">Deskripsi <span class="text-body-secondary">(Opsional)</span></label>
              <textarea id="contact-description" name="description" class="form-control" rows="4" maxlength="5000"><?= escape_html($val('description')) ?></textarea>
            </div>

            <div class="mb-3">
              <label for="location-address" class="form-label small fw-semibold">Alamat <span class="text-body-secondary">(Opsional)</span></label>
              <input type="text" id="location-address" name="location_address" class="form-control" value="<?= escape_html($val('location_address')) ?>" maxlength="255">
            </div>

            <div class="mb-3">
              <label for="hours-mode" class="form-label small fw-semibold">Jam Operasional <span class="text-body-secondary">(Opsional)</span></label>
              <select id="hours-mode" name="hours_mode" class="form-select" data-hours-mode required>
                <option value="none" <?= $val('hours_mode', $initialHoursMode) === 'none' ? 'selected' : '' ?>>Belum ditentukan</option>
                <option value="range" <?= $val('hours_mode', $initialHoursMode) === 'range' ? 'selected' : '' ?>>Rentang waktu</option>
                <option value="24h" <?= $val('hours_mode', $initialHoursMode) === '24h' ? 'selected' : '' ?>>24 jam</option>
                <option value="custom" <?= $val('hours_mode', $initialHoursMode) === 'custom' ? 'selected' : '' ?>>Keterangan lain</option>
              </select>
              <div class="form-text">Pilih rentang waktu, layanan 24 jam, atau keterangan khusus.</div>
            </div>

            <div class="row g-3 mb-3" data-hours-range <?= $val('hours_mode', $initialHoursMode) === 'range' ? '' : 'hidden' ?>>
              <div class="col-sm-6">
                <label for="hours-start" class="form-label small fw-semibold">Jam Buka</label>
                <input type="time" id="hours-start" name="hours_start" class="form-control" value="<?= escape_html($val('hours_start', $initialHoursStart)) ?>" step="60" <?= $val('hours_mode', $initialHoursMode) === 'range' ? 'required' : 'disabled' ?>>
              </div>
              <div class="col-sm-6">
                <label for="hours-end" class="form-label small fw-semibold">Jam Tutup</label>
                <input type="time" id="hours-end" name="hours_end" class="form-control" value="<?= escape_html($val('hours_end', $initialHoursEnd)) ?>" step="60" <?= $val('hours_mode', $initialHoursMode) === 'range' ? 'required' : 'disabled' ?>>
              </div>
              <div class="col-12 form-text">Gunakan format 24 jam. Rentang yang melewati tengah malam juga dapat diisi.</div>
            </div>

            <div class="mb-3" data-hours-custom <?= $val('hours_mode', $initialHoursMode) === 'custom' ? '' : 'hidden' ?>>
              <label for="hours-custom" class="form-label small fw-semibold">Keterangan Jam</label>
              <input type="text" id="hours-custom" name="hours_custom" class="form-control" value="<?= escape_html($val('hours_custom', $initialHoursCustom)) ?>" maxlength="100" <?= $val('hours_mode', $initialHoursMode) === 'custom' ? '' : 'disabled' ?>>
              <div class="form-text">Gunakan untuk jadwal yang tidak berupa satu rentang waktu, misalnya “Senin–Jumat”.</div>
            </div>

            <div class="mb-3">
              <label for="contact-email" class="form-label small fw-semibold">Email <span class="text-body-secondary">(Opsional)</span></label>
              <input type="email" id="contact-email" name="email" class="form-control" value="<?= escape_html($val('email')) ?>" maxlength="100">
            </div>

            <div class="mb-4">
              <label for="contact-active" class="form-label small fw-semibold">Status Kontak</label>
              <select id="contact-active" name="is_active" class="form-select" required>
                <option value="1" <?= $val('is_active', '1') === '1' ? 'selected' : '' ?>>Aktif — tampil kepada pengguna</option>
                <option value="0" <?= $val('is_active', '1') === '0' ? 'selected' : '' ?>>Nonaktif — disembunyikan dari pengguna</option>
              </select>
            </div>

            <div class="d-flex gap-2">
              <a href="?page=manajemen-konten&amp;tab=contacts" class="btn btn-outline-secondary">Batal</a>
              <button type="submit" class="btn btn-primary flex-fill">
                <i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>
                <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Kontak' ?>
              </button>
            </div>
          </form>
        </section>
      </div>
    </div>
  </main>

  <div id="app-footer"></div>
  <script type="module" src="frontend/js/contact-hours-form.js"></script>
</body>
</html>
