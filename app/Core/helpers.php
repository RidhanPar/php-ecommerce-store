<?php

/**
 * Global helper functions available in every template.
 *
 * These are plain functions rather than class methods because they are used
 * constantly inside views and short names keep the templates readable.
 */

if (!function_exists('e')) {
    /**
     * Escape a string for safe output in HTML.
     *
     * htmlspecialchars turns characters that mean something in HTML (< > & ")
     * into harmless entities (&lt; &gt; and so on). Without this, a product name
     * containing <script> would run as code in the visitor's browser. That is a
     * cross site scripting (XSS) attack. We escape at the moment of output, so
     * everything printed into a page must go through e().
     */
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('money')) {
    /**
     * Format an amount held in pence as a pounds string, e.g. 1299 -> "£12.99".
     * Storing money as an integer number of pence avoids floating point rounding
     * errors, which is why the database keeps prices in pence.
     */
    function money(int $pence): string
    {
        return '£' . number_format($pence / 100, 2);
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Return a hidden input holding the CSRF token, to drop inside every form
     * that uses POST. The token is read from the session via the Csrf class.
     */
    function csrf_field(): string
    {
        $token = \App\Core\Csrf::token();
        return '<input type="hidden" name="_csrf" value="' . e($token) . '">';
    }
}

if (!function_exists('url')) {
    /**
     * Build a URL that respects the configured base path.
     */
    function url(string $path, string $basePath = ''): string
    {
        return $basePath . '/' . ltrim($path, '/');
    }
}
