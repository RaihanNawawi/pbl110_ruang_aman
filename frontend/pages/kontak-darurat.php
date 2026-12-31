<?php
require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';

$contacts = [];
$contactLoadFailed = false;

try {
    $contacts = getDBConnection()->query(
        'SELECT service_name, description, location_address, operational_hours, phone_number, email
         FROM emergency_contacts
         WHERE is_active = 1
         ORDER BY service_name ASC'
    )->fetchAll();
} catch (Throwable $exception) {
    error_log('Load public emergency contacts failed: ' . $exception->getMessage());
    $contactLoadFailed = true;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <script
    type="module"
    src="frontend/js/layout.js"
  ></script>
</head>

<body>
  <!-- Navbar reusable -->
  <div id="app-navbar"></div>

  <!-- Main Content -->
  <main class="container py-4">

        <!-- Heading -->
        <section class="mb-4">

          <h1 class="h3 fw-bold">
            Kontak Darurat
          </h1>

          <p class="text-body-secondary mb-0">
            Temukan layanan bantuan yang dapat dihubungi ketika
            Anda atau orang di sekitar membutuhkan pertolongan.
          </p>

        </section>

        <!-- Emergency Alert -->
        <section class="alert alert-danger d-flex gap-3 mb-4">

          <i class="fa-solid fa-phone-volume fa-fw fs-3"></i>

          <div>

            <h2 class="fs-6 fw-bold mb-2">
              Membutuhkan bantuan segera?
            </h2>

            <p class="mb-0">
              Jika berada dalam bahaya langsung, prioritaskan
              keselamatan diri dan hubungi layanan darurat resmi
              yang tersedia di wilayah Anda.
            </p>

          </div>

        </section>

        <!-- Contact List -->
        <section class="mb-4">

          <h2 class="h5 fw-bold">
            Kontak Layanan
          </h2>

          <p class="text-body-secondary mb-3">
            Berikut beberapa jenis layanan yang dapat dihubungi
            untuk mendapatkan bantuan, pendampingan, atau informasi
            lebih lanjut.
          </p>

          <div class="d-flex flex-column gap-3">

            <?php if ($contactLoadFailed): ?>
              <div class="alert alert-warning mb-0" role="alert">
                Informasi kontak layanan tidak dapat dimuat saat ini.
              </div>
            <?php elseif (count($contacts) === 0): ?>
              <div class="text-body-secondary">
                Belum ada kontak layanan aktif yang tersedia.
              </div>
            <?php else: ?>
              <?php foreach ($contacts as $contact): ?>
                <article class="card border-0 shadow-sm">
                  <div class="card-body d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                    <div class="d-inline-flex align-self-start align-self-sm-center rounded-3 p-3 bg-primary-subtle text-primary flex-shrink-0">
                      <i class="fa-solid fa-phone fa-fw fs-4" aria-hidden="true"></i>
                    </div>
                    <div class="flex-grow-1">
                      <h3 class="h6 fw-bold mb-1"><?= escape_html((string) $contact['service_name']) ?></h3>
                      <?php if (!empty($contact['description'])): ?>
                        <p class="small text-body-secondary mb-2"><?= escape_html((string) $contact['description']) ?></p>
                      <?php endif; ?>
                      <div class="small text-body-secondary d-flex flex-column gap-1">
                        <div><span class="fw-semibold">Telepon:</span> <?= escape_html((string) $contact['phone_number']) ?></div>
                        <?php if (!empty($contact['location_address'])): ?>
                          <div><span class="fw-semibold">Alamat:</span> <?= escape_html((string) $contact['location_address']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($contact['operational_hours'])): ?>
                          <div><span class="fw-semibold">Jam operasional:</span> <?= escape_html((string) $contact['operational_hours']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($contact['email'])): ?>
                          <div><span class="fw-semibold">Email:</span> <?= escape_html((string) $contact['email']) ?></div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>

          </div>

        </section>

        <!-- Back to Home -->
        <div class="mt-4">

          <a href="?page=beranda"
             class="btn btn-outline-secondary">

            <i class="fa-solid fa-arrow-left me-2"></i>
            Kembali ke Beranda

          </a>

        </div>

      </div>
    </div>
  </main>

  <!-- Footer reusable -->
  <div id="app-footer"></div>
</body>
</html>