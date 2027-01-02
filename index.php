<?php

define('RUANG_AMAN_ENTRY', true);

require_once __DIR__ . '/backend/includes/authorization.php';

// Menentukan halaman default
$page = $_GET['page'] ?? 'login';

// Pemeriksaan authorization (RBAC) terpusat sebelum halaman yang dilindungi dimuat
if (is_string($page)) {
    authorize_route($page);
}

// Menentukan halaman yang dapat diakses
switch ($page) {
    // Autentikasi & Akses Masuk
    case 'login-pelapor':
    case 'login-satgas':
    case 'login-admin':
    case 'login':
        require_once __DIR__ . '/frontend/pages/login.php';
        break;

    case 'report-form':
        require_once __DIR__ . '/frontend/pages/report-form.php';
        break;
    // Halaman Publik & Informasi
    case 'beranda':
        require_once __DIR__ . '/frontend/pages/beranda.php';
        break;

    case 'edukasi':
        require_once __DIR__ . '/frontend/pages/edukasi.php';
        break;

    case 'detail-edukasi':
        require_once __DIR__ . '/frontend/pages/detail-edukasi.php';
        break;

    case 'kontak-darurat':
        require_once __DIR__ . '/frontend/pages/kontak-darurat.php';
        break;

    case 'detail-kontak':
        require_once __DIR__ . '/frontend/pages/detail-kontak.php';
        break;

    case 'lacak-laporan':
        require_once __DIR__ . '/frontend/pages/lacak-laporan.php';
        break;

    // Pelapor
    case 'berhasil':
    case 'berhasil-identitas':
        require_once __DIR__ . '/frontend/pages/berhasil.php';
        break;

    case 'detail-laporan':
        require_once __DIR__ . '/frontend/pages/detail-laporan.php';
        break;

    // Dashboard bersama dengan konten berdasarkan role pengguna
    case 'dashboard':
    case 'dashboard-pelapor':
    case 'dashboard-satgas':
    case 'dashboard-admin':
        require_once __DIR__ . '/frontend/pages/dashboard.php';
        break;

    // Halaman Satgas PPKS
    case 'detail-laporan-satgas':
        require_once __DIR__ . '/frontend/pages/detail-laporan.php';
        break;

    case 'verifikasi-laporan-satgas':
        require_once __DIR__ . '/frontend/pages/verifikasi-laporan-satgas.php';
        break;

    case 'hasil-verifikasi-laporan-satgas':
        require_once __DIR__ . '/frontend/pages/hasil-verifikasi-laporan-satgas.php';
        break;

    case 'chat-list':
        require_once __DIR__ . '/frontend/pages/chat-list.php';
        break;

    case 'chat-detail':
        require_once __DIR__ . '/frontend/pages/chat-detail.php';
        break;

    // Halaman Administrator
    case 'detail-laporan-admin':
        require_once __DIR__ . '/frontend/pages/detail-laporan.php';
        break;

    case 'manajemen-pengguna':
        require_once __DIR__ . '/frontend/pages/manajemen-pengguna.php';
        break;

    case 'detail-pengguna':
        require_once __DIR__ . '/frontend/pages/detail-pengguna.php';
        break;

    case 'form-pengguna':
    case 'edit-profil':
        require_once __DIR__ . '/frontend/pages/form-pengguna.php';
        break;

    case 'manajemen-konten':
        require_once __DIR__ . '/frontend/pages/manajemen-konten.php';
        break;

    case 'form-kategori-kasus':
        require_once __DIR__ . '/frontend/pages/form-kategori-kasus.php';
        break;

    case 'form-status-kasus':
        require_once __DIR__ . '/frontend/pages/form-status-kasus.php';
        break;

    case 'form-kontak-darurat':
        require_once __DIR__ . '/frontend/pages/form-kontak-darurat.php';
        break;

    case 'form-kategori-edukasi':
        require_once __DIR__ . '/frontend/pages/form-kategori-edukasi.php';
        break;

    case 'form-edukasi-artikel':
        require_once __DIR__ . '/frontend/pages/form-edukasi-artikel.php';
        break;

    default:
        http_response_code(404);
        echo "404 - Page Not Found";
        break;
}
