<?php

/**
 * Menginisialisasi Session PHP agar dapat digunakan oleh aplikasi.
 */
function start_session(): void
{
    // Jika Session sudah aktif, tidak perlu memulainya kembali.
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Aktifkan keamanan Session:
    // - strict_mode: membantu menolak Session ID yang tidak valid.
    // - use_only_cookies: Session ID hanya dikirim melalui Cookie.
    // Jika salah satu pengaturan gagal, hentikan proses.
    if (
        ini_set('session.use_strict_mode', '1') === false
        || ini_set('session.use_only_cookies', '1') === false
    ) {
        throw new RuntimeException('Unable to apply secure session settings.');
    }

    // Periksa apakah koneksi menggunakan HTTPS.
    // Hasilnya digunakan untuk menentukan aturan pengiriman Cookie.
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    // Atur konfigurasi Cookie Session sebelum Session dimulai.
    if (!session_set_cookie_params([
        'lifetime' => 0,       // Cookie berlaku selama sesi browser berlangsung.
        'path' => '/',         // Cookie berlaku untuk seluruh halaman website.
        'secure' => $isHttps,  // Kirim Cookie hanya melalui HTTPS jika tersedia.
        'httponly' => true,    // Cegah JavaScript membaca Cookie Session.
        'samesite' => 'Lax',   // Batasi pengiriman Cookie lintas situs.
    ])) {
        throw new RuntimeException('Unable to configure the session cookie.');
    }

    // Mulai Session atau lanjutkan Session yang sudah ada.
    // Setelah berhasil, data Session dapat diakses melalui $_SESSION.
    if (!session_start()) {
        throw new RuntimeException('Unable to start the session.');
    }
}
