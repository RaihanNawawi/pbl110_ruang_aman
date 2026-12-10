<?php

/**
 * Helper reusable backend RuangAman.
 */

if (!function_exists('escape_html')) {
    /**
     * Mengamankan teks sebelum ditampilkan di HTML (mencegah XSS).
     */
    function escape_html(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}