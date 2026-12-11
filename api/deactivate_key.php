<?php
// ─── API: deactivate_key.php ──────────────────────────────────────────────────
// Allows Admin to deactivate an activation key
// POST JSON: { license_id }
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

$license_id = intval($data['license_id'] ?? 0);

if (!$license_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid license ID.']);
    exit;
}

$db = getDB();
$stmt = $db->prepare("UPDATE licenses SET status = 'deactivated' WHERE id = ?");
$stmt->execute([$license_id]);

echo json_encode([
    'success' => true,
    'message' => 'Activation key has been deactivated.'
]);

