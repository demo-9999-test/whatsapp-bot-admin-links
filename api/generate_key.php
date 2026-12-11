<?php
// ─── API: generate_key.php ────────────────────────────────────────────────────
// Called by Credentials Generator (or Admin) to create a new activation key
// POST JSON: { customer_name, customer_email, customer_phone, notes }
// ─────────────────────────────────────────────────────────────────────────────

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST')    { echo json_encode(['success'=>false,'message'=>'Method not allowed']); exit; }

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please login.']);
    exit;
}

$user = getCurrentUser();
$body = file_get_contents('php://input');
$data = json_decode($body, true) ?? $_POST;

$customer_name  = trim($data['customer_name'] ?? '');
$customer_email = trim($data['customer_email'] ?? '');
$customer_phone = trim($data['customer_phone'] ?? '');
$notes          = trim($data['notes'] ?? '');

if (empty($customer_name)) {
    echo json_encode(['success' => false, 'message' => 'Customer name is required.']);
    exit;
}

// Generate unique key format: SSP-XXXX-XXXX-XXXX
function generateUniqueKey($db) {
    do {
        $rand = strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
        $key = 'SSP-' . substr($rand, 0, 4) . '-' . substr($rand, 4, 4) . '-' . substr($rand, 8, 4);
        $stmt = $db->prepare("SELECT id FROM licenses WHERE license_key = ?");
        $stmt->execute([$key]);
    } while ($stmt->fetch());
    return $key;
}

$db = getDB();
$license_key = generateUniqueKey($db);

$is_admin = ($user['role'] === 'admin');
// If generator creates it, status is pending admin approval
// If admin creates it, can auto-approve or leave pending
$approval_status = $is_admin ? 'approved' : 'pending';
$status          = $is_admin ? 'approved' : 'pending';
$approved_at     = $is_admin ? date('Y-m-d H:i:s') : null;
$approved_by_id  = $is_admin ? $user['id'] : null;
$plan_months = max(1, min(60, intval($data['plan_months'] ?? 12)));
$business_name = trim((string)($data['business_name'] ?? ''));
$city_state    = trim((string)($data['city_state'] ?? ''));
$api_type      = trim((string)($data['api_type'] ?? 'Unofficial (Web)'));
$auto_reply    = trim((string)($data['auto_reply'] ?? 'Yes'));
$purpose       = trim((string)($data['purpose'] ?? 'Marketing'));

$notesParts = ["Plan: {$plan_months} Month(s)", "API: {$api_type}", "AutoReply: {$auto_reply}", "Purpose: {$purpose}"];
if ($business_name !== '') $notesParts[] = "Biz: {$business_name}";
if ($city_state !== '')    $notesParts[] = "City: {$city_state}";
$notes = implode(' | ', $notesParts);

$expiry_date     = $is_admin ? date('Y-m-d H:i:s', strtotime("+{$plan_months} months")) : null;

$stmt = $db->prepare("INSERT INTO licenses 
    (license_key, customer_name, customer_email, customer_phone, generated_by_id, generated_by_type, approval_status, approved_at, approved_by_id, status, expiry_date, notes) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->execute([
    $license_key,
    $customer_name,
    $customer_email,
    $customer_phone,
    $user['id'],
    $user['role'],
    $approval_status,
    $approved_at,
    $approved_by_id,
    $status,
    $expiry_date,
    $notes
]);

echo json_encode([
    'success'         => true,
    'message'         => $is_admin ? "License key generated and approved for {$plan_months} month(s)!" : 'License key submitted for Admin approval.',
    'license_key'     => $license_key,
    'approval_status' => $approval_status,
    'status'          => $status
]);

