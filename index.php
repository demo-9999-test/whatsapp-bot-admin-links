<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
requireLogin();

$currentUser = getCurrentUser();
$isAdmin = (strtolower($currentUser['role']) === 'admin');
$db = getDB();

$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_webhook'])) {
        requireAdmin();
        $webhook = trim($_POST['google_sheets_webhook_url'] ?? '');
        $db->prepare("DELETE FROM system_settings WHERE setting_key = 'google_sheets_webhook_url'")->execute();
        if (!empty($webhook)) {
            $stmt = $db->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('google_sheets_webhook_url', ?)");
            $stmt->execute([$webhook]);
        }
        $msg = "Google Sheets Webhook URL saved successfully!";
        echo "<script>window.location.hash = 'settingsTab';</script>";
    } elseif (isset($_POST['delete_generator'])) {
        requireAdmin();
        $id = $_POST['generator_id'] ?? 0;
        $stmt = $db->prepare("DELETE FROM accounts WHERE id = ? AND role = 'generator'");
        $stmt->execute([$id]);
        $msg = "Generator account deleted.";
    } elseif (isset($_POST['create_generator'])) {
        requireAdmin();
        $gen_user = trim($_POST['username'] ?? '');
        $gen_pass = trim($_POST['password'] ?? '');
        $gen_name = trim($_POST['full_name'] ?? '');
        $gen_email = trim($_POST['email'] ?? '');
        $gen_expiry = trim($_POST['expiry_date'] ?? '');

        if (!empty($gen_user) && !empty($gen_pass)) {
            $hash = hash('sha256', $gen_pass);
            $expirySql = !empty($gen_expiry) ? $gen_expiry . ' 23:59:59' : null;
            try {
                $stmt = $db->prepare("INSERT INTO accounts (username, password_hash, role, full_name, email, expiry_date) VALUES (?, ?, 'generator', ?, ?, ?)");
                $stmt->execute([$gen_user, $hash, $gen_name, $gen_email, $expirySql]);
                $msg = "New Credentials Generator account created: $gen_user";
            } catch (Exception $e) {
                $msg = "Error creating account: " . $e->getMessage();
                $msgType = "danger";
            }
        }
    }
}

