<?php

require_once __DIR__ . '/../../backend/processes/report_tracking.php';
require_once __DIR__ . '/../../backend/includes/session.php';

start_session();

$sessionTracking = $_SESSION['report_tracking'] ?? null;
$ticketCode = isset($_POST['ticket']) ? trim((string) $_POST['ticket']) : '';
$accessCode = isset($_POST['access_code']) ? (string) $_POST['access_code'] : null;
$email = isset($_POST['email']) ? trim((string) $_POST['email']) : null;

if ($ticketCode === '' && is_array($sessionTracking)) {
    $ticketCode = is_string($sessionTracking['ticket'] ?? null) ? $sessionTracking['ticket'] : '';
    $accessCode = is_string($sessionTracking['access_code'] ?? null) ? $sessionTracking['access_code'] : null;
    $email = is_string($sessionTracking['email'] ?? null) ? $sessionTracking['email'] : null;
}

$tracking = null;
$trackingError = null;

if ($ticketCode !== '') {
    $tracking = report_tracking_lookup($ticketCode, $accessCode, $email);
    if ($tracking === null) {
        $trackingError = 'Kode tiket atau kredensial tidak valid. Periksa kembali data Anda.';
    } else {
        $_SESSION['report_tracking'] = [
            'ticket' => $ticketCode,
            'access_code' => $accessCode,
            'email' => $email,
        ];
    }
}

