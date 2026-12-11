<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
if (strtolower($_SESSION['role']) !== 'admin') {
    http_response_code(403);
    die("Access Denied. You are not a Super Admin.");
}
require __DIR__ . '/index.php';