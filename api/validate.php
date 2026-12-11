<?php
// ─── API: validate.php ───────────────────────────────────────────────────────
// Validates a license key periodically or on startup
// POST JSON: { license_key, machine_id, app_key }
// Returns JSON: { valid, message, expiry_date, status, days_left }
// ─────────────────────────────────────────────────────────────────────────────

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once dirname(__DIR__) . '/includes/db.php';

$body = file_get_contents('php://input');
$data = json_decode($body, true) ?? $_POST;

$license_key = strtoupper(trim($data['license_key'] ?? ''));
$machine_id  = trim($data['machine_id'] ?? '');

if (empty($license_key)) {
    echo json_encode(['valid' => false, 'message' => 'License key required.']);
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM licenses WHERE license_key = ? LIMIT 1");
$stmt->execute([$license_key]);
$lic = $stmt->fetch();

if (!$lic) {
    echo json_encode(['valid' => false, 'message' => 'License key not found.']);
    exit;
}

if ($lic['approval_status'] !== 'approved') {
    echo json_encode(['valid' => false, 'message' => 'License key pending Admin approval.']);
    exit;
}

if (in_array($lic['status'], ['deactivated', 'rejected', 'suspended'])) {
    echo json_encode(['valid' => false, 'message' => 'License key is ' . $lic['status'] . '.']);
    exit;
}

$now = new DateTime('now');
$expiry = !empty($lic['expiry_date']) ? new DateTime($lic['expiry_date']) : null;

if ($expiry && $expiry < $now) {
    $db->prepare("UPDATE licenses SET status='expired' WHERE id=?")->execute([$lic['id']]);
    echo json_encode(['valid' => false, 'message' => 'License expired after 1 year.']);
    exit;
}

$daysLeft = $expiry ? max(0, $now->diff($expiry)->days) : 365;

echo json_encode([
    'valid'         => true,
    'status'        => 'Registered Status (Active)',
    'customer_name' => $lic['customer_name'],
    'expiry_date'   => $lic['expiry_date'],
    'days_left'     => $daysLeft
]);
