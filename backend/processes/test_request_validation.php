<?php

/**
 * Halaman Pengujian Terpisah — Request Processing & Server-Side Validation
 * RuangAman — Issue #29 (BE-03)
 *
 * Akses lokal XAMPP:
 *   http://localhost/pbl110_ruang_aman/backend/processes/test_request_validation.php
 *
 * Catatan:
 * - Form memakai atribut `novalidate` agar pengujian benar-benar melewati validasi browser
 *   dan membuktikan server-side validation bekerja di PHP.
 * - Tidak menyimpan data ke database dan tidak mengubah form produksi.
 */

require_once __DIR__ . '/../includes/request.php';

$method = request_method();
$queryMode = get_input('mode', 'default');

$fields = ['nama', 'email', 'jenis_pelaporan', 'tanggal_kejadian', 'urgensi', 'kronologi'];
$labels = [
    'nama' => 'Nama Lengkap',
    'email' => 'Email Aktif',
    'jenis_pelaporan' => 'Jenis Pelaporan',
    'tanggal_kejadian' => 'Tanggal Kejadian',
    'urgensi' => 'Tingkat Urgensi',
    'kronologi' => 'Kronologi Kejadian',
];

$rules = [
    'nama' => ['required', 'string', 'min:3', 'max:100'],
    'email' => ['required', 'email', 'max:100'],
    'jenis_pelaporan' => ['required', 'in:anonim,teridentifikasi'],
    'tanggal_kejadian' => ['required', 'date'],
    'urgensi' => ['required', 'int', 'between:1,5'],
    'kronologi' => ['required', 'string', 'min:10', 'max:1000'],
];

$validationResult = null;
$processed = false;
$inputStates = [];

if (is_post_request()) {
    $rawPost = post_all();

    foreach ($fields as $field) {
        $inputStates[$field] = input_state($rawPost, $field);
    }

    $validationResult = validate_request($rawPost, $rules, $labels);

    if ($validationResult['valid']) {
        // Hanya diteruskan ke proses berikutnya jika seluruh validasi lulus.
        $processed = true;
    } else {
        // Request dengan input tidak valid ditolak dan tidak diteruskan ke proses lanjutan.
        http_response_code(422);
    }
}

