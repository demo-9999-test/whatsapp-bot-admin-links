<?php
require_once __DIR__ . '/includes/auth.php';
$referer = $_SERVER['HTTP_REFERER'] ?? '';
session_destroy();
if (strpos($referer, 'superadmin') !== false) {
    header('Location: ' . SITE_URL . '/superadmin_login.php');
} else {
    header('Location: ' . SITE_URL . '/login.php');
}
exit;
