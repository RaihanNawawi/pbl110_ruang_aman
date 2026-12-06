<?php
if (!defined('RUANG_AMAN_ENTRY')) {
    require_once __DIR__ . '/../../backend/includes/authorization.php';
    require_role('Admin', '../../?page=login-admin');
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Detail Laporan Admin | RuangAman</title>
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body class="bg-light">
  <div id="app-navbar"></div>
  <main class="container py-4">
    <nav class="nav nav-pills gap-2 mb-4" aria-label="Navigasi Admin">
      <a class="nav-link text-secondary bg-white shadow-sm" href="?page=dashboard-admin"><i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>Dashboard</a>
      <a class="nav-link text-secondary bg-white shadow-sm" href="?page=pengguna-admin"><i class="fa-solid fa-users me-1" aria-hidden="true"></i>Manajemen Pengguna</a>
    </nav>
    <div class="mb-4">
      <a href="?page=dashboard-admin" class="small text-secondary text-decoration-none"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Dashboard</a>
      <h1 class="h3 fw-bold mt-3 mb-1">Detail Laporan</h1>
      <p class="text-body-secondary mb-0">Tinjau laporan, kelola penugasan Satgas, dan pantau perkembangannya.</p>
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
      <nav class="nav nav-tabs flex-nowrap overflow-x-auto px-3 pt-2" role="tablist" aria-label="Detail laporan Admin">
        <button class="nav-link active text-nowrap" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab" aria-controls="info" aria-selected="true"><i class="fa-regular fa-file-lines me-1" aria-hidden="true"></i>Informasi</button>
        <button class="nav-link text-nowrap" id="riwayat-tab" data-bs-toggle="tab" data-bs-target="#riwayat" type="button" role="tab" aria-controls="riwayat" aria-selected="false"><i class="fa-solid fa-clock-rotate-left me-1" aria-hidden="true"></i>Riwayat</button>
        <button class="nav-link text-nowrap" id="kelola-tab" data-bs-toggle="tab" data-bs-target="#kelola" type="button" role="tab" aria-controls="kelola" aria-selected="false"><i class="fa-solid fa-gear me-1" aria-hidden="true"></i>Kelola Kasus</button>
      </nav>
      <div class="tab-content p-3 p-md-4">
        <div class="tab-pane fade show active" id="info" role="tabpanel" aria-labelledby="info-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-3">Informasi Laporan</h2>
          <dl class="row g-0 small mb-0">
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Jenis pelaporan</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">Teridentifikasi</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori kasus</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">Verbal</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Tanggal kejadian</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">28 September 2026</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Lokasi kejadian</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">Ruang Kelas B, Gedung A</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori pelapor</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">Mahasiswa</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Kategori pelaku</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">Mahasiswa</dd>
            <dt class="col-5 col-md-3 py-2 border-bottom text-body-secondary fw-normal">Urgensi/keparahan</dt><dd class="col-7 col-md-9 py-2 border-bottom mb-0">4 dari 5 — Tinggi</dd>
          </dl>
          <h3 class="h6 fw-bold mt-4 mb-2">Kronologi Kejadian</h3>
          <p class="small text-body-secondary mb-0">Pelapor menjelaskan bahwa dirinya mengalami perilaku verbal yang membuatnya merasa tidak nyaman ketika berada di lingkungan kampus.</p>
        </div>
        <div class="tab-pane fade" id="riwayat" role="tabpanel" aria-labelledby="riwayat-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-3">Riwayat Penanganan</h2>
          <ol class="list-group list-group-numbered">
            <li class="list-group-item"><div class="fw-semibold">Laporan diterima</div><div class="small text-body-secondary">28 September 2026, 10.24</div></li>
            <li class="list-group-item"><div class="fw-semibold">Verifikasi selesai</div><div class="small text-body-secondary">28 September 2026, 14.10 · Siti Rahma</div></li>
            <li class="list-group-item"><div class="fw-semibold">Dalam penanganan</div><div class="small text-body-secondary">1 Oktober 2026, 09.12 · Siti Rahma</div></li>
          </ol>
        </div>
        <div class="tab-pane fade" id="kelola" role="tabpanel" aria-labelledby="kelola-tab" tabindex="0">
          <h2 class="h5 fw-bold mb-1">Pengelolaan Kasus</h2>
          <p class="small text-body-secondary mb-3">Atur penanggung jawab, status, prioritas, atau catatan internal.</p>
          <form method="get">
            <input type="hidden" name="page" value="dashboard-admin">
            <div class="row g-3">
              <div class="col-12 col-md-6"><label class="form-label small fw-semibold" for="assigned-staff">Satgas penanggung jawab</label><select class="form-select" id="assigned-staff" name="satgas" required><option value="">Pilih petugas</option><option value="satgas-1">Siti Rahma</option><option value="satgas-2">Ahmad Fauzi</option><option value="satgas-3">Dewi Putri</option></select></div>
              <div class="col-12 col-md-6"><label class="form-label small fw-semibold" for="admin-status">Status laporan</label><select class="form-select" id="admin-status" name="status"><option>Dalam Penanganan</option><option>Menunggu Informasi</option><option>Selesai</option></select></div>
              <fieldset class="col-12"><legend class="form-label small fw-semibold mb-2">Prioritas penanganan</legend><div class="d-flex flex-wrap gap-2"><input class="btn-check" type="radio" name="prioritas" id="priority-low" value="rendah"><label class="btn btn-outline-secondary btn-sm" for="priority-low">Rendah</label><input class="btn-check" type="radio" name="prioritas" id="priority-medium" value="sedang"><label class="btn btn-outline-secondary btn-sm" for="priority-medium">Sedang</label><input class="btn-check" type="radio" name="prioritas" id="priority-high" value="tinggi" checked><label class="btn btn-outline-danger btn-sm" for="priority-high">Tinggi</label><input class="btn-check" type="radio" name="prioritas" id="priority-urgent" value="darurat"><label class="btn btn-outline-danger btn-sm" for="priority-urgent">Darurat</label></div></fieldset>
              <div class="col-12"><label class="form-label small fw-semibold" for="internal-note">Catatan internal</label><textarea class="form-control" id="internal-note" name="catatan" rows="3" maxlength="500" placeholder="Catatan hanya untuk kebutuhan internal..."></textarea></div>
              <div class="col-12 d-flex flex-column flex-sm-row gap-2"><button class="btn btn-primary flex-fill" type="submit"><i class="fa-regular fa-floppy-disk me-1" aria-hidden="true"></i>Simpan Perubahan</button><button class="btn btn-outline-danger flex-fill" type="button" data-bs-toggle="modal" data-bs-target="#archive-modal"><i class="fa-regular fa-folder-closed me-1" aria-hidden="true"></i>Arsipkan Laporan</button></div>
            </div>
          </form>
        </div>
      </div>
    </section>
  </main>
  <div id="app-footer"></div>
  <div class="modal fade" id="archive-modal" tabindex="-1" aria-labelledby="archive-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="archive-title">Arsipkan laporan?</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body">Laporan ini akan dipindahkan dari daftar aktif. Tindakan ini hanya simulasi pada prototipe.</div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button><a class="btn btn-danger" href="?page=dashboard-admin">Arsipkan</a></div></div></div>
  </div>
</body>
</html>
