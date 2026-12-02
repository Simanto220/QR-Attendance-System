<?php
require_once __DIR__ . '/db.php';

$token = trim($_GET['token'] ?? '');
$attendee = null;

if ($token !== '') {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT a.*, e.title as event_title, e.event_date, e.venue
        FROM attendees a
        JOIN events e ON a.event_id = e.id
        WHERE a.qr_token = ?
    ");
    $stmt->execute([$token]);
    $attendee = $stmt->fetch();
}

// QR Code Image API URL (ইউনিক টোকেন দিয়ে লাইভ কিউআর কোড তৈরি)
$qrUrl = $attendee ? "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" . urlencode($attendee['qr_token']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Event Pass / Ticket</title>
    <link rel="stylesheet" href="style.css?v=4">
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
            <a class="nav-pill" href="dashboard.php">Admin Dashboard</a>
        </nav>
    </div>
</header>

<main class="page-shell narrow">
    <?php if ($attendee): ?>
    <article class="pass-card">
        <div class="pass-top">
            <div>
                <div style="font-size:12px; opacity:0.85; font-weight:600; letter-spacing:0.06em; text-transform:uppercase;">Official Event Pass</div>
                <h2><?= htmlspecialchars($attendee['event_title']) ?></h2>
            </div>
            <span class="pass-tag">Entry Pass</span>
        </div>

        <div class="pass-divider"><div class="pass-divider-line"></div></div>

        <div class="pass-body">
            <div class="qr-frame">
                <img src="<?= htmlspecialchars($qrUrl) ?>" alt="QR Code" onerror="this.style.display='none'; document.getElementById('qrFallback').style.display='block';">
                <div id="qrFallback" style="display:none; width:200px; padding:24px 12px; color:#0f172a; font-size:13px;">
                    QR image unavailable offline.<br>Please reconnect or ask an admin to verify by Student ID.
                </div>
            </div>

            <div>
                <span class="token-chip mono">Pass Ref: ••••••••<?= htmlspecialchars(substr($attendee['qr_token'], -4)) ?></span>
            </div>

            <div class="info-grid">
                <div class="info-cell full">
                    <div class="info-key">Attendee Name</div>
                    <div class="info-val"><?= htmlspecialchars($attendee['student_name']) ?></div>
                </div>
                <div class="info-cell">
                    <div class="info-key">Student ID</div>
                    <div class="info-val mono"><?= htmlspecialchars($attendee['student_id']) ?></div>
                </div>
                <div class="info-cell">
                    <div class="info-key">Event Date</div>
                    <div class="info-val"><?= htmlspecialchars($attendee['event_date']) ?></div>
                </div>
                <div class="info-cell full">
                    <div class="info-key">Email</div>
                    <div class="info-val"><?= htmlspecialchars($attendee['email']) ?></div>
                </div>
                <div class="info-cell full">
                    <div class="info-key">Venue</div>
                    <div class="info-val"><?= htmlspecialchars($attendee['venue']) ?></div>
                </div>
                <div class="info-cell full">
                    <div class="info-key">Check-in Status</div>
                    <div class="info-val" style="margin-top:4px;">
                        <?php if ((int)$attendee['is_present'] === 1): ?>
                            <span class="badge badge-present"><span class="badge-dot"></span> Present (<?= htmlspecialchars($attendee['scanned_at']) ?>)</span>
                        <?php else: ?>
                            <span class="badge badge-absent"><span class="badge-dot"></span> Pending Check-in</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="actions-row">
                <button class="btn btn-primary" type="button" onclick="window.print()">Print / Save Ticket</button>
                <a class="btn btn-secondary" href="index.php">Register Another</a>
            </div>
        </div>
    </article>
    <?php else: ?>
    <section class="card" style="text-align:center; padding:42px 28px;">
        <span class="eyebrow" style="color:#fca5a5; border-color:rgba(239,68,68,0.35); background:rgba(239,68,68,0.12);">Invalid Pass</span>
        <h1 class="page-title" style="margin-top:6px;">Ticket Not Found</h1>
        <p class="page-subtitle" style="margin-bottom:24px;">Invalid or missing ticket token. Please register first to get your QR pass.</p>
        <a class="btn btn-primary" href="index.php">Go to Registration</a>
    </section>
    <?php endif; ?>
</main>
</body>
</html>