if ($isAdmin) {
    $pending_count = $db->query("SELECT COUNT(*) FROM licenses WHERE approval_status = 'pending'")->fetchColumn();
    $active_count = $db->query("SELECT COUNT(*) FROM licenses WHERE status = 'active'")->fetchColumn();
    $total_keys = $db->query("SELECT COUNT(*) FROM licenses")->fetchColumn();
    $numbers_count = $db->query("SELECT COUNT(*) FROM extracted_numbers")->fetchColumn();
    $pending_keys = $db->query("SELECT l.*, a.username as generator_username FROM licenses l LEFT JOIN accounts a ON l.generated_by_id = a.id WHERE l.approval_status = 'pending' ORDER BY l.id DESC")->fetchAll();
    $all_licenses = $db->query("SELECT l.*, a.username as generator_username FROM licenses l LEFT JOIN accounts a ON l.generated_by_id = a.id ORDER BY l.id DESC")->fetchAll();
    $extracted_nums = $db->query("SELECT * FROM extracted_numbers ORDER BY id DESC LIMIT 100")->fetchAll();
    $generators = $db->query("SELECT * FROM accounts WHERE role = 'generator' ORDER BY id DESC")->fetchAll();
    $webhook_url = $db->query("SELECT setting_value FROM system_settings WHERE setting_key = 'google_sheets_webhook_url'")->fetchColumn() ?: '';
} else {
    $my_id = $currentUser['id'];
    $my_keys = $db->prepare("SELECT * FROM licenses WHERE generated_by_id = ? ORDER BY id DESC");
    $my_keys->execute([$my_id]);
    $my_licenses = $my_keys->fetchAll();
    $my_pending = count(array_filter($my_licenses, fn($l) => $l['approval_status'] === 'pending'));
    $my_approved = count(array_filter($my_licenses, fn($l) => $l['approval_status'] === 'approved' || $l['status'] === 'active'));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isAdmin ? 'Super Admin Portal' : 'Reseller Admin Portal' ?> â€” WhatBotPlus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f3f6fc;
            color: #0f172a;
            font-family: 'Inter', 'Segoe UI', sans-serif;
        }

        .navbar-dark-custom {
            <?php if ($isAdmin): ?>
                background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
                box-shadow: 0 4px 14px rgba(79, 70, 229, 0.25);
            <?php else: ?>
                background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 100%);
                box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
            <?php endif; ?>
        }

        .card-custom, .card-custom .text-white {
            color: #0f172a !important;
        }

        .card-custom {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
        }

        .table-custom, .table-dark {
            --bs-table-bg: #ffffff;
            --bs-table-color: #1e293b;
            --bs-table-border-color: #e2e8f0;
            --bs-table-hover-bg: #f8fafc;
            color: #1e293b !important;
        }

        .table-custom th, .table-dark th {
            background: #f8fafc !important;
            color: #64748b !important;
            border-color: #e2e8f0 !important;
            font-size: 0.75rem;
            letter-spacing: 0.04em;
        }

        .table-custom td, .table-dark td {
            border-color: #f1f5f9 !important;
        }

        .form-control.bg-dark, .form-select.bg-dark {
            background-color: #f8fafc !important;
            color: #0f172a !important;
            border-color: #cbd5e1 !important;
        }

        .nav-tabs .nav-link {
            color: #475569 !important;
            background: #ffffff !important;
            border-color: #e2e8f0 !important;
            margin-right: 6px;
            border-radius: 10px 10px 0 0;
        }

        .nav-tabs .nav-link.active {
            color: #4f46e5 !important;
            font-weight: 600;
            border-bottom-color: #ffffff !important;
        }
            vertical-align: middle;
        }

        .badge-pending {
            background: #d97706;
            color: #fff;
        }

        .badge-approved {
            background: #059669;
            color: #fff;
        }

        .badge-active {
            background: #2563eb;
            color: #fff;
        }

        .badge-expired {
            background: #dc2626;
            color: #fff;
        }

        .badge-rejected {
            background: #4b5563;
            color: #fff;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-dark-custom px-4 py-3">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold text-light">
                <i class="bi bi-shield-lock-fill me-2"></i>WhatBotPlus
            </span>
            <div class="d-flex align-items-center gap-3">
                <?php if ($isAdmin): ?>
                    <span class="badge bg-warning text-dark px-3 py-2 fw-bold shadow-sm">Role: SUPER ADMIN</span>
                <?php else: ?>
                    <span class="badge bg-primary px-3 py-2">Role: ADMIN (RESELLER)</span>
                <?php endif; ?>
                <span class="text-light small">Welcome,
                    <strong><?= htmlspecialchars($currentUser['full_name']) ?></strong></span>
                <a href="logout.php" class="btn btn-danger btn-sm fw-bold"><i class="bi bi-box-arrow-right me-1"></i>
                    Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        <?php if ($msg): ?>
            <div class="alert alert-<?= $msgType ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <!-- ADMIN DASHBOARD -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card-custom p-3">
                        <div class="text-secondary small fw-semibold">PENDING APPROVALS</div>
                        <div class="h2 fw-bold text-warning mt-2 mb-0"><?= $pending_count ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card-custom p-3">
                        <div class="text-secondary small fw-semibold">ACTIVE LICENSES (1-YR)</div>
                        <div class="h2 fw-bold text-success mt-2 mb-0"><?= $active_count ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card-custom p-3">
                        <div class="text-secondary small fw-semibold">TOTAL KEYS GENERATED</div>
                        <div class="h2 fw-bold text-primary mt-2 mb-0"><?= $total_keys ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card-custom p-3">
                        <div class="text-secondary small fw-semibold">EXTRACTED NUMBERS HUB</div>
                        <div class="h2 fw-bold text-info mt-2 mb-0"><?= $numbers_count ?></div>
                    </div>
                </div>
            </div>

            <?php if ($pending_count > 0): ?>
                <div class="card-custom p-4 mb-4 border-warning">
                    <h5 class="fw-bold text-warning mb-3"><i class="bi bi-exclamation-diamond me-2"></i>Pending Key Approval
                        Requests</h5>
                    <div class="table-responsive">
                        <table class="table table-custom table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>KEY</th>
                                    <th>CUSTOMER</th>
                                    <th>GENERATED BY</th>
                                    <th>CREATED AT</th>
                                    <th>ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_keys as $pkey): ?>
                                    <tr>
                                        <td class="font-monospace text-primary fw-bold">
                                            <?= htmlspecialchars($pkey['license_key']) ?>
                                        </td>
                                        <td><strong><?= htmlspecialchars($pkey['customer_name']) ?></strong><br><small
                                                class="text-secondary"><?= htmlspecialchars($pkey['customer_phone']) ?></small></td>
                                        <td><span
                                                class="badge bg-secondary"><?= htmlspecialchars($pkey['generator_username'] ?? 'Admin') ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($pkey['created_at']) ?></td>
                                        <td>
                                            <button onclick="approveKey(<?= $pkey['id'] ?>)" class="btn btn-success btn-sm me-1"><i
                                                    class="bi bi-check-circle me-1"></i> Approve</button>
                                            <button onclick="rejectKey(<?= $pkey['id'] ?>)" class="btn btn-outline-danger btn-sm"><i
                                                    class="bi bi-x-circle me-1"></i> Reject</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <ul class="nav nav-tabs border-secondary mb-4" id="adminTabs">
                <li class="nav-item"><button class="nav-link active bg-transparent text-white border-secondary"
                        data-bs-toggle="tab" data-bs-target="#licensesTab"><i class="bi bi-key-fill me-1"></i> All
                        Licenses</button></li>
                <li class="nav-item"><button class="nav-link bg-transparent text-white border-secondary"
                        data-bs-toggle="tab" data-bs-target="#extractedTab"><i class="bi bi-telephone-fill me-1"></i>
                        Extracted Numbers</button></li>
                <li class="nav-item"><button class="nav-link bg-transparent text-white border-secondary"
                        data-bs-toggle="tab" data-bs-target="#generatorsTab"><i class="bi bi-people-fill me-1"></i> Manage
                        Resellers</button></li>
                <li class="nav-item"><button class="nav-link bg-transparent text-white border-secondary"
                        data-bs-toggle="tab" data-bs-target="#settingsTab"><i class="bi bi-gear-fill me-1"></i>
                        Settings</button></li>
                <li class="nav-item"><button class="nav-link bg-transparent text-white border-secondary"
                        data-bs-toggle="tab" data-bs-target="#logsTab"><i class="bi bi-shield-exclamation me-1 text-warning"></i>
                        Security Logs</button></li>
            </ul>

            <div class="tab-content" id="adminTabContent">
                <div class="tab-pane fade show active" id="licensesTab">
                    <div class="card-custom p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">Activation Keys Registry</h5>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <input type="text" id="licenseSearch" onkeyup="filterLicenses()" class="form-control form-control-sm" style="width: 240px;" placeholder="Search name, phone, key, reseller...">
                                <button class="btn btn-success btn-sm" onclick="exportCSV('licensesTable', 'licenses_customers.csv')"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</button>
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#createKeyModal"><i class="bi bi-plus-lg me-1"></i> Generate Key</button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table id="licensesTable" class="table table-custom table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>LICENSE KEY</th>
                                        <th>CUSTOMER</th>
                                        <th>PHONE</th>
                                        <th>EMAIL</th>
                                        <th>PLAN & DETAILS</th>
                                        <th>REQUESTED BY</th>
                                        <th>APPROVAL STATUS</th>
                                        <th>PLATFORM STATUS</th>
                                        <th>EXPIRY</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($all_licenses as $lic): ?>
                                        <tr>
                                            <td class="font-monospace text-info fw-bold text-nowrap">
                                                <?= htmlspecialchars($lic['license_key']) ?>
                                            </td>
                                            <td><strong><?= htmlspecialchars($lic['customer_name']) ?></strong></td>
                                            <td class="small"><?= htmlspecialchars($lic['customer_phone'] ?? '—') ?></td>
                                            <td class="small"><?= htmlspecialchars($lic['customer_email'] ?? '—') ?></td>
                                            <td class="small text-secondary"><?= htmlspecialchars($lic['notes'] ?? '—') ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars(!empty($lic['generator_username']) ? $lic['generator_username'] : 'Super Admin') ?></span></td>
                                            <td><span
                                                    class="badge badge-<?= strtolower($lic['approval_status']) ?>"><?= strtoupper($lic['approval_status']) ?></span>
                                            </td>
                                            <td><span
                                                    class="badge badge-<?= strtolower($lic['status']) ?>"><?= strtoupper($lic['status']) ?></span>
                                            </td>
                                            <td class="text-nowrap"><?= $lic['expiry_date'] ? date('d M Y', strtotime($lic['expiry_date'])) : '—' ?>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-1 flex-nowrap">
                                                <?php
                                                    $aiOn = !isset($lic['allow_ai_reply']) || (int)$lic['allow_ai_reply'] === 1;
                                                    $gmapOn = !isset($lic['allow_gmap']) || (int)$lic['allow_gmap'] === 1;
                                                    $apiOn = isset($lic['allow_official_api']) && (int)$lic['allow_official_api'] === 1;
                                                ?>
                                                <button onclick="toggleFeature(<?= $lic['id'] ?>, 'allow_ai_reply', <?= $aiOn ? 0 : 1 ?>)"
                                                    class="btn btn-sm py-0 px-2 <?= $aiOn ? 'btn-success' : 'btn-outline-secondary' ?>" title="Toggle AI Auto-Reply">
                                                    AI <?= $aiOn ? 'ON' : 'OFF' ?>
                                                </button>
                                                <button onclick="toggleFeature(<?= $lic['id'] ?>, 'allow_gmap', <?= $gmapOn ? 0 : 1 ?>)"
                                                    class="btn btn-sm py-0 px-2 <?= $gmapOn ? 'btn-info text-dark' : 'btn-outline-secondary' ?>" title="Toggle Google Maps Extractor">
                                                    Maps <?= $gmapOn ? 'ON' : 'OFF' ?>
                                                </button>
                                                <button onclick="toggleFeature(<?= $lic['id'] ?>, 'allow_official_api', <?= $apiOn ? 0 : 1 ?>)"
                                                    class="btn btn-sm py-0 px-2 <?= $apiOn ? 'btn-warning text-dark' : 'btn-outline-secondary' ?>" title="Toggle Official Meta WhatsApp API">
                                                    API <?= $apiOn ? 'ON' : 'OFF' ?>
                                                </button>
                                                <button onclick='openEditModal(<?= (int)$lic["id"] ?>, <?= json_encode($lic["customer_name"] ?? "") ?>, <?= json_encode($lic["customer_phone"] ?? "") ?>, <?= json_encode($lic["customer_email"] ?? "") ?>, <?= json_encode($lic["expiry_date"] ? date("Y-m-d", strtotime($lic["expiry_date"])) : "") ?>, <?= json_encode($lic["notes"] ?? "") ?>)'
                                                    class="btn btn-outline-primary btn-sm py-0 px-2" title="Edit Details"><i class="bi bi-pencil"></i></button>
                                                <?php if ($lic['status'] === 'active' || $lic['status'] === 'approved'): ?>
                                                    <button onclick="deactivateKey(<?= $lic['id'] ?>)"
                                                        class="btn btn-outline-warning btn-sm py-0 px-2" title="Revoke License"><i
                                                            class="bi bi-slash-circle"></i></button>
                                                <?php endif; ?>
                                                <form method="POST" action="api/delete_license.php" style="display:inline;"
                                                    onsubmit="return confirm('Critically delete this user software license?');">
                                                    <input type="hidden" name="license_id" value="<?= $lic['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Delete User"><i
                                                            class="bi bi-trash"></i></button>
                                                </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="extractedTab">
                    <div class="card-custom p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-1"><i class="bi bi-database-down me-2 text-info"></i>Extracted Numbers Hub
                            </h5>
                            <button onclick="exportCSV()" class="btn btn-outline-success btn-sm"><i
                                    class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-custom table-hover align-middle" id="numbersTable">
                                <thead>
                                    <tr>
                                        <th>PHONE</th>
                                        <th>NAME</th>
                                        <th>GROUP NAME</th>
                                        <th>MACHINE ID</th>
                                        <th>EXTRACTED BY</th>
                                        <th>DATE & TIME</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($extracted_nums as $num): ?>
                                        <tr>
                                            <td class="fw-bold text-success font-monospace">
                                                <?= htmlspecialchars($num['phone_number']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($num['contact_name'] ?: '—') ?></td>
                                            <td><span class="badge bg-primary"><?= htmlspecialchars($num['group_name'] ?: 'WhatsApp Group') ?></span></td>
                                            <td class="small font-monospace text-warning"><?= htmlspecialchars($num['machine_id'] ?? '—') ?></td>
                                            <td><span
                                                    class="badge bg-dark border border-secondary"><?= htmlspecialchars($num['user_name']) ?></span>
                                            </td>
                                            <td class="small text-secondary"><?= htmlspecialchars($num['extracted_at']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="generatorsTab">
                    <div class="card-custom p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">Reseller Accounts</h5>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                data-bs-target="#createGenModal"><i class="bi bi-person-plus-fill me-1"></i> Add
                                Account</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-custom align-middle">
                                <thead>
                                    <tr>
                                        <th>USERNAME</th>
                                        <th>FULL NAME</th>
                                        <th>STATUS</th>
                                        <th>EXPIRES AT</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($generators as $gen): ?>
                                        <tr>
                                            <td class="fw-bold text-primary"><?= htmlspecialchars($gen['username']) ?></td>
                                            <td><?= htmlspecialchars($gen['full_name']) ?></td>
                                            <td>
                                                <?php if ($gen['expiry_date'] && strtotime($gen['expiry_date']) < time()): ?>
                                                    <span class="badge bg-danger">EXPIRED</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">ACTIVE</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $gen['expiry_date'] ? date('d M Y', strtotime($gen['expiry_date'])) : 'Never' ?>
                                            </td>
                                            <td>
                                                <form method="POST" action="api/delete_account.php" style="display:inline;"
                                                    onsubmit="return confirm('Are you sure you want to delete this reseller?');">
                                                    <input type="hidden" name="account_id" value="<?= $gen['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i
                                                            class="bi bi-trash"></i> Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="logsTab">
                    <div class="card-custom p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-shield-exclamation me-2 text-warning"></i>Security & Activation Logs (Suspicious Activity Monitor)</h5>
                            <div class="d-flex gap-2 align-items-center"><button class="btn btn-success btn-sm" onclick="exportCSV('logsTable', 'security_logs.csv')"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</button><span class="badge bg-secondary">Latest 100 Events</span></div>
                        </div>
                        <div class="table-responsive">
                            <table id="logsTable" class="table table-dark table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>DATE & TIME</th>
                                        <th>LICENSE KEY</th>
                                        <th>MACHINE ID</th>
                                        <th>IP ADDRESS</th>
                                        <th>ACTION</th>
                                        <th>DETAILS / REASON</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    try {
                                        $logStmt = $db->query("SELECT a.*, l.license_key FROM activation_logs a LEFT JOIN licenses l ON a.license_id = l.id ORDER BY a.activated_at DESC LIMIT 100");
                                        $logs = $logStmt->fetchAll();
                                        if (empty($logs)) {
                                            echo '<tr><td colspan="6" class="text-center text-secondary py-4">No activation or security events recorded yet.</td></tr>';
                                        } else {
                                            foreach ($logs as $lg) {
                                                $isSuspicious = (strtolower($lg['action'] ?? '') === 'reject');
                                                $badge = $isSuspicious ? '<span class="badge bg-danger">SUSPICIOUS / REJECTED</span>' : '<span class="badge bg-success">' . htmlspecialchars(strtoupper($lg['action'] ?? 'OK')) . '</span>';
                                                echo '<tr>';
                                                echo '<td class="small text-secondary">' . htmlspecialchars($lg['activated_at'] ?? '') . '</td>';
                                                echo '<td><code>' . htmlspecialchars($lg['license_key'] ?? 'UNKNOWN / FORGED') . '</code></td>';
                                                echo '<td class="small"><code>' . htmlspecialchars($lg['machine_id'] ?? '—') . '</code></td>';
                                                echo '<td class="small text-info">' . htmlspecialchars($lg['ip_address'] ?? '—') . '</td>';
                                                echo '<td>' . $badge . '</td>';
                                                echo '<td class="small ' . ($isSuspicious ? 'text-warning fw-semibold' : 'text-secondary') . '">' . htmlspecialchars($lg['message'] ?? '—') . '</td>';
                                                echo '</tr>';
                                            }
                                        }
                                    } catch (Exception $e) {
                                        echo '<tr><td colspan="6" class="text-danger">Could not load logs: ' . htmlspecialchars($e->getMessage()) . '</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="settingsTab">
                    <div class="card-custom p-4">
                        <hr class="my-4 border-secondary">
                        <h5 class="fw-bold mb-3"><i class="bi bi-key me-2 text-warning"></i>Owner API Keys (AI & Official Meta Cloud API)</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-12">
                                <label class="form-label text-secondary small fw-semibold mb-0">AI AUTO-REPLY API KEY (Gemini / OpenAI / Groq)</label>
                                <input type="text" id="owner_ai_key" class="form-control bg-dark text-white border-secondary" placeholder="Paste your AI API key here (only this key will work in client app)">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-semibold mb-0">META WHATSAPP PHONE NUMBER ID</label>
                                <input type="text" id="owner_meta_phone_id" class="form-control bg-dark text-white border-secondary" placeholder="e.g. 123456789012345">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-semibold mb-0">META PERMANENT ACCESS TOKEN</label>
                                <input type="password" id="owner_meta_token" class="form-control bg-dark text-white border-secondary" placeholder="EAAG...">
                            </div>
                            <div class="col-12">
                                <button type="button" onclick="saveOwnerApiKeys()" class="btn btn-warning text-dark fw-semibold btn-sm">
                                    <i class="bi bi-shield-lock me-1"></i>Save Owner API Keys
                                </button>
                            </div>
                        </div>

                        <h5 class="fw-bold mb-3"><i class="bi bi-google me-2 text-danger"></i>Google Sheets Integration</h5>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label text-secondary small fw-semibold mb-0">WEBHOOK URL</label>
                                <input type="url" name="google_sheets_webhook_url"
                                    class="form-control bg-dark text-white border-secondary mb-1"
                                    placeholder="e.g. https://script.google.com/macros/s/AKfycby.../exec"
                                    value="<?= htmlspecialchars($webhook_url) ?>">
                                <small class="text-secondary d-block mb-3">Paste your Google Apps Script Webhook URL here.
                                    This will automatically sync extracted numbers directly to your Google Sheet.</small>
                            </div>
                            <button type="submit" name="save_webhook" class="btn btn-primary"><i
                                    class="bi bi-save me-1"></i> Save Settings</button>
                        </form>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- CREDENTIALS GENERATOR DASHBOARD -->
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card-custom p-4">
                        <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-key-fill me-2"></i>Generate Activation Key
                        </h5>
                        <form id="genKeyForm">
                            <div class="mb-3">
                                <label class="form-label text-secondary small fw-semibold mb-0">CUSTOMER NAME *</label>
                                <input type="text" id="cust_name" class="form-control bg-dark text-white"
                                    placeholder="e.g. Acme Corp (Used for tracking)" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-secondary small fw-semibold mb-0">CUSTOMER PHONE *</label>
                                <input type="text" id="cust_phone" class="form-control bg-dark text-white"
                                    placeholder="e.g. +919876543210" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-secondary small fw-semibold mb-0">CUSTOMER EMAIL *</label>
                                <input type="email" id="cust_email" class="form-control bg-dark text-white"
                                    placeholder="e.g. contact@acme.com" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-secondary small fw-semibold mb-0">BUSINESS / COMPANY NAME (Optional)</label>
                                <input type="text" id="cust_business" class="form-control bg-dark text-white"
                                    placeholder="Leave blank if personal">
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-secondary small fw-semibold mb-0">CITY / STATE *</label>
                                <input type="text" id="cust_city" class="form-control bg-dark text-white"
                                    placeholder="e.g. Jaipur, Rajasthan" required>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label text-secondary small fw-semibold mb-0">PLAN DURATION *</label>
                                    <select id="cust_plan" class="form-select bg-dark text-white" required>
                                        <option value="1 Month">1 Month</option>
                                        <option value="3 Months">3 Months</option>
                                        <option value="6 Months">6 Months</option>
                                        <option value="1 Year" selected>1 Year</option>
                                        <option value="Lifetime">Lifetime</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-secondary small fw-semibold mb-0">API MODE *</label>
                                    <select id="cust_api_mode" class="form-select bg-dark text-white" required>
                                        <option value="Standard (Web)">Standard (Web)</option>
                                        <option value="Official WhatsApp API">Official API</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label text-secondary small fw-semibold mb-0">AI AUTO-REPLY *</label>
                                    <select id="cust_autoreply" class="form-select bg-dark text-white" required>
                                        <option value="Yes">Yes</option>
                                        <option value="No">No</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-secondary small fw-semibold mb-0">PURPOSE *</label>
                                    <select id="cust_purpose" class="form-select bg-dark text-white" required>
                                        <option value="Marketing">Marketing</option>
                                        <option value="Customer Support">Support / AI</option>
                                        <option value="Lead Generation">Lead Gen</option>
                                        <option value="Personal">Personal</option>
                                    </select>
                                </div>
                            </div>
                            <small class="text-secondary d-block mb-3">Upon submission, this request will be sent to the
                                Super Admin for 1-Year license approval.</small>
                            <button type="button" onclick="submitKeyGeneration()" class="btn btn-primary w-100"><i
                                    class="bi bi-send me-1"></i> Submit to Admin</button>
                        </form>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="card-custom p-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-card-list me-2"></i>My Generated Keys History</h5>
                        <table class="table table-custom align-middle">
                            <thead>
                                <tr>
                                    <th>ACTIVATION KEY</th>
                                    <th>CUSTOMER</th>
                                    <th>APPROVAL STATUS</th>
                                    <th>VALIDITY</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($my_licenses as $mkey): ?>
                                    <tr>
                                        <td class="font-monospace text-info fw-bold">
                                            <?= htmlspecialchars($mkey['license_key']) ?>
                                        </td>
                                        <td><strong><?= htmlspecialchars($mkey['customer_name']) ?></strong></td>
                                        <td><span
                                                class="badge badge-<?= strtolower($mkey['approval_status']) ?>"><?= strtoupper($mkey['approval_status']) ?></span>
                                        </td>
                                        <td class="small">
                                            <?= $mkey['expiry_date'] ? date('d M Y', strtotime($mkey['expiry_date'])) : 'Pending' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($isAdmin): ?>
        <div class="modal fade" id="createKeyModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content bg-dark text-white border-secondary">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title">Admin Key Generation</h5><button type="button"
                            class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-semibold mb-0">CUSTOMER NAME *</label>
                                <input type="text" id="admin_cname" class="form-control bg-dark text-white mb-2" placeholder="e.g. WebNerves Client" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-semibold mb-0">CUSTOMER PHONE *</label>
                                <input type="text" id="admin_cphone" class="form-control bg-dark text-white mb-2" placeholder="e.g. +91 9876543210" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-semibold mb-0">CUSTOMER EMAIL *</label>
                                <input type="email" id="admin_cemail" class="form-control bg-dark text-white mb-2" placeholder="e.g. hello@webnerves.com" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-semibold mb-0">BUSINESS / COMPANY (Optional)</label>
                                <input type="text" id="admin_cbiz" class="form-control bg-dark text-white mb-2" placeholder="e.g. Konark Digital">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-semibold mb-0">CITY / STATE *</label>
                                <input type="text" id="admin_ccity" class="form-control bg-dark text-white mb-2" placeholder="e.g. Jaipur, Rajasthan" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-semibold mb-0">PLAN DURATION *</label>
                                <select id="admin_cduration" class="form-select bg-dark text-white mb-2">
                                    <option value="1">1 Month</option>
                                    <option value="3">3 Months</option>
                                    <option value="6">6 Months</option>
                                    <option value="12" selected>12 Months (1 Year)</option>
                                    <option value="24">24 Months (2 Years)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small fw-semibold mb-0">API TYPE *</label>
                                <select id="admin_capi" class="form-select bg-dark text-white mb-2">
                                    <option value="Unofficial (Web)">Unofficial (Web)</option>
                                    <option value="Official Meta API">Official Meta API</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small fw-semibold mb-0">AUTO REPLY *</label>
                                <select id="admin_cauto" class="form-select bg-dark text-white mb-2">
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small fw-semibold mb-0">PURPOSE *</label>
                                <select id="admin_cpurpose" class="form-select bg-dark text-white mb-2">
                                    <option value="Marketing">Marketing</option>
                                    <option value="Customer Support">Customer Support</option>
                                    <option value="Lead Generation">Lead Generation</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                        <small class="text-secondary d-block mt-2">Super Admin keys bypass the approval process and are instantly activated.</small>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" onclick="adminCreateKey()" class="btn btn-primary">Generate</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="editLicenseModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content bg-dark text-white border-secondary">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title">Edit License Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_lic_id">
                        <label class="form-label text-secondary small fw-semibold mb-0">CUSTOMER NAME *</label>
                        <input type="text" id="edit_cname" class="form-control bg-dark text-white mb-2" required>
                        <label class="form-label text-secondary small fw-semibold mb-0">CUSTOMER PHONE</label>
                        <input type="text" id="edit_cphone" class="form-control bg-dark text-white mb-2">
                        <label class="form-label text-secondary small fw-semibold mb-0">CUSTOMER EMAIL</label>
                        <input type="email" id="edit_cemail" class="form-control bg-dark text-white mb-2">
                        <label class="form-label text-secondary small fw-semibold mb-0">EXPIRY DATE</label>
                        <input type="date" id="edit_expiry" class="form-control bg-dark text-white mb-2">
                        <label class="form-label text-secondary small fw-semibold mb-0">PLAN & NOTES</label>
                        <input type="text" id="edit_notes" class="form-control bg-dark text-white mb-2">
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" onclick="saveLicenseEdit()" class="btn btn-primary">Save Changes</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="createGenModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content bg-dark text-white border-secondary">
                    <form method="POST">
                        <div class="modal-header border-secondary">
                            <h5 class="modal-title">New Reseller</h5><button type="button" class="btn-close btn-close-white"
                                data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label text-secondary small fw-semibold mb-0">LOGIN USERNAME *</label>
                            <input type="text" name="username" class="form-control bg-dark text-white mb-3"
                                placeholder="e.g. seller_john (Used for Reseller Login)" required>

                            <label class="form-label text-secondary small fw-semibold mb-0">LOGIN PASSWORD *</label>
                            <div class="input-group mb-3">
                                <input type="password" id="addResPassword" name="password"
                                    class="form-control bg-dark text-white border-secondary"
                                    placeholder="Assign a secure password for this seller" required>
                                <button class="btn btn-outline-secondary border-secondary bg-dark text-secondary"
                                    type="button" onclick="togglePassword('addResPassword', 'addResEye')">
                                    <i id="addResEye" class="bi bi-eye"></i>
                                </button>
                            </div>

                            <label class="form-label text-secondary small fw-semibold mb-0">FULL BUSINESS / SELLER
                                NAME</label>
                            <input type="text" name="full_name" class="form-control bg-dark text-white mb-3"
                                placeholder="e.g. John Doe Enterprises">

                            <label class="form-label text-secondary small fw-semibold mb-0">ACCOUNT EXPIRATION</label>
                            <div class="row g-2 mb-2">
                                <div class="col-4" id="expiry_amount_col">
                                    <input type="number" id="expiry_amount"
                                        class="form-control bg-dark text-white border-secondary" placeholder="e.g. 1"
                                        min="1" oninput="calculateExpiry()">
                                </div>
                                <div class="col-8" id="expiry_unit_col">
                                    <select id="expiry_unit" class="form-select bg-dark text-white border-secondary"
                                        onchange="calculateExpiry()">
                                        <option value="none">No Expiry</option>
                                        <option value="days">Days</option>
                                        <option value="weeks">Weeks</option>
                                        <option value="months" selected>Months</option>
                                        <option value="years">Years</option>
                                        <option value="custom">Custom Calendar Date...</option>
                                    </select>
                                </div>
                                <div class="col-12" id="expiry_custom_col" style="display: none;">
                                    <input type="date" id="expiry_date_visible"
                                        class="form-control bg-dark text-white border-secondary"
                                        onchange="syncCustomDate()">
                                </div>
                            </div>
                            <input type="hidden" name="expiry_date" id="expiry_date_hidden">
                            <small class="text-secondary d-block mb-3">Calculated Expiry: <strong
                                    id="calculated_date_display" class="text-info">Never / Unlimited</strong>. The portal
                                access will lock out permanently on this exact date.</small>
                        </div>
                        <div class="modal-footer border-secondary">
                            <button type="submit" name="create_generator" class="btn btn-primary">Create</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            var hash = location.hash.replace(/^#/, '');
            if (hash) {
                var tabBtn = document.querySelector('button[data-bs-target="#' + hash + '"]');
                if (tabBtn) {
                    var bootstrapTab = new bootstrap.Tab(tabBtn);
                    bootstrapTab.show();
                }
            }
            var tabs = document.querySelectorAll('button[data-bs-toggle="tab"]');
            tabs.forEach(function (btn) {
                btn.addEventListener('shown.bs.tab', function (e) {
                    window.location.hash = e.target.getAttribute("data-bs-target").replace('#', '');
                });
            });
        });

        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }

        function calculateExpiry() {
            const amountCol = document.getElementById('expiry_amount_col');
            const unitCol = document.getElementById('expiry_unit_col');
            const customCol = document.getElementById('expiry_custom_col');
            const unit = document.getElementById('expiry_unit').value;
            const amount = parseInt(document.getElementById('expiry_amount').value) || 0;
            const hiddenInput = document.getElementById('expiry_date_hidden');
            const display = document.getElementById('calculated_date_display');

            if (unit === 'custom') {
                amountCol.style.display = 'none';
                unitCol.classList.remove('col-8');
                unitCol.classList.add('col-12');
                customCol.style.display = 'block';
                syncCustomDate();
                return;
            }

            amountCol.style.display = 'block';
            unitCol.classList.remove('col-12');
            unitCol.classList.add('col-8');
            customCol.style.display = 'none';

            if (unit === 'none' || amount <= 0) {
                hiddenInput.value = '';
                display.innerText = 'Never / Unlimited';
                if (unit === 'none') {
                    amountCol.style.display = 'none';
                    unitCol.classList.replace('col-8', 'col-12');
                }
                return;
            }

            const date = new Date();
            if (unit === 'days') date.setDate(date.getDate() + amount);
            if (unit === 'weeks') date.setDate(date.getDate() + (amount * 7));
            if (unit === 'months') date.setMonth(date.getMonth() + amount);
            if (unit === 'years') date.setFullYear(date.getFullYear() + amount);

            const offset = date.getTimezoneOffset()
            const yourDate = new Date(date.getTime() - (offset * 60 * 1000))
            const finalStr = yourDate.toISOString().split('T')[0];
            hiddenInput.value = finalStr;
            display.innerText = date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
        }

        function syncCustomDate() {
            const customVal = document.getElementById('expiry_date_visible').value;
            const hiddenInput = document.getElementById('expiry_date_hidden');
            const display = document.getElementById('calculated_date_display');

            hiddenInput.value = customVal;
            if (customVal) {
                const parts = customVal.split('-');
                const d = new Date(parts[0], parts[1] - 1, parts[2]);
                display.innerText = d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
            } else {
                display.innerText = 'Never / Unlimited';
            }
        }

        function exportCSV(tableId = "numbersTable", filename = "extracted_numbers.csv") {
            const table = document.getElementById(tableId);
            if (!table) return;
            let csvContent = "\uFEFF";
            const rows = table.querySelectorAll("tr");
            rows.forEach(function (row, rowIndex) {
                let rowData = [];
                const cols = row.querySelectorAll("td, th");
                cols.forEach(function (col, colIndex) {
                    const val = col.innerText.trim().replace(/"/g, '""');
                    if (rowIndex > 0 && colIndex === 0 && /^\+?\d+$/.test(val)) {
                        rowData.push('="' + val + '"');
                    } else {
                        rowData.push('"' + val + '"');
                    }
                });
                csvContent += rowData.join(",") + "\r\n";
            });
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement("a");
            const url = URL.createObjectURL(blob);
            link.setAttribute("href", url);
            link.setAttribute("download", filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // initialize on DOM ready
        document.addEventListener('DOMContentLoaded', () => { calculateExpiry(); });

        function approveKey(id) {
            if (!confirm('Approve key for 1-Year duration starting today?')) return;
            fetch('api/approve_key.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ license_id: id, action: 'approve' }) })
                .then(res => res.json()).then(data => { alert(data.message); location.reload(); });
        }
        function rejectKey(id) {
            fetch('api/approve_key.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ license_id: id, action: 'reject' }) })
                .then(res => res.json()).then(data => { alert(data.message); location.reload(); });
        }
        function deactivateKey(id) {
            fetch('api/deactivate_key.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ license_id: id }) })
                .then(res => res.json()).then(data => { alert(data.message); location.reload(); });
        }
        function submitKeyGeneration() {
            const cname = document.getElementById('cust_name').value.trim();
            const cphone = document.getElementById('cust_phone').value.trim();
            const cemail = document.getElementById('cust_email').value.trim();
            const cbus = (document.getElementById('cust_business')?.value || '').trim() || 'Personal';
            const ccity = document.getElementById('cust_city').value.trim();
            const cplan = document.getElementById('cust_plan').value;
            const capi = document.getElementById('cust_api_mode').value;
            const careply = document.getElementById('cust_autoreply').value;
            const cpurp = document.getElementById('cust_purpose').value;

            if (!cname || !cphone || !cemail || !ccity) {
                alert('Please fill all mandatory (*) fields: Name, Phone, Email, and City.');
                return;
            }

            const notes = `Business: ${cbus} | City: ${ccity} | Plan: ${cplan} | API: ${capi} | AutoReply: ${careply} | Purpose: ${cpurp}`;
            fetch('api/generate_key.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    customer_name: cname,
                    customer_phone: cphone,
                    customer_email: cemail,
                    notes: notes
                })
            }).then(res => res.json()).then(data => { alert(data.message); location.reload(); });
        }
        function saveOwnerApiKeys() {
            fetch('api/toggle_feature.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    save_api_keys: true,
                    ai_api_key: document.getElementById('owner_ai_key').value.trim(),
                    meta_phone_id: document.getElementById('owner_meta_phone_id').value.trim(),
                    meta_access_token: document.getElementById('owner_meta_token').value.trim()
                })
            }).then(res => res.json()).then(data => alert(data.message || 'Saved!'));
        }
        function toggleFeature(licenseId, feature, enabled) {
            fetch('api/toggle_feature.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ license_id: licenseId, feature: feature, enabled: enabled })
            }).then(res => res.json()).then(data => {
                if (data.success) location.reload();
                else alert(data.message || 'Failed to update feature.');
            });
        }
        function openEditModal(id, name, phone, email, expiry, notes) {
            document.getElementById('edit_lic_id').value = id;
            document.getElementById('edit_cname').value = name;
            document.getElementById('edit_cphone').value = phone;
            document.getElementById('edit_cemail').value = email;
            document.getElementById('edit_expiry').value = expiry;
            document.getElementById('edit_notes').value = notes;
            new bootstrap.Modal(document.getElementById('editLicenseModal')).show();
        }
        function saveLicenseEdit() {
            fetch('api/update_license.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    license_id: document.getElementById('edit_lic_id').value,
                    customer_name: document.getElementById('edit_cname').value.trim(),
                    customer_phone: document.getElementById('edit_cphone').value.trim(),
                    customer_email: document.getElementById('edit_cemail').value.trim(),
                    expiry_date: document.getElementById('edit_expiry').value,
                    notes: document.getElementById('edit_notes').value.trim()
                })
            }).then(res => res.json()).then(data => {
                alert(data.message);
                if (data.success) location.reload();
            });
        }
        function filterLicenses() {
            const q = document.getElementById('licenseSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#licensesTable tbody tr');
            rows.forEach(r => {
                r.style.display = r.innerText.toLowerCase().includes(q) ? '' : 'none';
            });
        }
        function adminCreateKey() {
            const cname = document.getElementById('admin_cname').value.trim();
            const cphone = document.getElementById('admin_cphone').value.trim();
            const cemail = document.getElementById('admin_cemail').value.trim();
            const cbiz = document.getElementById('admin_cbiz').value.trim();
            const ccity = document.getElementById('admin_ccity').value.trim();
            const cduration = document.getElementById('admin_cduration').value;
            const capi = document.getElementById('admin_capi').value;
            const cauto = document.getElementById('admin_cauto').value;
            const cpurpose = document.getElementById('admin_cpurpose').value;
            if (!cname || !cphone || !cemail || !ccity) {
                alert('Please fill all required (*) fields.');
                return;
            }
            fetch('api/generate_key.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    customer_name: cname,
                    customer_phone: cphone,
                    customer_email: cemail,
                    business_name: cbiz,
                    city_state: ccity,
                    plan_months: parseInt(cduration, 10),
                    api_type: capi,
                    auto_reply: cauto,
                    purpose: cpurpose
                })
            }).then(res => res.json()).then(data => { alert(data.message); location.reload(); });
        }
    </script>
</body>

</html>