<?php
// db.php - Database connection, schema setup & auth helpers

date_default_timezone_set('Asia/Dhaka');

// Initial seed admin credentials (used only if admins table is empty)
// Default: username = admin, password = admin123
if (!defined('ADMIN_USERNAME')) {
    define('ADMIN_USERNAME', getenv('QR_ADMIN_USER') ?: 'admin');
}
if (!defined('ADMIN_PASSWORD_HASH')) {
    define('ADMIN_PASSWORD_HASH', getenv('QR_ADMIN_PASS_HASH') ?: '$2y$10$eDhQ14VM2.CCjTkQLSBEYu8iAwrX95gC7mwkLEFLBnb02BpfUDcJC');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $dbPath = __DIR__ . '/attendance.db';
        $pdo = new PDO("sqlite:" . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec("PRAGMA foreign_keys = ON;");
        $pdo->exec("PRAGMA busy_timeout = 5000;");

        // 1. Events Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                event_date TEXT NOT NULL,
                venue TEXT NOT NULL,
                created_at TEXT NOT NULL
            )
        ");

        // 2. Attendees Table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS attendees (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_id INTEGER NOT NULL,
                student_name TEXT NOT NULL,
                student_id TEXT NOT NULL,
                email TEXT NOT NULL,
                qr_token TEXT NOT NULL UNIQUE,
                is_present INTEGER DEFAULT 0,
                scanned_at TEXT DEFAULT NULL,
                registered_at TEXT NOT NULL,
                FOREIGN KEY (event_id) REFERENCES events(id)
            )
        ");

        // Enforce one registration per student per event at the DB level
        $pdo->exec("
            CREATE UNIQUE INDEX IF NOT EXISTS idx_attendees_event_student
            ON attendees(event_id, student_id)
        ");

        // 3. Admins Table (dynamic multi-admin support)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                created_at TEXT NOT NULL
            )
        ");

        // ডিফল্ট ইভেন্ট
        $stmt = $pdo->query("SELECT COUNT(*) FROM events");
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec("
                INSERT INTO events (title, event_date, venue, created_at)
                VALUES ('Cyber Security & Web Defense Workshop 2026', '2026-12-15', 'BUBT Auditorium, Campus 2', datetime('now'))
            ");
        }

        // ডিফল্ট অ্যাডমিন সিড (যদি admins টেবিল খালি থাকে)
        $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
        if ($adminCount === 0) {
            $seedStmt = $pdo->prepare("INSERT INTO admins (username, password_hash, created_at) VALUES (?, ?, ?)");
            $seedStmt->execute([ADMIN_USERNAME, ADMIN_PASSWORD_HASH, date('Y-m-d H:i:s')]);
        }
    }
    return $pdo;
}

function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function isAdminLoggedIn(): bool {
    if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        return false;
    }

    $adminId = (int)($_SESSION['admin_id'] ?? 0);
    if ($adminId <= 0) {
        return false;
    }

    // Verify admin account still exists in DB (revokes deleted admins immediately)
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, username FROM admins WHERE id = ?");
    $stmt->execute([$adminId]);
    $admin = $stmt->fetch();

    if (!$admin) {
        $_SESSION['admin_logged_in'] = false;
        unset($_SESSION['admin_id'], $_SESSION['admin_username']);
        return false;
    }

    $_SESSION['admin_username'] = $admin['username'];
    return true;
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        $redirect = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
        header('Location: login.php?redirect=' . urlencode($redirect));
        exit;
    }
}
