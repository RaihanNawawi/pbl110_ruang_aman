<?php

require_once __DIR__ . '/session.php';

/**
 * Memastikan PHP Session sudah aktif.
 */
function csrf_ensure_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        start_session();
    }
}

/**
 * Membuat token CSRF jika belum tersedia.
 * Token disimpan di dalam PHP Session.
 */
function csrf_token(): string
{
    csrf_ensure_session();

    if (
        !isset($_SESSION['_csrf_token'])
        || !is_string($_SESSION['_csrf_token'])
        || $_SESSION['_csrf_token'] === ''
    ) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/**
 * Memverifikasi token CSRF menggunakan hash_equals().
 */
function csrf_verify(?string $token): bool
{
    csrf_ensure_session();

    if (
        !is_string($token)
        || $token === ''
        || !isset($_SESSION['_csrf_token'])
        || !is_string($_SESSION['_csrf_token'])
    ) {
        return false;
    }

    return hash_equals($_SESSION['_csrf_token'], $token);
}

/**
 * Mengambil token CSRF dari request POST dan memverifikasinya.
 */
function csrf_verify_request(): bool
{
    $token = $_POST['_csrf_token'] ?? null;

    return csrf_verify(is_string($token) ? $token : null);
}

/**
 * Menghasilkan hidden input untuk form HTML.
 */
function csrf_field(): string
{
    $token = htmlspecialchars(
        csrf_token(),
        ENT_QUOTES,
        'UTF-8'
    );

    return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
}

/**
 * Menolak request yang tidak memiliki token CSRF valid.
 */
function csrf_require_valid_request(): void
{
    if (!csrf_verify_request()) {
        http_response_code(403);
        exit('403 Forbidden: CSRF token tidak valid.');
    }
}