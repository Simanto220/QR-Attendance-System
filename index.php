<?php
require_once __DIR__ . '/db.php';

$pdo = getDB();
$message = '';
$msgType = '';
$student_name = '';
$student_id = '';
$email = '';

// ডাটাবেস থেকে অ্যাক্টিভ ইভেন্ট নিয়ে আসা
$stmt = $pdo->query("SELECT * FROM events ORDER BY id DESC LIMIT 1");
$event = $stmt->fetch();

// ফর্ম সাবমিশন প্রসেস করা
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $student_name = trim($_POST['student_name'] ?? '');
    $student_id   = trim($_POST['student_id'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $event_id     = (int)($_POST['event_id'] ?? ($event['id'] ?? 0));

    // নিশ্চিত করা যে প্রদত্ত event_id ডাটাবেসে আছে
    $eventCheck = $pdo->prepare("SELECT id FROM events WHERE id = ?");
    $eventCheck->execute([$event_id]);
    $validEvent = $eventCheck->fetchColumn();

    if (!$validEvent) {
        $message = "Selected event was not found.";
        $msgType = "error";
    } elseif ($student_name === '' || $student_id === '' || $email === '') {
        $message = "Please fill in all the required fields.";
        $msgType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $msgType = "error";
    } else {
        // একই স্টুডেন্ট আইডি দিয়ে আগে রেজিস্ট্রেশন করেছে কি না চেক
        $checkStmt = $pdo->prepare("SELECT id, email, qr_token FROM attendees WHERE event_id = ? AND student_id = ?");
        $checkStmt->execute([$event_id, $student_id]);
        $existing = $checkStmt->fetch();

        if ($existing) {
            if (strcasecmp(trim($existing['email']), $email) === 0) {
                // আসল স্টুডেন্ট (Student ID ও Email দুটোই মিলেছে) হলে তার টিকেটে নিয়ে যাওয়া
                header("Location: ticket.php?token=" . urlencode($existing['qr_token']));
                exit;
            }
            $message = "This Student ID is already registered. Use the same registered email to retrieve your pass, or contact an admin.";
            $msgType = "error";
        } else {
            // ইউনিক র্যান্ডম সিক্রেট টোকেন তৈরি
            $qr_token = strtoupper(bin2hex(random_bytes(6))); // যেমন: A3F89C10B2D4
            $registered_at = date('Y-m-d H:i:s');

            try {
                $insertStmt = $pdo->prepare("
                    INSERT INTO attendees (event_id, student_name, student_id, email, qr_token, registered_at)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $insertStmt->execute([$event_id, $student_name, $student_id, $email, $qr_token, $registered_at]);

                // সফল হলে কিউআর কোড টিকেট পেজে রিডাইরেক্ট
                header("Location: ticket.php?token=" . urlencode($qr_token));
                exit;
            } catch (PDOException $e) {
                // কনকারেন্ট ডুপ্লিকেট সাবমিশন হলে ইমেইল মিলিয়ে রিডাইরেক্ট
                $checkStmt->execute([$event_id, $student_id]);
                $existing = $checkStmt->fetch();
                if ($existing && strcasecmp(trim($existing['email']), $email) === 0) {
                    header("Location: ticket.php?token=" . urlencode($existing['qr_token']));
                    exit;
                }
                $message = "This Student ID is already registered or could not be saved. Please try again.";
                $msgType = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Registration &amp; QR Pass</title>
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
            <a class="nav-pill active" href="index.php">Register</a>
            <a class="nav-pill" href="scan.php">QR Scanner</a>
            <a class="nav-pill" href="dashboard.php">Admin Dashboard</a>
        </nav>
    </div>
</header>

<main class="page-shell medium">
    <div class="split-layout">
        <?php if ($event): ?>
        <aside class="hero-panel">
            <span class="hero-tag">Upcoming Event</span>
            <h1 class="hero-title"><?= htmlspecialchars($event['title']) ?></h1>

            <div class="hero-meta-list">
                <div class="hero-meta-item">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    <span><strong>Date:</strong> <?= htmlspecialchars($event['event_date']) ?></span>
                </div>
                <div class="hero-meta-item">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span><strong>Venue:</strong> <?= htmlspecialchars($event['venue']) ?></span>
                </div>
            </div>

            <div class="hero-perks">
                <div class="hero-perk"><strong>✓</strong> Instant Digital Pass</div>
                <div class="hero-perk"><strong>✓</strong> 1-Second QR Check-in</div>
                <div class="hero-perk"><strong>✓</strong> Printable Entry Ticket</div>
                <div class="hero-perk"><strong>✓</strong> Duplicate Protection</div>
            </div>
        </aside>
        <?php endif; ?>

        <section class="card">
            <div class="card-header">
                <span class="eyebrow">Student Registration</span>
                <h2 class="page-title">Claim Your Entry Pass</h2>
                <p class="page-subtitle">Enter your student details to generate your unique QR ticket.</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert <?= htmlspecialchars($msgType) ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php">
                <input type="hidden" name="event_id" value="<?= htmlspecialchars((string)($event['id'] ?? 1)) ?>">

                <div class="form-group">
                    <label class="form-label" for="student_name">Student Full Name</label>
                    <input class="input" id="student_name" type="text" name="student_name" value="<?= htmlspecialchars($student_name) ?>" placeholder="e.g. Nur Mohammed Simanto" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="student_id">Student ID</label>
                    <input class="input mono" id="student_id" type="text" name="student_id" value="<?= htmlspecialchars($student_id) ?>" placeholder="e.g. 22235103656" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input class="input" id="email" type="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="e.g. simanto@example.com" required>
                </div>

                <button class="btn btn-primary btn-full" type="submit">
                    Generate QR Ticket →
                </button>
            </form>
        </section>
    </div>
</main>
</body>
</html>
