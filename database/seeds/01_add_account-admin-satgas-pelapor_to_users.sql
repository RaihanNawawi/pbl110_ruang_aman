-- Mengisi data akun admin dan satgas ke dalam tabel users
INSERT INTO users (
    id_role,
    name,
    email,
    password,
    account_status
) VALUES (
    1,
    'Admin Master',
    'admin.master@polibatam.com',
    -- password: PasswordTes123
    '$2y$12$.m8/DgjnN7p2dGlLSnmaruaRoWtlTUIhg8g0/Xau4MGFqy53yExx6',
    'active'
) ON DUPLICATE KEY UPDATE id_user = id_user;

INSERT INTO users (
    id_role,
    name,
    email,
    password,
    account_status
) VALUES (
    2,
    'Satgas Beta',
    'satgas.beta@polibatam.com',
    -- password: PasswordTes123
    '$2y$12$HDdNj2hZjedlMiqT6om6uOipIaeSpgG58EsU5P5KQv5doxVTiTUXy',
    'active'
) ON DUPLICATE KEY UPDATE id_user = id_user;

INSERT INTO users (
    id_role,
    name,
    email,
    password,
    account_status
) VALUES (
    3,
    'Pelapor Demo',
    'pelapor.demo@polibatam.com',
    -- password: PasswordTes123
    '$2y$12$LGSwx/E6nMaQm6dva9n4M.f7gWkJERoSZOGDsPSdw22lUjosQnMhq',
    'active'
) ON DUPLICATE KEY UPDATE id_user = id_user;
