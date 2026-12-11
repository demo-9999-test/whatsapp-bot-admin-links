<?php
// ─── API: sync_numbers.php ───────────────────────────────────────────────────
// Receives extracted phone numbers from platform users
// POST JSON: { license_key, user_name, phone_number (or numbers array), contact_name, source, group_name }
// Saves into extracted_numbers table & posts to Google Sheets Webhook
// ─────────────────────────────────────────────────────────────────────────────

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST')    { echo json_encode(['success'=>false,'message'=>'Method not allowed']); exit; }

require_once dirname(__DIR__) . '/includes/db.php';

$body = file_get_contents('php://input');
$data = json_decode($body, true) ?? $_POST;

$license_key  = trim($data['license_key'] ?? '');
$user_name    = trim($data['user_name'] ?? 'Platform User');
$source       = trim($data['source'] ?? 'Extractor Tool');
$group_name   = trim($data['group_name'] ?? '');

$numbers_input = $data['numbers'] ?? $data['phone_number'] ?? null;

if (empty($numbers_input)) {
    echo json_encode(['success' => false, 'message' => 'No phone numbers provided.']);
    exit;
}

// Support single phone number or array of numbers/contacts
$records = [];
if (is_array($numbers_input)) {
    foreach ($numbers_input as $item) {
        if (is_array($item)) {
            $records[] = [
                'phone' => trim($item['phone_number'] ?? $item['phone'] ?? ''),
                'name'  => trim($item['contact_name'] ?? $item['name'] ?? '')
            ];
        } else {
            $records[] = ['phone' => trim($item), 'name' => ''];
        }
    }
} else {
    $records[] = [
        'phone' => trim($numbers_input),
        'name'  => trim($data['contact_name'] ?? '')
    ];
}

$machine_id   = trim($data['machine_id'] ?? '');

$db = getDB();
$stmt = $db->prepare("INSERT INTO extracted_numbers 
    (license_key, machine_id, user_name, phone_number, contact_name, source, group_name, extracted_at) 
    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");

$saved_count = 0;
$inserted_data = [];

foreach ($records as $rec) {
    if (!empty($rec['phone'])) {
        $stmt->execute([
            $license_key,
            $machine_id,
            $user_name,
            $rec['phone'],
            $rec['name'],
            $source,
            $group_name
        ]);
        $saved_count++;
        $inserted_data[] = [
            'license_key' => $license_key,
            'machine_id'  => $machine_id,
            'user_name'   => $user_name,
            'phone'       => $rec['phone'],
            'name'        => $rec['name'],
            'source'      => $source,
            'group'       => $group_name,
            'timestamp'   => date('Y-m-d H:i:s')
        ];
    }
}

// ─── Forward to Google Sheets Webhook if configured ─────────────────────────
$sheets_synced = false;
$setting_stmt = $db->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'google_sheets_webhook_url' LIMIT 1");
$setting_stmt->execute();
$sheet_setting = $setting_stmt->fetch();
$webhook_url = trim($sheet_setting['setting_value'] ?? '');

if (!empty($webhook_url) && filter_var($webhook_url, FILTER_VALIDATE_URL)) {
    $payload = json_encode([
        'event'     => 'extracted_numbers',
        'count'     => $saved_count,
        'records'   => $inserted_data,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

    $ch = curl_init($webhook_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        $sheets_synced = true;
    }
}

echo json_encode([
    'success'       => true,
    'message'       => "$saved_count extracted number(s) logged to Admin database.",
    'saved_count'   => $saved_count,
    'sheets_synced' => $sheets_synced
]);

