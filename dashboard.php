<?php
require_once __DIR__ . '/db.php';
requireAdmin();

$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? '');

// পরিসংখ্যান (Stats Calculation)
$totalRegistered = (int)$pdo->query("SELECT COUNT(*) FROM attendees")->fetchColumn();
$totalPresent    = (int)$pdo->query("SELECT COUNT(*) FROM attendees WHERE is_present = 1")->fetchColumn();
$totalAbsent     = $totalRegistered - $totalPresent;
$percentage      = $totalRegistered > 0 ? round(($totalPresent / $totalRegistered) * 100, 1) : 0;

// কোয়েরি ও ফিল্টারিং
$query = "SELECT a.*, e.title as event_title FROM attendees a JOIN events e ON a.event_id = e.id WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (a.student_name LIKE ? OR a.student_id LIKE ? OR a.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'present') {
    $query .= " AND a.is_present = 1";
} elseif ($filter === 'absent') {
    $query .= " AND a.is_present = 0";
}

$query .= " ORDER BY a.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$attendees = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Dashboard - EventPass QR</title>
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
            <a class="nav-pill active" href="dashboard.php">Dashboard</a>
            <a class="nav-pill" href="admins.php">Manage Admins</a>
            <a class="nav-pill danger" href="logout.php">Logout (<?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?>)</a>
        </nav>
    </div>
</header>

<main class="page-shell">
    <div class="dash-header">
        <div>
            <span class="eyebrow">Admin Analytics</span>
            <h1 class="page-title">Attendance Dashboard</h1>
            <p class="page-subtitle">Real-time check-in tracking and attendee records.</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a class="btn btn-success" href="scan.php">Open Scanner</a>
            <a class="btn btn-primary" href="export.php">Export CSV / Excel</a>
            <a class="btn btn-secondary" href="admins.php">Manage Admins</a>
            <a class="btn btn-secondary" href="index.php">+ New Registration</a>
        </div>
    </div>

    <!-- Stats Cards -->
    <section class="stats-grid">
        <div class="stat-card" style="--stat-color:#111827;">
            <div class="stat-label">Total Registered</div>
            <div class="stat-value"><?= $totalRegistered ?></div>
        </div>
        <div class="stat-card" style="--stat-color:#16a34a;">
            <div class="stat-label">Present (Checked In)</div>
            <div class="stat-value" style="color:#15803d;"><?= $totalPresent ?></div>
        </div>
        <div class="stat-card" style="--stat-color:#d97706;">
            <div class="stat-label">Absent (Pending)</div>
            <div class="stat-value" style="color:#b45309;"><?= $totalAbsent ?></div>
        </div>
        <div class="stat-card" style="--stat-color:#059669;">
            <div class="stat-label">Attendance Rate</div>
            <div class="stat-value" style="color:#047857;"><?= $percentage ?>%</div>
            <div class="progress-track">
                <div class="progress-fill" style="width: <?= min(100, max(0, $percentage)) ?>%;"></div>
            </div>
        </div>
    </section>

    <!-- Search and Table -->
    <section class="card">
        <form class="toolbar" method="GET" action="dashboard.php">
            <input class="input" type="text" name="search" placeholder="Search by name, student ID, or email..." value="<?= htmlspecialchars($search) ?>">
            <select class="select" name="filter">
                <option value="">All Status</option>
                <option value="present" <?= $filter === 'present' ? 'selected' : '' ?>>Present Only</option>
                <option value="absent" <?= $filter === 'absent' ? 'selected' : '' ?>>Absent Only</option>
            </select>
            <button class="btn btn-primary" type="submit">Apply Filter</button>
            <a class="btn btn-secondary" href="dashboard.php">Reset</a>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Email</th>
                        <th>QR Token</th>
                        <th>Status</th>
                        <th>Scanned Time</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendees as $a): ?>
                    <tr>
                        <td class="mono" style="color:var(--text-muted);"><?= htmlspecialchars((string)$a['id']) ?></td>
                        <td><strong><?= htmlspecialchars($a['student_name']) ?></strong></td>
                        <td class="mono"><?= htmlspecialchars($a['student_id']) ?></td>
                        <td style="color:var(--text-secondary);"><?= htmlspecialchars($a['email']) ?></td>
                        <td class="mono" style="color:var(--accent); font-weight:600;"><?= htmlspecialchars($a['qr_token']) ?></td>
                        <td>
                            <?php if ((int)$a['is_present'] === 1): ?>
                                <span class="badge badge-present"><span class="badge-dot"></span> Present</span>
                            <?php else: ?>
                                <span class="badge badge-absent"><span class="badge-dot"></span> Absent</span>
                            <?php endif; ?>
                        </td>
                        <td class="mono" style="font-size:12.5px; color:var(--text-secondary);">
                            <?= $a['scanned_at'] ? htmlspecialchars($a['scanned_at']) : '<span style="color:var(--text-muted);">—</span>' ?>
                        </td>
                        <td>
                            <a href="ticket.php?token=<?= urlencode($a['qr_token']) ?>" target="_blank" class="btn btn-secondary btn-sm">View Pass</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (count($attendees) === 0): ?>
            <div class="empty-state">No attendees match your current search or filter.</div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
