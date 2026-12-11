<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$error = '';

if (isLoggedIn()) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'generator') {
        header('Location: ' . SITE_URL . '/reseller_dashboard.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM accounts WHERE username = ? AND role = 'generator' AND status = 'active' AND (expiry_date IS NULL OR expiry_date > NOW()) LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // SHA256 password hash verification
        $hash = hash('sha256', $password);

        if ($user && ($user['password_hash'] === $hash || password_verify($password, $user['password_hash']))) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['last_activity'] = time();

            header('Location: ' . SITE_URL . '/reseller_dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please enter both username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Login â€” WhatBotPlus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0f172a;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .login-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 20px 40px -10px rgba(15, 23, 42, 0.1);
            width: 100%;
            max-width: 420px;
            padding: 2.5rem;
        }

        .btn-primary {
            background: #2563eb;
            border: none;
            padding: 0.75rem;
            font-weight: 600;
            border-radius: 8px;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .form-control {
            background: #0f172a;
            border: 1px solid #334155;
            color: #0f172a;
            padding: 0.75rem;
            border-radius: 8px;
        }

        .form-control:focus {
            background: #0f172a;
            color: #0f172a;
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
        }

        .brand-badge {
            background: rgba(37, 99, 235, 0.15);
            color: #60a5fa;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 1rem;
        }
    </style>
</head>

<body>

    <div class="login-card">
        <div class="text-center mb-4">
            <span class="brand-badge" style="background:#e0e7ff; color:#4338ca;"><i
                    class="bi bi-person-badge-fill me-1"></i> Reseller Admin</span>
            <h3 class="fw-bold">Reseller Portal</h3>
            <p class="text-secondary small">Secure access to issue keys to your users</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="mb-3">
                <label class="form-label text-secondary small fw-semibold">USERNAME</label>
                <div class="input-group">
                    <span class="input-group-text bg-dark text-secondary border-secondary"><i
                            class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="admin or generator1" required
                        autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label text-secondary small fw-semibold">PASSWORD</label>
                <div class="input-group">
                    <span class="input-group-text bg-dark text-secondary border-secondary"><i
                            class="bi bi-key"></i></span>
                    <input type="password" id="resPassword" name="password" class="form-control" placeholder="••••••••"
                        required>
                    <button class="btn btn-outline-secondary border-secondary bg-dark text-secondary" type="button"
                        onclick="togglePassword('resPassword', 'resEye')">
                        <i id="resEye" class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-3">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Portal
            </button>
        </form>
    </div>

    <script>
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
    </script>
</body>

</html>