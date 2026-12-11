<?php

require_once __DIR__ . '/backend/includes/session.php';

start_session();

// Menentukan halaman default
$page = $_GET['page'] ?? 'login';

// Daftar halaman khusus Admin
$adminPages = [
    'dashboard-admin',
    'detail-laporan-admin',
    'pengguna-admin',
    'detail-pengguna-admin',
    'form-pengguna-admin'
];

// Daftar halaman khusus Satgas
$satgasPages = [
    'dashboard-satgas',
    'detail-laporan-satgas',
    'verifikasi-laporan-satgas',
    'hasil-verifikasi-laporan-satgas',
    'chat-list',
    'chat-detail'
];

// Mengambil role pengguna dari session
$userRole = $_SESSION['auth']['role'] ?? null;

// Memeriksa akses halaman Admin
if (in_array($page, $adminPages, true)) {

    if ($userRole !== 'Admin') {

        if ($userRole === 'Satgas') {
            header('Location: index.php?page=dashboard-satgas');
        } else {
            header('Location: index.php?page=login-admin');
        }

        exit;
    }
}

// Memeriksa akses halaman Satgas
if (in_array($page, $satgasPages, true)) {

    if ($userRole !== 'Satgas') {

        if ($userRole === 'Admin') {
            header('Location: index.php?page=dashboard-admin');
        } else {
            header('Location: index.php?page=login-satgas');
        }

        exit;
    }
}

// Menentukan halaman yang dapat diakses
switch ($page) {
    // Autentikasi & Akses Masuk
    case 'login':
        require_once __DIR__ . '/frontend/pages/login.php';
        break;

    case 'login-pelapor':
        require_once __DIR__ . '/frontend/pages/login-pelapor.php';
        break;

    case 'login-satgas':
        require_once __DIR__ . '/frontend/pages/login-satgas.php';
        break;

    case 'login-admin':
        require_once __DIR__ . '/frontend/pages/login-admin.php';
        break;

    case 'magic-link':
        require_once __DIR__ . '/frontend/pages/magic-link.php';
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

    // Alur Formulir Pelaporan & Pelapor
    case 'data-diri':
        require_once __DIR__ . '/frontend/pages/data-diri.php';
        break;

    case 'detail-kejadian':
        require_once __DIR__ . '/frontend/pages/detail-kejadian.php';
        break;

    case 'pelaku-bukti':
        require_once __DIR__ . '/frontend/pages/pelaku-bukti.php';
        break;

    case 'konfirmasi':
        require_once __DIR__ . '/frontend/pages/konfirmasi.php';
        break;

    case 'berhasil':
        require_once __DIR__ . '/frontend/pages/berhasil.php';
        break;

    case 'berhasil-identitas':
        require_once __DIR__ . '/frontend/pages/berhasil-identitas.php';
        break;

    case 'dashboard-pelapor':
        require_once __DIR__ . '/frontend/pages/dashboard-pelapor.php';
        break;

    case 'detail-laporan':
        require_once __DIR__ . '/frontend/pages/detail-laporan.php';
        break;

    // Halaman Satgas PPKS
    case 'dashboard-satgas':
        require_once __DIR__ . '/frontend/pages/dashboard-satgas.php';
        break;

    case 'detail-laporan-satgas':
        require_once __DIR__ . '/frontend/pages/detail-laporan-satgas.php';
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
    case 'dashboard-admin':
        require_once __DIR__ . '/frontend/pages/dashboard-admin.php';
        break;

    case 'detail-laporan-admin':
        require_once __DIR__ . '/frontend/pages/detail-laporan-admin.php';
        break;

    case 'pengguna-admin':
        require_once __DIR__ . '/frontend/pages/pengguna-admin.php';
        break;

    case 'detail-pengguna-admin':
        require_once __DIR__ . '/frontend/pages/detail-pengguna-admin.php';
        break;

    case 'form-pengguna-admin':
        require_once __DIR__ . '/frontend/pages/form-pengguna-admin.php';
        break;

    default:
        http_response_code(404);
        echo "404 - Page Not Found";
        break;
}
