<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
if (strtolower($_SESSION['role']) !== 'generator') {
    http_response_code(403);
    die("Access Denied. You are not a Reseller.");
}
require __DIR__ . '/index.php';
