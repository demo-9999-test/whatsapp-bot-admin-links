<?php
// ─── API: toggle_feature.php ──────────────────────────────────────────────────
// Allows Super Admin to lock/unlock per-license features (allow_ai_reply, allow_gmap)
// or save the global AI API key (ai_api_key)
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
$db = getDB();

// Ensure columns exist
try { $db->exec("ALTER TABLE licenses ADD COLUMN allow_ai_reply TINYINT(1) NOT NULL DEFAULT 1"); } catch (Exception $e) {}
try { $db->exec("ALTER TABLE licenses ADD COLUMN allow_gmap TINYINT(1) NOT NULL DEFAULT 1"); } catch (Exception $e) {}
try { $db->exec("ALTER TABLE licenses ADD COLUMN allow_official_api TINYINT(1) NOT NULL DEFAULT 0"); } catch (Exception $e) {}

if (isset($data['save_api_keys'])) {
    foreach (['ai_api_key', 'meta_phone_id', 'meta_access_token'] as $k) {
        if (isset($data[$k])) {
            $val = trim((string)$data[$k]);
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([$k, $val]);
        }
    }
    echo json_encode(['success' => true, 'message' => 'API Keys saved successfully!']);
    exit;
}

if (isset($data['ai_api_key'])) {
    $key = trim((string)$data['ai_api_key']);
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('ai_api_key', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute([$key]);
    echo json_encode(['success' => true, 'message' => 'AI API Key saved.']);
    exit;
}

$license_id = intval($data['license_id'] ?? 0);
$feature    = $data['feature'] ?? '';
$enabled    = isset($data['enabled']) ? (int)$data['enabled'] : 0;

if (!$license_id || !in_array($feature, ['allow_ai_reply', 'allow_gmap', 'allow_official_api'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid license ID or feature.']);
    exit;
}

$val = $enabled ? 1 : 0;
$stmt = $db->prepare("UPDATE licenses SET {$feature} = ? WHERE id = ?");
$stmt->execute([$val, $license_id]);

echo json_encode(['success' => true, 'feature' => $feature, 'enabled' => $val]);