$errors = $validationResult['errors'] ?? [];
$old = $validationResult['data'] ?? [];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Uji Request Processing &amp; Server-Side Validation — RuangAman</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-8">

        <div class="mb-4">
          <span class="badge text-bg-secondary mb-2">BE-03 · Halaman Pengujian Terpisah</span>
          <h1 class="h3 fw-bold mb-1">Uji Request Processing &amp; Server-Side Validation</h1>
          <p class="text-body-secondary mb-0">
            HTTP Method terdeteksi: <code><?= htmlspecialchars($method, ENT_QUOTES, 'UTF-8') ?></code>
            · Parameter GET <code>mode</code>: <code><?= htmlspecialchars((string) $queryMode, ENT_QUOTES, 'UTF-8') ?></code>
            (status GET: <code><?= htmlspecialchars(input_state(get_all(), 'mode'), ENT_QUOTES, 'UTF-8') ?></code>)
          </p>
        </div>

        <?php if ($validationResult !== null && $processed): ?>
          <div class="alert alert-success" role="alert">
            <strong>Validasi Berhasil (HTTP 200):</strong> Seluruh input valid dan request dapat diteruskan ke proses backend berikutnya.
          </div>

          <section class="card border-0 shadow-sm mb-4">
            <div class="card-body">
              <h2 class="h6 fw-bold mb-3">Ringkasan Input Asli Tervalidasi (Output Di-escape Terpisah)</h2>
              <dl class="row small mb-0">
                <?php foreach ($fields as $field): ?>
                  <dt class="col-sm-4 text-body-secondary"><?= htmlspecialchars($labels[$field], ENT_QUOTES, 'UTF-8') ?></dt>
                  <dd class="col-sm-8 mb-2">
                    <code><?= htmlspecialchars((string) ($old[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?></code>
                    <span class="badge text-bg-light border ms-1"><?= htmlspecialchars($inputStates[$field], ENT_QUOTES, 'UTF-8') ?></span>
                  </dd>
                <?php endforeach; ?>
              </dl>
            </div>
          </section>
        <?php elseif ($validationResult !== null && !$processed): ?>
          <div class="alert alert-danger" role="alert">
            <strong>Validasi Gagal (HTTP 422):</strong> Request <strong>tidak diteruskan</strong> ke proses selanjutnya. Perbaiki field berikut:
            <ul class="mb-0 mt-2">
              <?php foreach ($errors as $field => $message): ?>
                <li>
                  <strong><?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?></strong>
                  (status: <code><?= htmlspecialchars($inputStates[$field] ?? 'missing', ENT_QUOTES, 'UTF-8') ?></code>):
                  <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <section class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Form Uji POST (HTML Validation Dinonaktifkan via <code>novalidate</code>)</h2>

            <form method="post" action="" novalidate>
              <div class="mb-3">
                <label for="nama" class="form-label">Nama Lengkap (required, min 3, max 100)</label>
                <input
                  type="text"
                  id="nama"
                  name="nama"
                  class="form-control <?= validation_has_error($errors, 'nama') ? 'is-invalid' : '' ?>"
                  value="<?= htmlspecialchars((string) ($old['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                >
                <?php if (validation_has_error($errors, 'nama')): ?>
                  <div class="invalid-feedback"><?= htmlspecialchars(validation_error($errors, 'nama'), ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
              </div>

              <div class="mb-3">
                <label for="email" class="form-label">Email Aktif (required, email, max 100)</label>
                <input
                  type="text"
                  id="email"
                  name="email"
                  class="form-control <?= validation_has_error($errors, 'email') ? 'is-invalid' : '' ?>"
                  value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                >
                <?php if (validation_has_error($errors, 'email')): ?>
                  <div class="invalid-feedback"><?= htmlspecialchars(validation_error($errors, 'email'), ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-4">
                  <label for="jenis_pelaporan" class="form-label">Jenis Pelaporan</label>
                  <select
                    id="jenis_pelaporan"
                    name="jenis_pelaporan"
                    class="form-select <?= validation_has_error($errors, 'jenis_pelaporan') ? 'is-invalid' : '' ?>"
                  >
                    <option value="">-- Pilih --</option>
                    <option value="anonim" <?= (($old['jenis_pelaporan'] ?? '') === 'anonim') ? 'selected' : '' ?>>Anonim</option>
                    <option value="teridentifikasi" <?= (($old['jenis_pelaporan'] ?? '') === 'teridentifikasi') ? 'selected' : '' ?>>Teridentifikasi</option>
                  </select>
                  <?php if (validation_has_error($errors, 'jenis_pelaporan')): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars(validation_error($errors, 'jenis_pelaporan'), ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </div>

                <div class="col-md-4">
                  <label for="tanggal_kejadian" class="form-label">Tanggal Kejadian (YYYY-MM-DD)</label>
                  <input
                    type="text"
                    id="tanggal_kejadian"
                    name="tanggal_kejadian"
                    placeholder="2026-12-06"
                    class="form-control <?= validation_has_error($errors, 'tanggal_kejadian') ? 'is-invalid' : '' ?>"
                    value="<?= htmlspecialchars((string) ($old['tanggal_kejadian'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                  >
                  <?php if (validation_has_error($errors, 'tanggal_kejadian')): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars(validation_error($errors, 'tanggal_kejadian'), ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </div>

                <div class="col-md-4">
                  <label for="urgensi" class="form-label">Tingkat Urgensi (1-5)</label>
                  <input
                    type="text"
                    id="urgensi"
                    name="urgensi"
                    placeholder="1 - 5"
                    class="form-control <?= validation_has_error($errors, 'urgensi') ? 'is-invalid' : '' ?>"
                    value="<?= htmlspecialchars((string) ($old['urgensi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                  >
                  <?php if (validation_has_error($errors, 'urgensi')): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars(validation_error($errors, 'urgensi'), ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <div class="mb-3">
                <label for="kronologi" class="form-label">Kronologi Kejadian (required, min 10, max 1000)</label>
                <textarea
                  id="kronologi"
                  name="kronologi"
                  rows="3"
                  class="form-control <?= validation_has_error($errors, 'kronologi') ? 'is-invalid' : '' ?>"
                ><?= htmlspecialchars((string) ($old['kronologi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php if (validation_has_error($errors, 'kronologi')): ?>
                  <div class="invalid-feedback"><?= htmlspecialchars(validation_error($errors, 'kronologi'), ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
              </div>

              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Kirim Request POST</button>
                <a href="test_request_validation.php?mode=reset" class="btn btn-outline-secondary">Reset (GET)</a>
              </div>
            </form>
          </div>
        </section>

      </div>
    </div>
  </main>
</body>
</html>
