<?php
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
  <title>Detail Laporan Satgas | RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>
  <main class="container py-4">
    <nav class="nav nav-pills gap-2 mb-4" aria-label="Navigasi Satgas">
      <a class="nav-link text-secondary bg-white shadow-sm" href="?page=dashboard-satgas"><i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>Dashboard</a>
    </nav>
    <div class="mb-4">
      <a href="?page=dashboard-satgas#daftar-kasus" class="small text-secondary text-decoration-none"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Dashboard</a>
      <h1 class="h3 fw-bold mt-3 mb-1">Detail Laporan</h1>
      <p class="text-body-secondary mb-0">Periksa informasi dan bukti, lalu lakukan verifikasi serta tindak lanjut.</p>
    </div>

    <section class="card border-0 shadow-sm rounded-4 mb-3" aria-label="Ringkasan laporan">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
          <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <i class="fa-regular fa-file-lines text-primary fs-4" aria-hidden="true"></i>
              <h2 class="h5 font-monospace fw-bold mb-0">RA-20260928-7F3K9</h2>
              <button type="button" class="btn btn-sm btn-outline-secondary" aria-label="Salin nomor tiket" onclick="navigator.clipboard.writeText('RA-20260928-7F3K9')"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
              <span class="badge rounded-pill text-bg-primary">Dalam Penanganan</span>
            </div>
            <p class="small text-body-secondary mb-2">Dikirim 28 September 2026, 10.24</p>
            <p class="small text-body-secondary mb-0">Verbal <span class="mx-1">·</span> Ruang Kelas B, Gedung A</p>
          </div>
          <div class="text-md-end">
            <div class="small text-body-secondary mb-1">Tingkat urgensi/keparahan</div>
            <span class="badge rounded-pill text-bg-danger fs-6">4 / 5 · Tinggi</span>
          </div>
        </div>
      </div>
    </section>

    <section class="card border-0 shadow-sm rounded-4 mb-4" aria-labelledby="status-laporan">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <h2 class="h6 fw-bold mb-0" id="status-laporan">Status Laporan</h2>
          <span class="small text-body-secondary">Pembaruan terakhir: 1 Oktober 2026, 09.12</span>
        </div>
        <div class="progress mb-3" role="progressbar" aria-label="Progres penanganan laporan" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar w-75"></div></div>
        <ol class="row row-cols-2 row-cols-md-4 g-3 list-unstyled text-center mb-0">
          <li class="col"><span class="badge rounded-pill text-bg-success mb-2"><i class="fa-solid fa-check" aria-hidden="true"></i></span><div class="small fw-semibold">Dikirim</div><div class="small text-body-secondary">28 Sep · 10.24</div></li>
          <li class="col"><span class="badge rounded-pill text-bg-success mb-2"><i class="fa-solid fa-check" aria-hidden="true"></i></span><div class="small fw-semibold">Verifikasi</div><div class="small text-body-secondary">28 Sep · 14.10</div></li>
          <li class="col" aria-current="step"><span class="badge rounded-pill text-bg-primary mb-2"><i class="fa-solid fa-clock" aria-hidden="true"></i></span><div class="small fw-semibold text-primary">Dalam Penanganan</div><div class="small text-body-secondary">1 Okt · 09.12</div></li>
          <li class="col"><span class="badge rounded-pill text-bg-secondary mb-2"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i></span><div class="small text-body-secondary">Selesai</div><div class="small text-body-secondary">Menunggu proses</div></li>
        </ol>
      </div>
    </section>

    <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <nav class="nav nav-tabs flex-nowrap overflow-x-auto px-3 pt-2" role="tablist" aria-label="Detail laporan Satgas">
        <button class="nav-link active text-nowrap" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab" aria-controls="info" aria-selected="true"><i class="fa-regular fa-file-lines me-1" aria-hidden="true"></i>Informasi</button>
        <button class="nav-link text-nowrap" id="lampiran-tab" data-bs-toggle="tab" data-bs-target="#lampiran" type="button" role="tab" aria-controls="lampiran" aria-selected="false"><i class="fa-solid fa-paperclip me-1" aria-hidden="true"></i>Lampiran</button>
        <button class="nav-link text-nowrap" id="percakapan-tab" data-bs-toggle="tab" data-bs-target="#percakapan" type="button" role="tab" aria-controls="percakapan" aria-selected="false"><i class="fa-regular fa-message me-1" aria-hidden="true"></i>Percakapan <span class="badge rounded-pill text-bg-primary ms-1">2</span></button>
        <button class="nav-link text-nowrap" id="verifikasi-tab" data-bs-toggle="tab" data-bs-target="#verifikasi" type="button" role="tab" aria-controls="verifikasi" aria-selected="false"><i class="fa-solid fa-clipboard-check me-1" aria-hidden="true"></i>Verifikasi &amp; Penanganan</button>
      </nav>
      <div class="tab-content p-3 p-md-4">
        <div class="tab-pane fade show active" id="info" role="tabpanel" aria-labelledby="info-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-3">Informasi Laporan</h2>
          <dl class="row g-0 small mb-0">
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori kasus</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">Verbal</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Tanggal kejadian</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">28 September 2026</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Lokasi kejadian</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">Ruang Kelas B, Gedung A</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori pelapor</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">Mahasiswa</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori pelaku</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">Mahasiswa</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Urgensi/keparahan</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">4 dari 5 — Tinggi</dd>
          </dl>
          <h3 class="h6 fw-bold mt-4 mb-2">Kronologi Kejadian</h3>
          <p class="small text-body-secondary mb-0">Saya mendapatkan komentar yang tidak pantas dari teman sekelas saat kegiatan perkuliahan berlangsung. Kejadian tersebut membuat saya merasa tidak nyaman.</p>
          <div class="alert alert-info d-flex gap-3 small mt-4 mb-0" role="note"><i class="fa-solid fa-shield-halved fs-5" aria-hidden="true"></i><div><strong>Jaga kerahasiaan.</strong> Gunakan informasi laporan hanya untuk proses verifikasi dan penanganan.</div></div>
        </div>
        <div class="tab-pane fade" id="lampiran" role="tabpanel" aria-labelledby="lampiran-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-3">Bukti Pendukung</h2>
          <p class="small text-body-secondary">Lampiran yang dikirimkan pelapor.</p>
          <div class="list-group">
            <div class="list-group-item d-flex align-items-center gap-3 p-3"><i class="fa-regular fa-image fs-4 text-primary" aria-hidden="true"></i><div class="flex-grow-1 overflow-hidden"><div class="fw-semibold text-truncate">bukti-foto.jpg</div><div class="small text-body-secondary">JPG · 1.2 MB</div></div><span class="badge text-bg-secondary">Pratinjau belum tersedia</span></div>
            <div class="list-group-item d-flex align-items-center gap-3 p-3"><i class="fa-regular fa-file-pdf fs-4 text-danger" aria-hidden="true"></i><div class="flex-grow-1 overflow-hidden"><div class="fw-semibold text-truncate">bukti-percakapan.pdf</div><div class="small text-body-secondary">PDF · 856 KB</div></div><span class="badge text-bg-secondary">Pratinjau belum tersedia</span></div>
          </div>
        </div>
        <div class="tab-pane fade" id="percakapan" role="tabpanel" aria-labelledby="percakapan-tab" tabindex="0">
          <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-3">
            <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center p-3"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
            <div>
              <h2 class="h6 fw-bold mb-1">Pelapor</h2>
              <span class="small text-success"><i class="fa-solid fa-circle me-1" aria-hidden="true"></i>Online</span>
            </div>
          </div>
          <div id="conversation" class="d-flex flex-column gap-3 bg-body-tertiary rounded-3 p-3 mb-3" aria-live="polite">
            <div class="align-self-start bg-white border rounded-3 p-3">
              <p class="small mb-1">Halo, kami sedang meninjau laporan Anda. Apakah Anda bersedia memberikan informasi tambahan mengenai waktu kejadian?</p>
              <time class="small text-body-secondary">18 Okt · 09.15</time>
            </div>
            <div class="align-self-end bg-primary text-white rounded-3 p-3">
              <p class="small mb-1">Kejadian berlangsung setelah perkuliahan selesai, sekitar pukul 15.00.</p>
              <time class="small">18 Okt · 09.32</time>
            </div>
            <div class="align-self-start bg-white border rounded-3 p-3">
              <p class="small mb-1">Terima kasih atas informasinya. Tim kami akan melanjutkan proses verifikasi.</p>
              <time class="small text-body-secondary">18 Okt · 09.40</time>
            </div>
          </div>
          <form id="message-form" class="d-flex gap-2">
            <label for="message" class="visually-hidden">Tulis pesan</label>
            <input id="message" class="form-control" placeholder="Tulis pesan..." maxlength="2000" required>
            <button class="btn btn-primary text-nowrap" type="submit"><i class="fa-solid fa-paper-plane me-sm-1" aria-hidden="true"></i><span class="d-none d-sm-inline">Kirim</span></button>
          </form>
          <p class="form-text mb-0">Pesan hanya dapat dibaca oleh Anda dan pelapor yang membuat laporan.</p>
        </div>
        <div class="tab-pane fade" id="verifikasi" role="tabpanel" aria-labelledby="verifikasi-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-1">Verifikasi &amp; Penanganan</h2>
          <p class="small text-body-secondary mb-3">Tandai informasi yang telah ditinjau dan catat hasil pemeriksaan.</p>
          <form method="get">
            <input type="hidden" name="page" value="hasil-verifikasi-laporan-satgas">
            <div class="list-group mb-4">
              <label class="list-group-item d-flex gap-3"><input class="form-check-input flex-shrink-0" type="checkbox" name="checks[]" value="informasi" required><span><strong>Informasi laporan lengkap</strong><span class="d-block small text-body-secondary">Kategori, tanggal, lokasi, dan kronologi telah diperiksa.</span></span></label>
              <label class="list-group-item d-flex gap-3"><input class="form-check-input flex-shrink-0" type="checkbox" name="checks[]" value="bukti" required><span><strong>Bukti pendukung telah diperiksa</strong><span class="d-block small text-body-secondary">Lampiran dapat diakses dan sesuai dengan keterangan.</span></span></label>
              <label class="list-group-item d-flex gap-3"><input class="form-check-input flex-shrink-0" type="checkbox" name="checks[]" value="kronologi" required><span><strong>Konsistensi keterangan diperiksa</strong><span class="d-block small text-body-secondary">Tentukan apakah diperlukan klarifikasi tambahan.</span></span></label>
            </div>
            <div class="row g-3">
              <div class="col-12 col-md-6"><label class="form-label small fw-semibold" for="case-status">Status penanganan</label><select class="form-select" id="case-status" name="status"><option>Dalam Penanganan</option><option>Menunggu Informasi</option><option>Selesai</option></select></div>
              <div class="col-12 col-md-6"><label class="form-label small fw-semibold" for="case-urgency">Tingkat urgensi</label><select class="form-select" id="case-urgency" name="urgensi"><option>4 / 5 (Tinggi)</option><option>5 / 5 (Darurat)</option><option>3 / 5 (Sedang)</option><option>2 / 5 (Rendah)</option></select></div>
              <div class="col-12"><label class="form-label small fw-semibold" for="verification-note">Catatan penanganan</label><textarea class="form-control" id="verification-note" name="catatan" rows="3" maxlength="500" placeholder="Tuliskan hasil pemeriksaan atau informasi yang perlu diklarifikasi..." required></textarea></div>
              <div class="col-12 d-flex flex-column flex-sm-row gap-2"><button class="btn btn-outline-primary flex-fill" type="submit" name="hasil" value="clarification"><i class="fa-regular fa-circle-question me-1" aria-hidden="true"></i>Minta Informasi Tambahan</button><button class="btn btn-primary flex-fill" type="submit" name="hasil" value="verified"><i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>Simpan Perubahan</button></div>
            </div>
          </form>
        </div>
      </div>
    </section>
  </main>
  <div id="app-footer"></div>
</body>
</html>
