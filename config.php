<?php
// ─── Environment Detection ──────────────────────────────────────────────────────
// ─── Trusted Proxy & HTTPS Detection ──────────────────────────────────────────
define('TRUSTED_PROXIES', ['127.0.0.1', '::1']);
$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$isTrustedProxy = in_array($remoteAddr, TRUSTED_PROXIES, true);

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    || ($isTrustedProxy && !empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
$protocol = $isHttps ? "https://" : "http://";

// Secure session cookie defaults
if (PHP_SAPI !== 'cli') {
    @ini_set('session.cookie_httponly', '1');
    @ini_set('session.cookie_samesite', 'Lax');
    if ($isHttps) {
        @ini_set('session.cookie_secure', '1');
    }
}
$domain = $_SERVER['SERVER_NAME'] ?? 'localhost';

if ($domain === 'localhost' || $domain === '127.0.0.1' || php_sapi_name() === 'cli' || strpos($domain, 'localhost') !== false) {
    // ─── Localhost Configuration 
    define('DB_HOST', '127.0.0.1');
    define('DB_NAME', 'sandesh_licenses');
    define('DB_USER', 'root');
    define('DB_PASS', 'Konark2025');
    define('SITE_URL', 'http://localhost:8000');
} else {
    // ─── Cloud / Render / Production Configuration (via Environment Variables)
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
    define('DB_NAME', getenv('DB_NAME') ?: 'YOUR_HOSTINGER_DB_NAME');
    define('DB_USER', getenv('DB_USER') ?: 'YOUR_HOSTINGER_DB_USER');
    define('DB_PASS', getenv('DB_PASS') ?: 'YOUR_HOSTINGER_DB_PASSWORD');
    // Dynamically derive the directory path if nestled in a folder
    $dir = dirname($_SERVER['SCRIPT_NAME']);
    $dir = ($dir === '/' || $dir === '\\') ? '' : $dir;
    define('SITE_URL', $protocol . $domain . $dir);
}

// ─── App Settings ─────────────────────────────────────────────────────────────
define('APP_NAME', 'WhatBotPlus');
define('APP_VERSION', '1.0.0');
define('APP_KEY', 'SSP-API-2024-SECURE');   // Must match ModuleConfig.LicenseApiKey in C#
define('SESSION_TIMEOUT', 3600);                 // 1 hour

// ─── Security ─────────────────────────────────────────────────────────────────
define('TRIAL_DAYS', 1);
