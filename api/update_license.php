<?php
// ─── API: update_license.php ──────────────────────────────────────────────────
// Allows Super Admin to edit customer/plan details for an existing license
// ─────────────────────────────────────────────────────────────────────────────

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST')    { echo json_encode(['success'=>false,'message'=>'Method not allowed']); exit; }

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (!isLoggedIn() || getCurrentUser()['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin access required.']);
    exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true) ?? $_POST;

$license_id     = intval($data['license_id'] ?? 0);
$customer_name  = trim((string)($data['customer_name'] ?? ''));
$customer_phone = trim((string)($data['customer_phone'] ?? ''));
$customer_email = trim((string)($data['customer_email'] ?? ''));
$expiry_date    = trim((string)($data['expiry_date'] ?? ''));
$notes          = trim((string)($data['notes'] ?? ''));

if (!$license_id || $customer_name === '') {
    echo json_encode(['success' => false, 'message' => 'License ID and Customer Name are required.']);
    exit;
}

$db = getDB();
$expiryVal = $expiry_date !== '' ? date('Y-m-d 23:59:59', strtotime($expiry_date)) : null;

$stmt = $db->prepare("UPDATE licenses SET customer_name = ?, customer_phone = ?, customer_email = ?, expiry_date = ?, notes = ? WHERE id = ?");
$stmt->execute([$customer_name, $customer_phone, $customer_email, $expiryVal, $notes, $license_id]);

echo json_encode(['success' => true, 'message' => 'License details updated successfully!']);
