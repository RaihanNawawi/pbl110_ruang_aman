<?php

/**
 * Helper Role-Based Access Control (RBAC) & Authorization (PHP Native Procedural)
 * RuangAman — Issue #34 (BE-06)
 *
 * Kontrak Authentication State Session (siap integrasi dengan BE-04 & BE-05):
 *   $_SESSION['user'] = [
 *       'id_user' => 1,
 *       'name'    => 'Admin Nur',
 *       'email'   => 'admin.nur@polibatam.ac.id',
 *       'role'    => 'Admin', // konsisten dengan tabel `roles` ('Admin', 'Satgas', 'Pelapor')
 *   ];
 *
 * Catatan keamanan:
 * - Role selalu diambil dari $_SESSION di sisi server, TIDAK PERNAH dari URL, form, atau JS.
 * - Normalisasi role bersifat case-insensitive (mis. 'Admin' === 'admin').
 * - Pengguna belum login diarahkan (302) ke halaman login sesuai konteks.
 * - Pengguna sudah login tetapi role tidak sesuai ditolak dengan HTTP 403 Forbidden.
 */

/**
 * Memastikan session PHP aktif (aman digunakan bersama BE-04 session.php).
 */
function auth_ensure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Menormalisasi nama role agar pemeriksaan tidak bergantung pada kapitalisasi.
 */
function normalize_role(?string $role): string
{
    if ($role === null) {
        return '';
    }

    return strtolower(trim($role));
}

/**
 * Mengambil informasi pengguna yang sedang login dari authentication state session.
 * Mengembalikan null jika belum login atau struktur session tidak lengkap.
 */
function get_authenticated_user(): ?array
{
    auth_ensure_session();

    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    $user = $_SESSION['user'];
    $userId = $user['id_user'] ?? $user['id'] ?? null;
    $rawRole = $user['role'] ?? $user['role_name'] ?? null;

    if ($userId === null || $userId === '' || !is_string($rawRole) || normalize_role($rawRole) === '') {
        return null;
    }

    return [
        'id_user' => $userId,
        'name' => $user['name'] ?? '',
        'email' => $user['email'] ?? '',
        'role' => trim($rawRole),
    ];
}

/**
 * Memeriksa apakah pengguna saat ini sudah terautentikasi.
 */
function is_authenticated(): bool
{
    return get_authenticated_user() !== null;
}

/**
 * Mengambil role pengguna yang sedang login dalam bentuk ternormalisasi (lowercase).
 */
function get_authenticated_role(): ?string
{
    $user = get_authenticated_user();
    if ($user === null) {
        return null;
    }

    return normalize_role($user['role']);
}

/**
 * Memeriksa apakah pengguna yang sedang login memiliki salah satu role yang diizinkan.
 *
 * @param string|array<int, string> $allowedRoles
 */
function has_role($allowedRoles): bool
{
    $currentRole = get_authenticated_role();
    if ($currentRole === null) {
        return false;
    }

    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $normalizedAllowed = array_map(
        static fn($role): string => normalize_role(is_string($role) ? $role : ''),
        $roles
    );

    return in_array($currentRole, $normalizedAllowed, true);
}

/**
 * Menampilkan respons penolakan akses HTTP 403 Forbidden dan menghentikan eksekusi.
 */
function render_forbidden(string $message = 'Anda tidak memiliki izin untuk mengakses halaman ini.'): void
{
    http_response_code(403);

    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>403 Forbidden — RuangAman</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
  <main class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <section class="card border-0 shadow-sm rounded-4 text-center p-4 p-md-5">
          <div class="text-danger fw-bold display-5 mb-2">403</div>
          <h1 class="h4 fw-bold mb-2">Akses Ditolak (Forbidden)</h1>
          <p class="text-body-secondary small mb-4">{$safeMessage}</p>
          <div class="d-grid gap-2">
            <a href="?page=beranda" class="btn btn-primary">Kembali ke Beranda</a>
            <a href="?page=login" class="btn btn-outline-secondary">Halaman Login</a>
          </div>
        </section>
      </div>
    </div>
  </main>
</body>
</html>
HTML;
    exit;
}

/**
 * Mewajibkan pengguna sudah login. Jika belum, arahkan ke halaman login terkait.
 */
function require_login(string $redirectTo = '?page=login'): void
{
    if (!is_authenticated()) {
        header('Location: ' . $redirectTo, true, 302);
        exit;
    }
}

/**
 * Mewajibkan pengguna sudah login dan memiliki role yang sesuai.
 * - Belum login -> redirect 302 ke halaman login.
 * - Sudah login tetapi role tidak cocok -> HTTP 403 Forbidden.
 *
 * @param string|array<int, string> $allowedRoles
 */
function require_role($allowedRoles, string $loginRedirect = '?page=login'): void
{
    require_login($loginRedirect);

    if (!has_role($allowedRoles)) {
        render_forbidden('Role akun Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
}

/**
 * Pemetaan aturan akses terpusat untuk route yang dilindungi RBAC pada index.php.
 * Route yang tidak tercantum di sini bersifat publik (tidak memerlukan login).
 */
function get_route_access_map(): array
{
    return [
        'dashboard' => [
            'roles' => ['Admin', 'Satgas', 'Pelapor'],
            'login_redirect' => '?page=login',
        ],

        // Halaman khusus Pelapor
        'dashboard-pelapor' => [
            'roles' => ['Pelapor'],
            'login_redirect' => '?page=login',
        ],
        'edit-profil' => [
            'roles' => ['Admin', 'Satgas', 'Pelapor'],
            'login_redirect' => '?page=login',
        ],

        // Halaman khusus Admin
        'dashboard-admin' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'detail-laporan-admin' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'manajemen-pengguna' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'detail-pengguna' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'form-pengguna' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'manajemen-konten' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'form-kategori-kasus' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'form-status-kasus' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'form-kontak-darurat' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'form-kategori-edukasi' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],
        'form-edukasi-artikel' => [
            'roles' => ['Admin'],
            'login_redirect' => '?page=login',
        ],

        // Halaman khusus Satgas PPKS
        'dashboard-satgas' => [
            'roles' => ['Satgas'],
            'login_redirect' => '?page=login',
        ],
        'detail-laporan-satgas' => [
            'roles' => ['Satgas'],
            'login_redirect' => '?page=login',
        ],
        'verifikasi-laporan-satgas' => [
            'roles' => ['Satgas'],
            'login_redirect' => '?page=login',
        ],
        'hasil-verifikasi-laporan-satgas' => [
            'roles' => ['Satgas'],
            'login_redirect' => '?page=login',
        ],
        'chat-list' => [
            'roles' => ['Satgas'],
            'login_redirect' => '?page=login',
        ],
        'chat-detail' => [
            'roles' => ['Satgas'],
            'login_redirect' => '?page=login',
        ],
    ];
}

/**
 * Memeriksa izin akses route secara terpusat sebelum halaman dimuat di index.php.
 */
function authorize_route(string $page): void
{
    $accessMap = get_route_access_map();

    if (!isset($accessMap[$page])) {
        return;
    }

    $rule = $accessMap[$page];
    require_role($rule['roles'], $rule['login_redirect']);
}
