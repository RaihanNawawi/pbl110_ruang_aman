<?php

/**
 * Handler manajemen kontak darurat (Admin create/update/delete).
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/report_tracking.php';

function contact_mgmt_redirect(string $page, array $extraParams = []): void
{
    if ($page === 'manajemen-konten' && !isset($extraParams['tab'])) {
        $extraParams['tab'] = 'contacts';
    }
    $basePath = tracking_project_base_path();
    $params = array_merge(['page' => $page], $extraParams);
    header('Location: ' . $basePath . '/index.php?' . http_build_query($params), true, 302);
    exit;
}

function contact_mgmt_handle_request(): void
{
    if (!is_post_request()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 Method Not Allowed');
    }

    start_session();
    csrf_require_valid_request();
    require_role('Admin', tracking_project_base_path() . '/index.php?page=login-admin');

    $action = is_string($_POST['action'] ?? null) ? trim($_POST['action']) : '';
    if ($action === 'create_contact') {
        contact_mgmt_save(false);
        return;
    }
    if ($action === 'update_contact') {
        contact_mgmt_save(true);
        return;
    }
    if ($action === 'delete_contact') {
        contact_mgmt_delete();
        return;
    }

    http_response_code(400);
    exit('400 Bad Request: Aksi tidak valid.');
}

function contact_mgmt_normalize_operational_hours(array $input): array
{
    $mode = is_string($input['hours_mode'] ?? null) ? trim($input['hours_mode']) : '';
    if ($mode === 'none') {
        return ['value' => null, 'errors' => []];
    }
    if ($mode === '24h') {
        return ['value' => '24 jam', 'errors' => []];
    }
    if ($mode === 'custom') {
        $customHours = $input['hours_custom'] ?? null;
        if (!is_string($customHours)) {
            return [
                'value' => null,
                'errors' => ['hours_custom' => 'Keterangan jam operasional harus berupa teks.'],
            ];
        }
        $customHours = trim($customHours);
        return ['value' => $customHours !== '' ? $customHours : null, 'errors' => []];
    }
    if ($mode !== 'range') {
        return [
            'value' => null,
            'errors' => ['hours_mode' => 'Format jam operasional tidak valid.'],
        ];
    }

    $start = $input['hours_start'] ?? null;
    $end = $input['hours_end'] ?? null;
    $timePattern = '/\A(?:[01]\d|2[0-3]):[0-5]\d\z/';
    if (!is_string($start) || preg_match($timePattern, $start) !== 1) {
        return ['value' => null, 'errors' => ['hours_start' => 'Pilih jam buka dengan format waktu yang valid.']];
    }
    if (!is_string($end) || preg_match($timePattern, $end) !== 1) {
        return ['value' => null, 'errors' => ['hours_end' => 'Pilih jam tutup dengan format waktu yang valid.']];
    }
    if ($start === $end) {
        return [
            'value' => null,
            'errors' => ['hours_end' => 'Jam buka dan tutup tidak boleh sama. Untuk layanan sepanjang hari, pilih opsi 24 jam.'],
        ];
    }

    return ['value' => $start . '-' . $end, 'errors' => []];
}

function contact_mgmt_save(bool $isUpdate): void
{
    $input = post_all();
    $rawId = $input['id_contact'] ?? null;
    if ($isUpdate && !is_valid_int($rawId, 1)) {
        $_SESSION['contact_mgmt_error'] = 'ID kontak tidak valid.';
        contact_mgmt_redirect('manajemen-konten');
    }
    $contactId = $isUpdate ? (int) $rawId : null;

    $validation = validate_request(
        $input,
        [
            'service_name' => ['required', 'string', 'min:1', 'max:150'],
            'description' => ['string', 'max:5000'],
            'location_address' => ['string', 'max:255'],
            'hours_mode' => ['required', 'in:none,range,24h,custom'],
            'hours_start' => ['string', 'max:5'],
            'hours_end' => ['string', 'max:5'],
            'hours_custom' => ['string', 'max:100'],
            'phone_number' => ['required', 'string', 'min:1', 'max:50'],
            'email' => ['email', 'max:100'],
            'is_active' => ['required', 'in:0,1'],
        ],
        [
            'service_name' => 'Nama layanan',
            'description' => 'Deskripsi',
            'location_address' => 'Alamat',
            'hours_mode' => 'Format jam operasional',
            'hours_start' => 'Jam buka',
            'hours_end' => 'Jam tutup',
            'hours_custom' => 'Keterangan jam operasional',
            'phone_number' => 'Nomor telepon',
            'email' => 'Email',
            'is_active' => 'Status kontak',
        ]
    );

    $hoursResult = contact_mgmt_normalize_operational_hours($input);
    foreach ($hoursResult['errors'] as $field => $message) {
        if (!isset($validation['errors'][$field])) {
            $validation['errors'][$field] = $message;
        }
    }
    $validation['valid'] = count($validation['errors']) === 0;

    $old = [];
    foreach (['service_name', 'description', 'location_address', 'phone_number', 'email'] as $field) {
        $old[$field] = is_string($input[$field] ?? null) ? trim($input[$field]) : '';
    }
    foreach (['hours_mode', 'hours_start', 'hours_end', 'hours_custom'] as $field) {
        $old[$field] = is_string($input[$field] ?? null) ? trim($input[$field]) : '';
    }
    $old['is_active'] = is_string($input['is_active'] ?? null) ? $input['is_active'] : '1';
    $formParams = $isUpdate ? ['id' => $contactId] : [];

    if (!$validation['valid']) {
        $_SESSION['contact_mgmt_errors'] = $validation['errors'];
        $_SESSION['contact_mgmt_old'] = $old;
        contact_mgmt_redirect('form-kontak-darurat', $formParams);
    }

    try {
        $pdo = getDBConnection();

        if ($isUpdate) {
            $contactCheck = $pdo->prepare('SELECT 1 FROM emergency_contacts WHERE id_contact = :id_contact LIMIT 1');
            $contactCheck->execute(['id_contact' => $contactId]);
            if ($contactCheck->fetchColumn() === false) {
                $_SESSION['contact_mgmt_error'] = 'Kontak layanan tidak ditemukan.';
                contact_mgmt_redirect('manajemen-konten');
            }
        }

        $values = [
            'service_name' => $old['service_name'],
            'description' => $old['description'] !== '' ? $old['description'] : null,
            'location_address' => $old['location_address'] !== '' ? $old['location_address'] : null,
            'operational_hours' => $hoursResult['value'],
            'phone_number' => $old['phone_number'],
            'email' => $old['email'] !== '' ? $old['email'] : null,
            'is_active' => (int) $old['is_active'],
        ];

        if ($isUpdate) {
            $stmt = $pdo->prepare(
                'UPDATE emergency_contacts
                 SET service_name = :service_name,
                     description = :description,
                     location_address = :location_address,
                     operational_hours = :operational_hours,
                     phone_number = :phone_number,
                     email = :email,
                     is_active = :is_active
                 WHERE id_contact = :id_contact'
            );
            $stmt->execute($values + ['id_contact' => $contactId]);
            $_SESSION['contact_mgmt_success'] = 'Kontak layanan berhasil diperbarui.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO emergency_contacts
                    (service_name, description, location_address, operational_hours, phone_number, email, is_active)
                 VALUES
                    (:service_name, :description, :location_address, :operational_hours, :phone_number, :email, :is_active)'
            );
            $stmt->execute($values);
            $_SESSION['contact_mgmt_success'] = 'Kontak layanan berhasil ditambahkan.';
        }

        unset($_SESSION['contact_mgmt_errors'], $_SESSION['contact_mgmt_old']);
        contact_mgmt_redirect('manajemen-konten');
    } catch (Throwable $exception) {
        error_log(($isUpdate ? 'Update' : 'Create') . ' emergency contact failed: ' . $exception->getMessage());
        $_SESSION['contact_mgmt_errors'] = ['_general' => 'Gagal menyimpan kontak layanan. Silakan coba lagi.'];
        $_SESSION['contact_mgmt_old'] = $old;
        contact_mgmt_redirect('form-kontak-darurat', $formParams);
    }
}

function contact_mgmt_delete(): void
{
    $rawId = post_input('id_contact');
    if (!is_valid_int($rawId, 1)) {
        $_SESSION['contact_mgmt_error'] = 'ID kontak tidak valid.';
        contact_mgmt_redirect('manajemen-konten');
    }
    $contactId = (int) $rawId;

    try {
        $pdo = getDBConnection();
        $contactCheck = $pdo->prepare('SELECT 1 FROM emergency_contacts WHERE id_contact = :id_contact LIMIT 1');
        $contactCheck->execute(['id_contact' => $contactId]);
        if ($contactCheck->fetchColumn() === false) {
            $_SESSION['contact_mgmt_error'] = 'Kontak layanan tidak ditemukan.';
            contact_mgmt_redirect('manajemen-konten');
        }

        $deleteStmt = $pdo->prepare('DELETE FROM emergency_contacts WHERE id_contact = :id_contact');
        $deleteStmt->execute(['id_contact' => $contactId]);
        $_SESSION['contact_mgmt_success'] = 'Kontak layanan berhasil dihapus.';
    } catch (Throwable $exception) {
        error_log('Delete emergency contact failed: ' . $exception->getMessage());
        $_SESSION['contact_mgmt_error'] = 'Gagal menghapus kontak layanan. Silakan coba lagi.';
    }

    contact_mgmt_redirect('manajemen-konten');
}

$executedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);
if (
    PHP_SAPI !== 'cli'
    && $executedScript !== false
    && $currentFile !== false
    && strcasecmp($executedScript, $currentFile) === 0
) {
    contact_mgmt_handle_request();
}
