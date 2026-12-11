<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['account_id'] ?? 0;
    if ($id > 0) {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM accounts WHERE id = ? AND role = 'generator'");
        $stmt->execute([$id]);
    }
}
$redirect = $_SERVER['HTTP_REFERER'] ?? '../superadmin_dashboard.php';
header("Location: $redirect");
exit;
