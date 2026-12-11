
<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';

// Memastikan request menggunakan metode POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../index.php?page=login');
    exit;
}

// Mengambil jenis login dari form.
$loginType = $_POST['login_type'] ?? '';

// Memastikan jenis login adalah Admin atau Satgas.
if (!in_array($loginType, ['Admin', 'Satgas'], true)) {
    header('Location: ../../index.php?page=login');
    exit;
}

// Menentukan halaman login berdasarkan role.
$loginPage = ($loginType === 'Admin')
    ? 'login-admin'
    : 'login-satgas';

// Menentukan dashboard berdasarkan role.
$dashboardPage = ($loginType === 'Admin')
    ? 'dashboard-admin'
    : 'dashboard-satgas';

// Mengambil email dan password.
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Fungsi untuk menangani kegagalan login.
function login_failed(string $page): void
{
    header('Location: ../../index.php?page=' . $page . '&error=1');
    exit;
}

// Memeriksa input kosong.
if ($email === '' || $password === '') {
    login_failed($loginPage);
}

try {
    // Menggunakan koneksi PDO yang sudah tersedia.
    $pdo = getDBConnection();

    // Mengambil data pengguna berdasarkan email dan role.
    $query = "SELECT
                u.id_user,
                u.name,
                u.email,
                u.password,
                r.role_name
              FROM users u
              INNER JOIN roles r ON u.id_role = r.id_role
              WHERE u.email = :email
                AND r.role_name = :role_name
                AND u.account_status = 'active'
              LIMIT 1";

    $stmt = $pdo->prepare($query);

    $stmt->execute([
        ':email' => $email,
        ':role_name' => $loginType
    ]);

    $user = $stmt->fetch();

    // Memverifikasi password.
    if (
        !$user ||
        !is_string($user['password']) ||
        !password_verify($password, $user['password'])
    ) {
        login_failed($loginPage);
    }

    // Memulai session menggunakan fungsi BE-04.
    start_session();

    // Meregenerasi Session ID setelah login berhasil.
    session_regenerate_id(true);

    // Menyimpan informasi pengguna ke dalam session.
    $_SESSION['auth'] = [
        'id_user' => $user['id_user'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role_name']
    ];

    // Mengarahkan pengguna ke dashboard.
    header('Location: ../../index.php?page=' . $dashboardPage);
    exit;
} catch (Throwable $e) {
    error_log('Authentication error: ' . $e->getMessage());
    login_failed($loginPage);
}
