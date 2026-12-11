
<?php

require_once __DIR__ . '/../includes/session.php';

start_session();

// Menghapus seluruh data session.
$_SESSION = [];

// Menghapus cookie session.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax'
    ]);
}

// Mengakhiri session.
session_destroy();

// Kembali ke halaman pilihan login.
header('Location: ../../index.php?page=login');
exit;