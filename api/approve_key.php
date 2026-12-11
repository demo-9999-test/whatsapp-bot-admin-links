<?php
// ─── API: approve_key.php ─────────────────────────────────────────────────────
// Called by Admin to Approve or Reject a key
// POST JSON: { license_id, action: 'approve' | 'reject' }
// Approving sets key as approved with 1 year expiry from approval date!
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

$admin = getCurrentUser();
$body  = file_get_contents('php://input');
$data  = json_decode($body, true) ?? $_POST;

$license_id = intval($data['license_id'] ?? 0);
$action     = trim($data['action'] ?? '');

if (!$license_id || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM licenses WHERE id = ? LIMIT 1");
$stmt->execute([$license_id]);
$lic = $stmt->fetch();

if (!$lic) {
    echo json_encode(['success' => false, 'message' => 'License key not found.']);
    exit;
}

if ($action === 'approve') {
    // 1-year time period starting from approval date
    $approved_at = date('Y-m-d H:i:s');
    $expiry_date = date('Y-m-d H:i:s', strtotime('+1 year'));

    $update = $db->prepare("UPDATE licenses 
        SET approval_status = 'approved', 
            status = 'approved', 
            approved_at = ?, 
            approved_by_id = ?, 
            expiry_date = ? 
        WHERE id = ?");
    $update->execute([$approved_at, $admin['id'], $expiry_date, $license_id]);

    echo json_encode([
        'success'      => true,
        'message'      => 'License approved successfully for 1 Year (valid until ' . date('d M Y', strtotime($expiry_date)) . ')',
        'expiry_date'  => $expiry_date,
        'approved_at'  => $approved_at
    ]);
} else {
    $update = $db->prepare("UPDATE licenses 
        SET approval_status = 'rejected', 
            status = 'rejected' 
        WHERE id = ?");
    $update->execute([$license_id]);

    echo json_encode([
        'success' => true,
        'message' => 'License key has been rejected.'
    ]);
}

