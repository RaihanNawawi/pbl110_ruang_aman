<?php

/**
 * Halaman Pengujian Manual — Report Submission Backend
 * RuangAman — PHP Native & PDO
 *
 * Hanya aktif pada environment development ($app_env === 'development').
 * Menguji seluruh skenario pengiriman laporan:
 * 1. Pengiriman laporan anonim valid (id_user = NULL, access_code ter-hash)
 * 2. Pengiriman laporan teridentifikasi valid (id_user terhubung/dibuat di users)
 * 3. Penolakan CSRF token tidak valid (HTTP 403)
 * 4. Penolakan input tidak valid / kategori-lokasi tidak terdaftar di master DB
 * 5. Simulasi rollback PDO Transaction saat terjadi kegagalan di tengah proses penyimpanan
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../processes/report.php';

if (($app_env ?? 'production') !== 'development') {
    http_response_code(403);
    exit('403 Forbidden: Halaman pengujian hanya tersedia pada environment development.');
}

start_session();

$rollbackTestResult = null;
$recentReports = [];
$dbError = null;

try {
    $pdo = getDBConnection();

    if (is_post_request() && post_input('run_rollback_test') === '1') {
        csrf_require_valid_request();

        $beforeReports = (int) $pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn();
        $beforeHistories = (int) $pdo->query('SELECT COUNT(*) FROM status_histories')->fetchColumn();

        $sampleInput = [
            'report_mode' => 'anonymous',
            'category' => 'Verbal',
            'incident_date' => date('Y-m-d'),
            'location' => 'Ruang Kelas',
            'chronology' => 'Simulasi pengujian rollback PDO transaction pada penyimpanan laporan.',
            'perpetrator_category' => 'Mahasiswa',
            'perpetrator_description' => 'Data uji simulasi rollback.',
            'concern_level' => '3',
        ];

        $validation = report_validate_submission($sampleInput, $pdo);
        $rolledBack = false;

        if ($validation['valid']) {
            try {
                report_store_submission(
                    $pdo,
                    $validation['payload'],
                    static function (): void {
                        throw new RuntimeException('Simulasi kegagalan database sebelum commit.');
                    }
                );
            } catch (RuntimeException $simulatedError) {
                $rolledBack = true;
            }
        }

        $afterReports = (int) $pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn();
        $afterHistories = (int) $pdo->query('SELECT COUNT(*) FROM status_histories')->fetchColumn();

        $rollbackTestResult = [
            'passed' => $rolledBack && $beforeReports === $afterReports && $beforeHistories === $afterHistories,
            'before_reports' => $beforeReports,
            'after_reports' => $afterReports,
            'before_histories' => $beforeHistories,
            'after_histories' => $afterHistories,
        ];
    }

    $recentReports = $pdo->query(
        'SELECT r.id_report, r.ticket_code, r.report_mode, r.id_user,
                c.category_name, l.location_name, r.status,
                r.access_code IS NOT NULL AS has_access_hash,
                LEFT(r.access_code, 7) AS access_hash_prefix,
                LEFT(r.qr_token, 12) AS qr_prefix,
                (SELECT COUNT(*) FROM status_histories sh WHERE sh.id_report = r.id_report) AS history_count,
                r.created_at
         FROM reports r
         INNER JOIN categories c ON c.id_category = r.id_category
         INNER JOIN locations l ON l.id_location = r.id_location
         ORDER BY r.id_report DESC
         LIMIT 10'
    )->fetchAll();
} catch (Throwable $exception) {
    $dbError = $exception->getMessage();
}

$today = date('Y-m-d');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pengujian Report Submission — RuangAman</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="mb-4">
      <span class="badge text-bg-warning mb-2">Development Manual Test Harness</span>
      <h1 class="h3 fw-bold mb-1">Pengujian Manual Report Submission</h1>
      <p class="text-body-secondary mb-0">
        Gunakan tombol di bawah untuk menguji endpoint <code>backend/processes/report.php</code> secara langsung.
      </p>
    </div>

    <?php if ($dbError !== null): ?>
      <div class="alert alert-danger">
        <strong>Error Database:</strong> <?= escape_html($dbError) ?>
      </div>
    <?php endif; ?>

    <?php if ($rollbackTestResult !== null): ?>
      <div class="alert <?= $rollbackTestResult['passed'] ? 'alert-success' : 'alert-danger' ?>">
        <strong>Uji Rollback Transaction:</strong>
        <?= $rollbackTestResult['passed'] ? 'LOLOS' : 'GAGAL' ?> —
        <code>reports</code>: <?= $rollbackTestResult['before_reports'] ?> &rarr; <?= $rollbackTestResult['after_reports'] ?>,
        <code>status_histories</code>: <?= $rollbackTestResult['before_histories'] ?> &rarr; <?= $rollbackTestResult['after_histories'] ?>.
      </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6 fw-bold">1. Laporan Anonim Valid</h2>
            <p class="small text-body-secondary">Harus tersimpan dengan <code>id_user = NULL</code>, <code>access_code</code> berupa hash, dan redirect ke <code>?page=berhasil</code>.</p>
            <form action="../processes/report.php" method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="report_mode" value="anonymous">
              <input type="hidden" name="category" value="Verbal">
              <input type="hidden" name="incident_date" value="<?= escape_html($today) ?>">
              <input type="hidden" name="location" value="Ruang Kelas">
              <input type="hidden" name="chronology" value="Pengujian manual laporan anonim melalui test harness backend.">
              <input type="hidden" name="perpetrator_category" value="Mahasiswa">
              <input type="hidden" name="perpetrator_description" value="Pelaku mengenakan jaket biru di ruang kelas.">
              <input type="hidden" name="concern_level" value="3">
              <button type="submit" class="btn btn-primary btn-sm">Kirim Laporan Anonim</button>
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6 fw-bold">2. Laporan Teridentifikasi Valid</h2>
            <p class="small text-body-secondary">Harus membuat/menghubungkan <code>users</code> (Pelapor), menyimpan <code>id_user</code>, dan redirect ke <code>?page=berhasil-identitas</code>.</p>
            <form action="../processes/report.php" method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="report_mode" value="identified">
              <input type="hidden" name="identity_number" value="4342401099">
              <input type="hidden" name="email" value="pelapor.uji@polibatam.ac.id">
              <input type="hidden" name="category" value="Cyberbullying">
              <input type="hidden" name="incident_date" value="<?= escape_html($today) ?>">
              <input type="hidden" name="location" value="Media Digital / Online">
              <input type="hidden" name="chronology" value="Pengujian manual laporan teridentifikasi melalui test harness backend.">
              <input type="hidden" name="perpetrator_category" value="Lainnya">
              <input type="hidden" name="perpetrator_category_other" value="Akun Anonim Sosmed">
              <input type="hidden" name="perpetrator_description" value="Mengirim pesan ancaman berulang di grup chat.">
              <input type="hidden" name="concern_level" value="4">
              <button type="submit" class="btn btn-success btn-sm">Kirim Laporan Teridentifikasi</button>
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6 fw-bold">3. Uji CSRF Token Tidak Valid</h2>
            <p class="small text-body-secondary">Harus ditolak dengan HTTP <strong>403 Forbidden</strong>.</p>
            <form action="../processes/report.php" method="POST">
              <input type="hidden" name="_csrf_token" value="token_tidak_valid">
              <input type="hidden" name="report_mode" value="anonymous">
              <button type="submit" class="btn btn-outline-danger btn-sm">Kirim CSRF Salah</button>
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6 fw-bold">4. Uji Input &amp; Master Invalid</h2>
            <p class="small text-body-secondary">Kategori/lokasi tidak ada di DB &amp; kronologi terlalu pendek; harus kembali ke form dengan error.</p>
            <form action="../processes/report.php" method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="report_mode" value="anonymous">
              <input type="hidden" name="category" value="Kategori Palsu">
              <input type="hidden" name="incident_date" value="2099-12-31">
              <input type="hidden" name="location" value="Lokasi Palsu">
              <input type="hidden" name="chronology" value="Pendek">
              <input type="hidden" name="perpetrator_category" value="Mahasiswa">
              <input type="hidden" name="perpetrator_description" value="A">
              <input type="hidden" name="concern_level" value="99">
              <button type="submit" class="btn btn-outline-warning btn-sm">Kirim Input Tidak Valid</button>
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6 fw-bold">5. Uji Rollback PDO Transaction</h2>
            <p class="small text-body-secondary">Menyuntikkan exception sebelum commit dan memastikan jumlah baris tidak berubah.</p>
            <form method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="run_rollback_test" value="1">
              <button type="submit" class="btn btn-outline-secondary btn-sm">Jalankan Simulasi Rollback</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <section class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h6 fw-bold mb-0">10 Laporan Terbaru di Database</h2>
          <a href="../../index.php?page=report-form" class="btn btn-link btn-sm">Buka Formulir Pelaporan &rarr;</a>
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle small mb-0">
            <thead>
              <tr>
                <th>ID</th>
                <th>Ticket Code</th>
                <th>Mode</th>
                <th>id_user</th>
                <th>Kategori</th>
                <th>Lokasi</th>
                <th>Status</th>
                <th>Access Hash</th>
                <th>QR Prefix</th>
                <th>Histories</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($recentReports) === 0): ?>
                <tr><td colspan="10" class="text-center text-body-secondary py-3">Belum ada laporan tersimpan.</td></tr>
              <?php else: ?>
                <?php foreach ($recentReports as $row): ?>
                  <tr>
                    <td><?= (int) $row['id_report'] ?></td>
                    <td class="font-monospace"><?= escape_html((string) $row['ticket_code']) ?></td>
                    <td><?= escape_html((string) $row['report_mode']) ?></td>
                    <td><?= $row['id_user'] === null ? '<code>NULL</code>' : (int) $row['id_user'] ?></td>
                    <td><?= escape_html((string) $row['category_name']) ?></td>
                    <td><?= escape_html((string) $row['location_name']) ?></td>
                    <td><span class="badge text-bg-primary"><?= escape_html((string) $row['status']) ?></span></td>
                    <td class="font-monospace"><?= $row['has_access_hash'] ? escape_html((string) $row['access_hash_prefix']) . '...' : '<code>NULL</code>' ?></td>
                    <td class="font-monospace"><?= escape_html((string) $row['qr_prefix']) ?>...</td>
                    <td><?= (int) $row['history_count'] ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
