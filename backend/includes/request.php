
<?php

/**
 * Mengambil HTTP request method.
 */
function request_method()
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

/**
 * Memeriksa apakah request menggunakan method tertentu.
 */
function is_request_method($method)
{
    return request_method() === strtoupper($method);
}

/**
 * Mengambil data dari GET atau POST.
 * Nilai asli tidak diubah sebelum validasi.
 */
function request_input($key, $method = 'POST', $default = null)
{
    $method = strtoupper($method);

    if ($method === 'GET') {
        $source = $_GET;
    } elseif ($method === 'POST') {
        $source = $_POST;
    } else {
        return $default;
    }

    return array_key_exists($key, $source)
        ? $source[$key]
        : $default;
}

/**
 * Memeriksa apakah sebuah input dikirim.
 */
function has_request_input($key, $method = 'POST')
{
    $method = strtoupper($method);

    if ($method === 'GET') {
        return array_key_exists($key, $_GET);
    }

    if ($method === 'POST') {
        return array_key_exists($key, $_POST);
    }

    return false;
}

/**
 * Menghitung panjang string.
 */
function request_string_length($value)
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}

/**
 * Validasi input berdasarkan aturan.
 *
 * Aturan:
 * required, email, min, max, type
 */
function validate_request($data, $rules)
{
    $errors = [];
    $validated = [];

    foreach ($rules as $field => $fieldRules) {

        $value = $data[$field] ?? null;
        $fieldErrors = [];

        $isPresent = array_key_exists($field, $data);

        $isEmpty = !$isPresent
            || $value === null
            || (is_string($value) && trim($value) === '');

        // Required validation
        if (in_array('required', $fieldRules, true) && $isEmpty) {
            $fieldErrors[] = "Field {$field} wajib diisi.";
        }

        // Jangan lanjutkan validasi format
        // jika input wajib tidak tersedia.
        if ($isEmpty) {
            if (!empty($fieldErrors)) {
                $errors[$field] = $fieldErrors;
            }
            continue;
        }

        // Pastikan nilai berupa string atau angka
        if (!is_string($value) && !is_numeric($value)) {
            $fieldErrors[] = "Field {$field} harus berupa teks.";
        } else {

            $stringValue = (string) $value;
            $length = request_string_length($stringValue);

            // Email validation
            if (in_array('email', $fieldRules, true)) {
                if (!filter_var($stringValue, FILTER_VALIDATE_EMAIL)) {
                    $fieldErrors[] = "Format email tidak valid.";
                }
            }

            // Minimum length
            if (isset($fieldRules['min']) &&
                $length < $fieldRules['min']) {
                $fieldErrors[] =
                    "Field {$field} minimal {$fieldRules['min']} karakter.";
            }

            // Maximum length
            if (isset($fieldRules['max']) &&
                $length > $fieldRules['max']) {
                $fieldErrors[] =
                    "Field {$field} maksimal {$fieldRules['max']} karakter.";
            }
        }

        if (!empty($fieldErrors)) {
            $errors[$field] = $fieldErrors;
        } else {
            $validated[$field] = $value;
        }
    }

    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'validated' => $validated
    ];
}
