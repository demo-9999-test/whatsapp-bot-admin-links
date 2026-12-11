<?php
// ─── API: activate.php ───────────────────────────────────────────────────────
// Called by the platform / app when user submits an activation key
// POST JSON: { action, license_key, machine_id, app_key }
// Returns JSON: { success, message, expiry_date, license_type, status }
// ─────────────────────────────────────────────────────────────────────────────

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST')    { echo json_encode(['success'=>false,'message'=>'Method not allowed']); exit; }

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/config.php';

$body = file_get_contents('php://input');
$data = json_decode($body, true) ?? $_POST;

// ─── Validate API key ─────────────────────────────────────────────────────────
if (!isset($data['app_key']) || $data['app_key'] !== APP_KEY) {
    // Optional app key check (allow web app fallback if missing)
    if (!empty($data['app_key']) && $data['app_key'] !== APP_KEY) {
        echo json_encode(['success' => false, 'message' => 'Invalid API key credentials.']);
        exit;
    }
}

$license_key = strtoupper(trim($data['license_key'] ?? ''));
$machine_id  = trim($data['machine_id'] ?? 'WEB_CLIENT_' . substr(md5($_SERVER['REMOTE_ADDR'] ?? 'web'), 0, 10));
$ip          = $_SERVER['REMOTE_ADDR'] ?? '';
$app_ver     = $data['app_version'] ?? '1.0';

if (empty($license_key)) {
    echo json_encode(['success' => false, 'message' => 'License key is required.']);
    exit;
}

$db = getDB();

// ─── Look up license ──────────────────────────────────────────────────────────
$stmt = $db->prepare("SELECT * FROM licenses WHERE license_key = ? LIMIT 1");
$stmt->execute([$license_key]);
$lic = $stmt->fetch();

if (!$lic) {
    logActivation($db, null, $machine_id, $ip, $app_ver, 'reject', 'Key not found');
    echo json_encode(['success' => false, 'message' => 'Invalid license key. Please check key or contact support.']);
    exit;
}

// ─── Check Admin Approval ─────────────────────────────────────────────────────
if ($lic['approval_status'] === 'pending') {
    logActivation($db, $lic['id'], $machine_id, $ip, $app_ver, 'reject', 'Pending admin approval');
    echo json_encode([
        'success' => false,
        'message' => 'Your activation key is generated and waiting for Admin approval. Please contact Admin.'
    ]);
    exit;
}

if ($lic['approval_status'] === 'rejected' || $lic['status'] === 'rejected') {
    logActivation($db, $lic['id'], $machine_id, $ip, $app_ver, 'reject', 'Key rejected');
    echo json_encode([
        'success' => false,
        'message' => 'This activation key was rejected by Admin. Contact support.'
    ]);
    exit;
}

if ($lic['status'] === 'deactivated') {
    logActivation($db, $lic['id'], $machine_id, $ip, $app_ver, 'reject', 'License deactivated');
    echo json_encode([
        'success' => false,
        'message' => 'This activation key has been deactivated by Admin.'
    ]);
    exit;
}

// ─── Check Expiry (1 Year from Approval/Activation) ──────────────────────────
$expiry = !empty($lic['expiry_date']) ? new DateTime($lic['expiry_date']) : null;
$now    = new DateTime('now');

if ($expiry && $expiry < $now) {
    $db->prepare("UPDATE licenses SET status='expired' WHERE id=?")->execute([$lic['id']]);
    logActivation($db, $lic['id'], $machine_id, $ip, $app_ver, 'reject', 'License expired');
    echo json_encode([
        'success' => false,
        'message' => 'This activation key has expired (1 year validity ended). Please purchase a new key.'
    ]);
    exit;
}

// ─── Check Machine Binding ───────────────────────────────────────────────────
if (!empty($lic['machine_id']) && $lic['machine_id'] !== $machine_id) {
    if ($lic['activation_count'] >= $lic['max_activations']) {
        logActivation($db, $lic['id'], $machine_id, $ip, $app_ver, 'reject', 'Machine mismatch');
        echo json_encode([
            'success' => false,
            'message' => "This key is already registered on another device. Contact support to reset."
        ]);
        exit;
    }
}

// ─── Activate / Update ───────────────────────────────────────────────────────
$isFirstActivation = empty($lic['activated_at']);
$activatedAt = $isFirstActivation ? date('Y-m-d H:i:s') : $lic['activated_at'];

// If expiry_date was not set on approval, set 1 year from now
if (empty($lic['expiry_date'])) {
    $expiryStr = date('Y-m-d H:i:s', strtotime('+1 year'));
} else {
    $expiryStr = $lic['expiry_date'];
}

$db->prepare("UPDATE licenses SET machine_id=?, activated_at=?, expiry_date=?, activation_count=activation_count+1, status='active' WHERE id=?")
   ->execute([$machine_id, $activatedAt, $expiryStr, $lic['id']]);

logActivation($db, $lic['id'], $machine_id, $ip, $app_ver, 'activate', 'Success');

// Calculate days remaining
$expDt = new DateTime($expiryStr);
$daysLeft = max(0, $now->diff($expDt)->days);

echo json_encode([
    'success'       => true,
    'message'       => 'Activation successful! Platform access granted.',
    'status'        => 'Registered Status (Active)',
    'license_key'   => $lic['license_key'],
    'customer_name' => $lic['customer_name'],
    'activated_at'  => $activatedAt,
    'expiry_date'   => $expiryStr,
    'days_left'     => $daysLeft
]);

function logActivation($db, $license_id, $machine_id, $ip, $ver, $action, $msg) {
    if (!$license_id) return;
    $db->prepare("INSERT INTO activation_logs (license_id, machine_id, ip_address, app_version, action, message) VALUES (?,?,?,?,?,?)")
       ->execute([$license_id, $machine_id, $ip, $ver, $action, $msg]);
}
