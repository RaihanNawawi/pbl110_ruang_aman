<?php

/**
 * Helper pemrosesan HTTP Request & Server-Side Validation (PHP Native Procedural)
 * RuangAman — Issue #29 (BE-03)
 *
 * Catatan desain:
 * - Tidak mengubah/memutasi nilai input asli pada $_GET / $_POST sebelum validasi selesai.
 * - Validasi input dipisahkan dari HTML output escaping (htmlspecialchars).
 */

// =============================================================================
// 1. HELPER HTTP REQUEST METHOD
// =============================================================================

/**
 * Mengambil HTTP request method dalam huruf kapital (mis. GET, POST).
 */
function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

/**
 * Memeriksa apakah HTTP request menggunakan metode tertentu.
 */
function is_request_method(string $method): bool
{
    return request_method() === strtoupper(trim($method));
}

/**
 * Memeriksa apakah request saat ini menggunakan metode GET.
 */
function is_get_request(): bool
{
    return is_request_method('GET');
}

/**
 * Memeriksa apakah request saat ini menggunakan metode POST.
 */
function is_post_request(): bool
{
    return is_request_method('POST');
}

// =============================================================================
// 2. HELPER PENGAMBILAN INPUT (GET & POST)
// =============================================================================

/**
 * Memeriksa apakah key dikirim pada $_GET (membedakan tidak dikirim vs dikirim kosong).
 */
function has_get(string $key): bool
{
    return array_key_exists($key, $_GET);
}

/**
 * Memeriksa apakah key dikirim pada $_POST (membedakan tidak dikirim vs dikirim kosong).
 */
function has_post(string $key): bool
{
    return array_key_exists($key, $_POST);
}

/**
 * Mengambil nilai mentah (asli) dari $_GET tanpa memutasi nilai asli.
 */
function get_input(string $key, $default = null)
{
    return has_get($key) ? $_GET[$key] : $default;
}

/**
 * Mengambil nilai mentah (asli) dari $_POST tanpa memutasi nilai asli.
 */
function post_input(string $key, $default = null)
{
    return has_post($key) ? $_POST[$key] : $default;
}

/**
 * Mengambil salinan seluruh input $_GET tanpa mengubah superglobal asli.
 */
function get_all(): array
{
    return $_GET;
}

/**
 * Mengambil salinan seluruh input $_POST tanpa mengubah superglobal asli.
 */
function post_all(): array
{
    return $_POST;
}

/**
 * Membedakan status keberadaan input:
 * - 'missing' : field tidak dikirim sama sekali
 * - 'empty'   : field dikirim tetapi kosong ("" / hanya spasi / array kosong)
 * - 'present' : field dikirim dan memiliki isi
 */
function input_state(array $source, string $key): string
{
    if (!array_key_exists($key, $source)) {
        return 'missing';
    }

    return is_filled($source[$key]) ? 'present' : 'empty';
}

// =============================================================================
// 3. HELPER ATURAN VALIDASI SERVER-SIDE
// =============================================================================

/**
 * Menghitung panjang string dengan aman (mendukung UTF-8 jika mbstring aktif).
 */
function string_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/**
 * Memeriksa apakah nilai terisi (tidak null, bukan string kosong/spasi, bukan array kosong).
 */
function is_filled($value): bool
{
    if ($value === null) {
        return false;
    }

    if (is_string($value)) {
        return trim($value) !== '';
    }

    if (is_array($value)) {
        return count($value) > 0;
    }

    return true;
}

/**
 * Memvalidasi format alamat email menggunakan filter_var().
 */
