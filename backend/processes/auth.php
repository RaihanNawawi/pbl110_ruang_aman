<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';

start_session();

function authProjectBasePath(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');

    foreach (['/backend/processes/', '/frontend/pages/'] as $marker) {
        $position = strpos($scriptName, $marker);
        if ($position !== false) {
            return substr($scriptName, 0, $position);
        }
    }

    $directory = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    return $directory === '' ? '' : $directory;
}

function redirectTo(string $page): void
{
    $basePath = authProjectBasePath();
    header('Location: ' . $basePath . '/index.php?page=' . urlencode($page));
    exit;
}

function authFailure(string $loginType): void
{
    $_SESSION['auth_error'] =
        'Email atau password tidak valid, role tidak sesuai, atau akun tidak aktif.';
    redirectTo($loginType === 'satgas' ? 'login-satgas' : 'login-admin');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Method Not Allowed';
    exit;
}

$action = (string) ($_POST['action'] ?? '');

if ($action === 'logout') {
    $_SESSION = [];

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }

    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    redirectTo('login');
}

if ($action !== 'login') {
    http_response_code(400);
    echo 'Permintaan tidak valid.';
    exit;
}

$loginType = (string) ($_POST['login_type'] ?? '');
$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if (!in_array($loginType, ['admin', 'satgas'], true) || $email === '' || $password === '') {
    authFailure($loginType);
}

try {
    $pdo = getDBConnection();
    $statement = $pdo->prepare(
        'SELECT u.id_user, u.name, u.email, u.password, u.account_status, r.role_name
         FROM users u
         INNER JOIN roles r ON r.id_role = u.id_role
         WHERE u.email = :email
         LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $user = $statement->fetch();
} catch (RuntimeException | PDOException $exception) {
    error_log('Authentication query failed: ' . $exception->getMessage());
    authFailure($loginType);
}

$expectedRole = $loginType === 'admin' ? 'Admin' : 'Satgas';

if (
    !$user
    || (string) ($user['account_status'] ?? '') !== 'active'
    || strcasecmp((string) ($user['role_name'] ?? ''), $expectedRole) !== 0
    || !password_verify($password, (string) ($user['password'] ?? ''))
) {
    authFailure($loginType);
}

if (!session_regenerate_id(true)) {
    error_log('Failed to regenerate authentication session ID.');
    authFailure($loginType);
}

$_SESSION['auth'] = [
    'id_user' => (int) $user['id_user'],
    'name' => (string) ($user['name'] ?? ''),
    'email' => (string) $user['email'],
    'role' => (string) $user['role_name'],
];

unset($_SESSION['auth_error']);

redirectTo($loginType === 'admin' ? 'dashboard-admin' : 'dashboard-satgas');
