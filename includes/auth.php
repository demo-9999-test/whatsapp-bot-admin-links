<?php
require_once dirname(__DIR__) . '/config.php';
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

function isLoggedIn()
{
    if (!isset($_SESSION['user_id']))
        return false;
    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
        session_destroy();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

function getCurrentUser()
{
    if (!isLoggedIn())
        return null;
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
        'full_name' => $_SESSION['full_name'] ?? $_SESSION['username'],
        'email' => $_SESSION['email'] ?? ''
    ];
}

function requireLogin()
{
    if (!isLoggedIn()) {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if (strpos($script, 'superadmin') !== false) {
            header('Location: ' . SITE_URL . '/superadmin_login.php');
        } else {
            header('Location: ' . SITE_URL . '/login.php');
        }
        exit;
    }
}

function requireAdmin()
{
    requireLogin();
    if (strtolower($_SESSION['role']) !== 'admin') {
        http_response_code(403);
        die("Access Denied. Admin privileges required.");
    }
}

function requireGenerator()
{
    requireLogin();
    $role = strtolower($_SESSION['role']);
    if ($role !== 'generator' && $role !== 'admin') {
        http_response_code(403);
        die("Access Denied. Credentials Generator privileges required.");
    }
}