function is_valid_email($value): bool
{
    if (!is_string($value)) {
        return false;
    }

    return filter_var(trim($value), FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Memvalidasi panjang string (panjang karakter minimum dan/atau maksimum).
 */
function is_valid_length($value, ?int $min = null, ?int $max = null): bool
{
    if (!is_string($value)) {
        return false;
    }

    $length = string_length(trim($value));

    if ($min !== null && $length < $min) {
        return false;
    }

    if ($max !== null && $length > $max) {
        return false;
    }

    return true;
}

/**
 * Memvalidasi apakah nilai merupakan bilangan bulat (integer) yang valid.
 */
function is_valid_int($value, ?int $min = null, ?int $max = null): bool
{
    if (is_bool($value) || is_array($value) || is_object($value)) {
        return false;
    }

    $filtered = filter_var($value, FILTER_VALIDATE_INT);
    if ($filtered === false) {
        return false;
    }

    if ($min !== null && $filtered < $min) {
        return false;
    }

    if ($max !== null && $filtered > $max) {
        return false;
    }

    return true;
}

/**
 * Memvalidasi format tanggal (default: YYYY-MM-DD).
 */
function is_valid_date($value, string $format = 'Y-m-d'): bool
{
    if (!is_string($value)) {
        return false;
    }

    $trimmed = trim($value);
    $date = DateTime::createFromFormat($format, $trimmed);

    return $date !== false && $date->format($format) === $trimmed;
}

/**
 * Memvalidasi apakah nilai termasuk dalam daftar nilai yang diizinkan.
 */
function is_in_list($value, array $allowed): bool
{
    if (!is_string($value) && !is_int($value)) {
        return false;
    }

    $normalized = is_string($value) ? trim($value) : (string) $value;
    $allowedStrings = array_map('strval', $allowed);

    return in_array($normalized, $allowedStrings, true);
}

// =============================================================================
// 4. VALIDATOR TERPUSAT (REUSABLE)
// =============================================================================

/**
 * Memvalidasi array data input berdasarkan daftar aturan per field.
 *
 * Contoh aturan:
 *   $rules = [
 *       'nama'    => ['required', 'min:3', 'max:100'],
 *       'email'   => ['required', 'email', 'max:100'],
 *       'urgensi' => ['required', 'int', 'between:1,5'],
 *       'tanggal' => ['required', 'date'],
 *       'jenis'   => ['required', 'in:anonim,teridentifikasi'],
 *   ];
 *
 * Mengembalikan:
 *   [
 *       'valid'  => bool,
 *       'errors' => array<string, string>,
 *       'data'   => array (nilai input asli tetap utuh),
 *   ]
 */
function validate_request(array $data, array $rules, array $labels = []): array
{
    $errors = [];

    foreach ($rules as $field => $fieldRules) {
        $label = $labels[$field] ?? ucwords(str_replace('_', ' ', $field));
        $ruleList = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;
        $exists = array_key_exists($field, $data);
        $value = $exists ? $data[$field] : null;
        $filled = $exists && is_filled($value);

        foreach ($ruleList as $rule) {
            $parts = explode(':', $rule, 2);
            $ruleName = strtolower(trim($parts[0]));
            $ruleParam = $parts[1] ?? null;

            if ($ruleName === 'required') {
                if (!$filled) {
                    $errors[$field] = "{$label} wajib diisi.";
                    break;
                }
                continue;
            }

            // Jika field opsional (tidak required) dan kosong/tidak dikirim, lewati aturan lanjutan.
            if (!$filled) {
                continue;
            }

            if ($ruleName === 'string') {
                if (!is_string($value)) {
                    $errors[$field] = "{$label} harus berupa teks.";
                    break;
                }
            } elseif ($ruleName === 'email') {
                if (!is_valid_email($value)) {
                    $errors[$field] = "Format {$label} tidak valid.";
                    break;
                }
            } elseif ($ruleName === 'min') {
                $min = (int) $ruleParam;
                if (!is_valid_length($value, $min, null)) {
                    $errors[$field] = "{$label} minimal harus {$min} karakter.";
                    break;
                }
            } elseif ($ruleName === 'max') {
                $max = (int) $ruleParam;
                if (!is_valid_length($value, null, $max)) {
                    $errors[$field] = "{$label} maksimal {$max} karakter.";
                    break;
                }
            } elseif ($ruleName === 'int' || $ruleName === 'integer') {
                if (!is_valid_int($value)) {
                    $errors[$field] = "{$label} harus berupa angka bulat.";
                    break;
                }
            } elseif ($ruleName === 'between') {
                $bounds = explode(',', (string) $ruleParam);
                $minVal = isset($bounds[0]) ? (int) $bounds[0] : null;
                $maxVal = isset($bounds[1]) ? (int) $bounds[1] : null;
                if (!is_valid_int($value, $minVal, $maxVal)) {
                    $errors[$field] = "{$label} harus bernilai antara {$minVal} sampai {$maxVal}.";
                    break;
                }
            } elseif ($ruleName === 'date') {
                $format = ($ruleParam !== null && $ruleParam !== '') ? $ruleParam : 'Y-m-d';
                if (!is_valid_date($value, $format)) {
                    $errors[$field] = "Format {$label} tidak valid (gunakan {$format}).";
                    break;
                }
            } elseif ($ruleName === 'in') {
                $allowed = array_map('trim', explode(',', (string) $ruleParam));
                if (!is_in_list($value, $allowed)) {
                    $errors[$field] = "Pilihan {$label} tidak valid.";
                    break;
                }
            }
        }
    }

    return [
        'valid' => count($errors) === 0,
        'errors' => $errors,
        'data' => $data,
    ];
}

/**
 * Memeriksa apakah suatu field memiliki pesan error validasi.
 */
function validation_has_error(array $errors, string $field): bool
{
    return isset($errors[$field]);
}

/**
 * Mengambil pesan error untuk field tertentu (kosong jika tidak ada error).
 */
function validation_error(array $errors, string $field): string
{
    return $errors[$field] ?? '';
}
