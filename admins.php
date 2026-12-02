<?php
require_once __DIR__ . '/db.php';
requireAdmin();

$pdo = getDB();
$currentAdminId = (int)($_SESSION['admin_id'] ?? 0);
$message = '';
$msgType = '';
$newUsername = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (!verifyCsrfToken($csrf)) {
        $message = 'Invalid session token. Please refresh and try again.';
        $msgType = 'error';
    } elseif ($action === 'add') {
        $newUsername = trim($_POST['username'] ?? '');
        $newPassword = $_POST['password'] ?? '';

        if (!preg_match('/^[a-zA-Z0-9._-]{3,32}$/', $newUsername)) {
            $message = 'Username must be 3–32 characters (letters, numbers, dot, underscore, hyphen only).';
            $msgType = 'error';
        } elseif (strlen($newPassword) < 6) {
            $message = 'Password must be at least 6 characters long.';
            $msgType = 'error';
        } else {
            try {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash, created_at) VALUES (?, ?, ?)");
                $stmt->execute([$newUsername, $hash, date('Y-m-d H:i:s')]);
                $message = "Admin '{$newUsername}' added successfully.";
                $msgType = 'success';
                $newUsername = '';
            } catch (PDOException $e) {
                $message = 'That username already exists. Please choose another.';
                $msgType = 'error';
            }
        }
    } elseif ($action === 'change_password') {
        $targetId = (int)($_POST['admin_id'] ?? 0);
        $newPassword = $_POST['new_password'] ?? '';

        if ($targetId <= 0) {
            $message = 'Invalid admin account selected.';
            $msgType = 'error';
        } elseif (strlen($newPassword) < 6) {
            $message = 'New password must be at least 6 characters long.';
            $msgType = 'error';
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hash, $targetId]);
            if ($stmt->rowCount() > 0) {
                $message = 'Password updated successfully.';
                $msgType = 'success';
            } else {
                $message = 'Admin account not found.';
                $msgType = 'error';
            }
        }
    } elseif ($action === 'delete') {
        $targetId = (int)($_POST['admin_id'] ?? 0);
        $totalAdmins = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();

        if ($targetId <= 0) {
            $message = 'Invalid admin account selected.';
            $msgType = 'error';
        } elseif ($targetId === $currentAdminId) {
            $message = 'You cannot remove your own currently signed-in account.';
            $msgType = 'error';
        } elseif ($totalAdmins <= 1) {
            $message = 'Cannot remove the last remaining admin account.';
            $msgType = 'error';
        } else {
            $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->execute([$targetId]);
            if ($stmt->rowCount() > 0) {
                $message = 'Admin account removed.';
                $msgType = 'success';
            } else {
                $message = 'Admin account not found.';
                $msgType = 'error';
            }
        }
    }
}

$admins = $pdo->query("SELECT id, username, created_at FROM admins ORDER BY id ASC")->fetchAll();
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins - EventPass QR</title>
    <link rel="stylesheet" href="style.css?v=3">
    <style>
        .admin-actions { display:flex; gap:8px; align-items:flex-start; flex-wrap:wrap; }
        details.pwd-box summary { list-style:none; }
        details.pwd-box summary::-webkit-details-marker { display:none; }
        .pwd-popover {
            margin-top:8px;
            display:flex;
            gap:6px;
            align-items:center;
        }
        .pwd-popover .input {
            padding:6px 10px;
            font-size:12.5px;
            min-width:140px;
        }
        .btn-danger-outline {
            background: var(--danger-bg);
            border: 1px solid var(--danger-border);
            color: var(--danger);
        }
        .btn-danger-outline:hover {
            background: #fee2e2;
        }
    </style>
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
            <a class="nav-pill" href="dashboard.php">Dashboard</a>
            <a class="nav-pill active" href="admins.php">Manage Admins</a>
            <a class="nav-pill danger" href="logout.php">Logout (<?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?>)</a>
        </nav>
    </div>
</header>

<main class="page-shell medium" style="max-width:1060px;">
    <div class="dash-header">
        <div>
            <span class="eyebrow">Access Control · <?= count($admins) ?> Active</span>
            <h1 class="page-title">Manage Admins</h1>
            <p class="page-subtitle">Add, update passwords, or remove admin accounts dynamically without editing code.</p>
        </div>
        <div>
            <a class="btn btn-secondary" href="dashboard.php">← Back to Dashboard</a>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert <?= htmlspecialchars($msgType) ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="split-layout" style="grid-template-columns: 0.9fr 1.35fr;">
        <!-- Add New Admin -->
        <section class="card">
            <div class="card-header">
                <h2 class="page-title" style="font-size:19px;">Add New Admin</h2>
                <p class="page-subtitle">Create a new administrator login account.</p>
            </div>

            <form method="POST" action="admins.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label class="form-label" for="new_username">Username</label>
                    <input class="input" id="new_username" type="text" name="username" value="<?= htmlspecialchars($newUsername) ?>" placeholder="e.g. coordinator_1" minlength="3" maxlength="32" pattern="[a-zA-Z0-9._-]{3,32}" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="new_password">Password</label>
                    <input class="input" id="new_password" type="password" name="password" placeholder="At least 6 characters" minlength="6" required>
                </div>

                <button class="btn btn-primary btn-full" type="submit">+ Add Admin Account</button>
            </form>
        </section>

        <!-- Existing Admins List -->
        <section class="card">
            <div class="card-header">
                <h2 class="page-title" style="font-size:19px;">Admin Accounts (<?= count($admins) ?>)</h2>
                <p class="page-subtitle">You cannot remove your own active session or the last remaining admin.</p>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $adm): ?>
                        <?php $isSelf = ((int)$adm['id'] === $currentAdminId); ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($adm['username']) ?></strong>
                                <?php if ($isSelf): ?>
                                    <span class="badge badge-present" style="margin-left:6px;">You</span>
                                <?php endif; ?>
                            </td>
                            <td class="mono" style="font-size:12px; color:var(--text-secondary);">
                                <?= htmlspecialchars($adm['created_at']) ?>
                            </td>
                            <td>
                                <div class="admin-actions">
                                    <details class="pwd-box">
                                        <summary class="btn btn-secondary btn-sm">Change Password</summary>
                                        <form class="pwd-popover" method="POST" action="admins.php">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                            <input type="hidden" name="action" value="change_password">
                                            <input type="hidden" name="admin_id" value="<?= htmlspecialchars((string)$adm['id']) ?>">
                                            <input class="input" type="password" name="new_password" placeholder="New password (6+)" minlength="6" required>
                                            <button class="btn btn-primary btn-sm" type="submit">Save</button>
                                        </form>
                                    </details>

                                    <?php if (!$isSelf && count($admins) > 1): ?>
                                    <form method="POST" action="admins.php" onsubmit="return confirm('Remove admin <?= htmlspecialchars(addslashes($adm['username'])) ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="admin_id" value="<?= htmlspecialchars((string)$adm['id']) ?>">
                                        <button class="btn btn-sm btn-danger-outline" type="submit">Remove</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
</body>
</html>
