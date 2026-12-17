<?php

require_once __DIR__ . '/../../backend/processes/report_tracking.php';

$ticketCode = isset($_POST['ticket']) ? trim((string) $_POST['ticket']) : '';
$accessCode = isset($_POST['access_code']) ? (string) $_POST['access_code'] : null;
$email = isset($_POST['email']) ? trim((string) $_POST['email']) : null;
$tracking = null;
$trackingError = null;

if ($ticketCode !== '') {
    $tracking = report_tracking_lookup($ticketCode, $accessCode, $email);
    if ($tracking === null) {
        $trackingError = 'Kode tiket atau kredensial tidak valid. Periksa kembali data Anda.';
    }
}

$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
    'submitted' => 'Dikirim',
    'in_verification' => 'Verifikasi',
    'in_progress' => 'Dalam Penanganan',
    'waiting_info' => 'Menunggu Informasi',
    'resolved' => 'Selesai',
    'archived' => 'Diarsipkan',
];
$formatDate = static function (?string $date, string $format = 'd M Y, H:i'): string {
    if (!$date) {
        return '-';
    }
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return '-';
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $result = date('d', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    if ($format === 'd M Y, H:i') {
        $result .= ', ' . date('H:i', $timestamp);
    }
    return $result;
};

$report = $tracking['report'] ?? null;
$histories = $tracking['histories'] ?? [];
$currentStatus = $report['status'] ?? null;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Detail Laporan | RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>
  <main class="container py-4">
    <div class="mb-4">
      <h1 class="h3 fw-bold mt-3 mb-1">Detail Laporan</h1>
      <p class="text-body-secondary mb-0">Pantau perkembangan laporan Anda.</p>
    </div>

    <?php if ($ticketCode === '' || $trackingError !== null): ?>
      <div class="alert alert-danger" role="alert">
        <?= $escape($trackingError ?? 'Masukkan kode tiket beserta kredensial pelacakan pada halaman Lacak Laporan.') ?>
      </div>
      <a class="btn btn-primary" href="?page=lacak-laporan">Kembali ke Lacak Laporan</a>
    <?php elseif ($report !== null): ?>
      <section class="card border-0 shadow-sm rounded-4 mb-3" aria-label="Ringkasan laporan">
        <div class="card-body p-3 p-md-4">
          <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
            <div>
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <i class="fa-regular fa-file-lines text-primary fs-4" aria-hidden="true"></i>
                <h2 class="h5 font-monospace fw-bold mb-0"><?= $escape($report['ticket_code']) ?></h2>
                <button type="button" class="btn btn-sm btn-outline-secondary" aria-label="Salin nomor tiket" onclick="navigator.clipboard.writeText(<?= htmlspecialchars(json_encode((string) $report['ticket_code']), ENT_QUOTES, 'UTF-8') ?>)">
                  <i class="fa-regular fa-copy" aria-hidden="true"></i>
                </button>
                <span class="badge rounded-pill text-bg-primary"><?= $escape($statusLabels[$currentStatus] ?? $currentStatus) ?></span>
              </div>
              <p class="small text-body-secondary mb-2">Dikirim <?= $escape($formatDate($report['created_at'])) ?></p>
              <p class="small text-body-secondary mb-0"><?= $escape($report['category_name']) ?> <span class="mx-1">·</span> <?= $escape($report['location_name']) ?></p>
            </div>
            <div class="text-md-end">
              <div class="small text-body-secondary mb-1">Tingkat urgensi/keparahan</div>
              <span class="badge rounded-pill text-bg-danger fs-6"><?= $escape($report['concern_level']) ?> / 5</span>
            </div>
          </div>
        </div>
      </section>

      <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="status-laporan">
        <div class="card-body p-3 p-md-4">
          <h2 class="h6 fw-bold mb-3" id="status-laporan">Riwayat Status</h2>
          <?php if ($histories === []): ?>
            <p class="small text-body-secondary mb-0">Belum ada riwayat status.</p>
          <?php else: ?>
            <ol class="list-group list-group-flush">
              <?php foreach ($histories as $history): ?>
                <li class="list-group-item px-0">
                  <div class="d-flex justify-content-between gap-3">
                    <div>
                      <strong><?= $escape($statusLabels[$history['status']] ?? $history['status']) ?></strong>
                      <?php if (!empty($history['notes'])): ?>
                        <div class="small text-body-secondary"><?= nl2br($escape($history['notes'])) ?></div>
                      <?php endif; ?>
                    </div>
                    <time class="small text-body-secondary text-nowrap"><?= $escape($formatDate($history['changed_at'])) ?></time>
                  </div>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </div>
      </section>

      <section class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-3 p-md-4">
          <h2 class="h5 fw-bold mb-3">Informasi Laporan</h2>
          <dl class="row g-0 small mb-0">
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Jenis pelaporan</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($report['report_mode'] === 'anonymous' ? 'Anonim' : 'Teridentifikasi') ?></dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Tanggal kejadian</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($formatDate($report['incident_date'] . ' 00:00:00', 'd M Y')) ?></dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori kasus</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($report['category_name']) ?></dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Lokasi kejadian</dt>
            <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($report['location_name']) ?></dd>
          </dl>
          <h3 class="h6 fw-bold mt-4 mb-2">Kronologi Kejadian</h3>
          <p class="small text-body-secondary mb-0"><?= nl2br($escape($report['chronology'])) ?></p>
          <div class="alert alert-info d-flex gap-3 small mt-4 mb-0" role="note">
            <i class="fa-solid fa-shield-halved fs-5" aria-hidden="true"></i>
            <div><strong>Jaga kerahasiaan tiket.</strong> Jangan bagikan kode tiket atau kode akses kepada orang lain.</div>
          </div>
        </div>
      </section>
    <?php endif; ?>
  </main>
  <div id="app-footer"></div>
</body>
</html>