if ($tracking === null && $ticketCode !== '') {
    $tracking = report_tracking_lookup($ticketCode, $accessCode, $email);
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
$evidences = $tracking['evidences'] ?? [];
$currentStatus = $report['status'] ?? null;

$statusProgress = [
    'submitted' => 25,
    'in_verification' => 50,
    'in_progress' => 75,
    'waiting_info' => 75,
    'resolved' => 100,
    'archived' => 100,
];

$statusStep = [
    'submitted' => 1,
    'in_verification' => 2,
    'in_progress' => 3,
    'waiting_info' => 3,
    'resolved' => 4,
    'archived' => 4,
];

$progress = $statusProgress[$currentStatus] ?? 25;
$activeStep = $statusStep[$currentStatus] ?? 1;
$lastHistory = $histories !== [] ? $histories[count($histories) - 1] : null;
$lastUpdated = $lastHistory['changed_at'] ?? null;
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
    <main class="container py-4 report-detail">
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
                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                aria-label="Salin nomor tiket"
                                onclick="navigator.clipboard.writeText(<?= htmlspecialchars(json_encode((string) $report['ticket_code']), ENT_QUOTES, 'UTF-8') ?>)">
                                <i class="fa-regular fa-copy" aria-hidden="true"></i>
                            </button>
                            <span
                                class="badge rounded-pill text-bg-primary"><?= $escape($statusLabels[$currentStatus] ?? $currentStatus) ?></span>
                        </div>
                        <p class="small text-body-secondary mb-2">Dikirim
                            <?= $escape($formatDate($report['created_at'])) ?></p>
                        <p class="small text-body-secondary mb-0"><?= $escape($report['category_name']) ?> <span
                                class="mx-1">·</span> <?= $escape($report['location_name']) ?></p>
                    </div>
                    <div class="text-md-end">
                        <div class="small text-body-secondary mb-1">Tingkat urgensi/keparahan</div>
                        <span class="badge rounded-pill text-bg-danger fs-6"><?= $escape($report['concern_level']) ?> /
                            5</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="status-laporan">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-bold mb-0" id="status-laporan">Status Laporan</h2>
                    <span class="small text-body-secondary">Pembaruan terakhir: <?= $escape($lastUpdated ? $formatDate($lastUpdated) : '-') ?></span>
                </div>
                <div class="progress mb-3" role="progressbar" aria-label="Progres penanganan laporan" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $progress ?>">
                    <div class="progress-bar" style="width: <?= (int) $progress ?>%"></div>
                </div>
                <ol class="row row-cols-2 row-cols-md-4 g-3 list-unstyled text-center mb-0">
                    <?php
                    $steps = [
                        1 => ['Dikirim', 'fa-check'],
                        2 => ['Verifikasi', 'fa-check'],
                        3 => ['Dalam Penanganan', 'fa-clock'],
                        4 => ['Selesai', 'fa-check'],
                    ];
                    foreach ($steps as $step => [$label, $icon]):
                        $isDone = $step < $activeStep;
                        $isActive = $step === $activeStep;
                        $badgeClass = $isDone ? 'text-bg-success' : ($isActive ? 'text-bg-primary' : 'text-bg-secondary');
                        $labelClass = $isActive ? 'fw-semibold text-primary' : 'fw-semibold';
                    ?>
                    <li class="col" <?= $isActive ? 'aria-current="step"' : '' ?>>
                        <span class="badge rounded-pill <?= $badgeClass ?> mb-2">
                            <i class="fa-solid <?= $isDone ? 'fa-check' : ($isActive ? $icon : 'fa-flag-checkered') ?>" aria-hidden="true"></i>
                        </span>
                        <div class="small <?= $labelClass ?>"><?= $escape($label) ?></div>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>

        <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <nav class="nav nav-tabs flex-nowrap overflow-x-auto px-3 pt-2" role="tablist" aria-label="Detail laporan">
                <button class="nav-link active text-nowrap" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab" aria-controls="info" aria-selected="true"><i class="fa-regular fa-file-lines me-1" aria-hidden="true"></i>Informasi</button>
                <button class="nav-link text-nowrap" id="lampiran-tab" data-bs-toggle="tab" data-bs-target="#lampiran" type="button" role="tab" aria-controls="lampiran" aria-selected="false"><i class="fa-solid fa-paperclip me-1" aria-hidden="true"></i>Lampiran</button>
                <button class="nav-link text-nowrap" id="percakapan-tab" data-bs-toggle="tab" data-bs-target="#percakapan" type="button" role="tab" aria-controls="percakapan" aria-selected="false"><i class="fa-regular fa-message me-1" aria-hidden="true"></i>Percakapan</button>
            </nav>
            <div class="tab-content p-3 p-md-4">
                <div class="tab-pane fade show active" id="info" role="tabpanel" aria-labelledby="info-tab" tabindex="0">
                    <h2 class="h5 fw-bold mb-3">Informasi Laporan</h2>
                    <dl class="row g-0 small mb-0">
                        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Jenis pelaporan</dt>
                        <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($report['report_mode'] === 'anonymous' ? 'Anonim' : 'Teridentifikasi') ?></dd>
                        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">NIM</dt>
                        <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($report['report_mode'] === 'identified' ? ($report['reporter_identity_number'] ?: '-') : '-') ?></dd>
                        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Email aktif</dt>
                        <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($report['report_mode'] === 'identified' ? ($report['reporter_email'] ?: '-') : '-') ?></dd>
                        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Tanggal kejadian</dt>
                        <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($formatDate($report['incident_date'] . ' 00:00:00', 'd M Y')) ?></dd>
                        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori pelapor</dt>
                        <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($report['report_mode'] === 'identified' ? ($report['reporter_academic_role'] ?: '-') : 'Anonim') ?></dd>
                        <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori pelaku</dt>
                        <dd class="col-7 col-md-9 py-2 border-bottom mb-0"><?= $escape($report['perpetrator_category'] ?: '-') ?></dd>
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
                <div class="tab-pane fade" id="lampiran" role="tabpanel" aria-labelledby="lampiran-tab" tabindex="0">
                    <h2 class="h5 fw-bold mb-3">Bukti Pendukung</h2>
                    <p class="small text-body-secondary">Bukti yang Anda lampirkan pada laporan.</p>
                    <?php if ($evidences === []): ?>
                        <p class="small text-body-secondary mb-0">Belum ada lampiran.</p>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($evidences as $evidence): ?>
                                <div class="col-12 col-md-6">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body d-flex align-items-center gap-3">
                                            <i class="fa-regular fa-file fs-4 text-primary" aria-hidden="true"></i>
                                            <div class="flex-grow-1 overflow-hidden">
                                                <div class="fw-semibold text-truncate"><?= $escape($evidence['file_name']) ?></div>
                                                <div class="small text-body-secondary"><?= $escape($evidence['file_type'] ?: 'File') ?> · <?= $escape($evidence['file_size'] ? number_format((int) $evidence['file_size'] / 1024, 1) . ' KB' : '-') ?></div>
                                            </div>
                                            <a class="btn btn-outline-secondary btn-sm rounded-circle" href="<?= $escape($evidence['file_path']) ?>" target="_blank" rel="noopener" aria-label="Buka lampiran"><i class="fa-regular fa-eye" aria-hidden="true"></i></a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="tab-pane fade" id="percakapan" role="tabpanel" aria-labelledby="percakapan-tab" tabindex="0">
                    <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-3">
                        <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center p-3"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
                        <div><h2 class="h6 fw-bold mb-1">Satgas PPKS</h2><span class="small text-success"><i class="fa-solid fa-circle me-1" aria-hidden="true"></i>Online</span></div>
                    </div>
                    <div id="report-conversation" class="chat-panel d-flex flex-column gap-3 bg-body-tertiary rounded-3 p-3 mb-3" aria-live="polite">
                        <div class="chat-bubble align-self-start bg-white border rounded-3 p-3">
                            <p class="small mb-1">Halo, pesan ini hanya contoh tampilan percakapan.</p>
                            <time class="small text-body-secondary">Contoh · tampilan</time>
                        </div>
                    </div>
                    <form id="report-message-form" class="d-flex gap-2">
                        <label for="report-message" class="visually-hidden">Tulis pesan</label>
                        <input id="report-message" class="form-control" placeholder="Tulis pesan..." maxlength="2000" required>
                        <button class="btn btn-primary text-nowrap" type="submit"><i class="fa-solid fa-paper-plane me-sm-1" aria-hidden="true"></i><span class="d-none d-sm-inline">Kirim</span></button>
                    </form>
                    <p class="form-text mb-0">Mode tampilan: pesan tidak dikirim atau disimpan ke database.</p>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </main>
    <div id="app-footer"></div>
    <?php if ($report !== null): ?>
    <script>
      (() => {
        const conversation = document.getElementById('report-conversation');
        const form = document.getElementById('report-message-form');
        const input = document.getElementById('report-message');
        if (!conversation || !form || !input) return;

        const appendLocalMessage = (text) => {
          const bubble = document.createElement('div');
          bubble.className = 'chat-bubble align-self-end bg-primary text-white rounded-3 p-3';

          const message = document.createElement('p');
          message.className = 'small mb-1';
          message.textContent = text;

          const meta = document.createElement('div');
          meta.className = 'd-flex align-items-end justify-content-end gap-2';
          const time = document.createElement('time');
          time.className = 'small';
          time.textContent = 'Tampilan lokal';
          const remove = document.createElement('button');
          remove.type = 'button';
          remove.className = 'btn btn-sm btn-link text-white p-0';
          remove.setAttribute('aria-label', 'Hapus pesan');
          remove.title = 'Hapus pesan';
          remove.innerHTML = '<i class="fa-solid fa-trash-can" aria-hidden="true"></i>';
          remove.addEventListener('click', () => bubble.remove());
          meta.append(time, remove);
          bubble.append(message, meta);
          conversation.append(bubble);
          conversation.scrollTop = conversation.scrollHeight;
        };

        form.addEventListener('submit', (event) => {
          event.preventDefault();
          const text = input.value.trim();
          if (!text) return;
          appendLocalMessage(text);
          input.value = '';
          input.focus();
        });
      })();
    </script>
    <?php endif; ?>
</body>

</html>