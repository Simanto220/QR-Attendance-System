<?php
require_once __DIR__ . '/db.php';

if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$allowedRedirects = ['dashboard.php', 'export.php', 'admins.php', 'scan.php'];
$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? 'dashboard.php';
if (!in_array($redirect, $allowedRedirects, true)) {
    $redirect = 'dashboard.php';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verifyCsrfToken($csrf)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - EventPass QR</title>
    <link rel="stylesheet" href="style.css?v=3">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="index.php">
            <span class="brand-mark">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v3h-3M14 20h7"/></svg>
            </span>
            <span>EventPass QR</span>
        </a>
        <nav class="nav-links">
            <a class="nav-pill" href="index.php">Register</a>
            <a class="nav-pill" href="scan.php">QR Scanner</a>
            <a class="nav-pill active" href="login.php">Admin Login</a>
        </nav>
    </div>
</header>

<main class="page-shell narrow" style="max-width:440px; padding-top:54px;">
    <section class="card">
        <div class="card-header" style="text-align:center;">
            <span class="eyebrow">Protected Access</span>
            <h1 class="page-title">Admin Sign In</h1>
            <p class="page-subtitle">Sign in to view attendance analytics and manage admins.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input class="input" id="username" type="text" name="username" autocomplete="username" placeholder="Enter admin username" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input class="input" id="password" type="password" name="password" autocomplete="current-password" placeholder="••••••••" required>
            </div>

            <button class="btn btn-primary btn-full" type="submit">Sign In to Dashboard</button>
        </form>
    </section>
</main>
</body>
</html>
