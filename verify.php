<?php
// verify.php - Smart background scanner
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized. Admin login required to verify passes.']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed. Use POST.']);
    exit;
}

$rawToken = trim($_POST['token'] ?? '');

// যদি কেউ 'ID: #...', হ্যাশ বা স্পেসসহ পেস্ট করে, তা নিজে থেকেই ক্লিন করবে
$cleanToken = preg_replace('/^ID\s*:\s*#?/i', '', $rawToken);
$cleanToken = ltrim($cleanToken, '#');
$cleanToken = strtoupper(trim($cleanToken));

if ($cleanToken === '') {
    echo json_encode(['status' => 'error', 'message' => 'No QR token provided.']);
    exit;
}

$pdo = getDB();

// কেইস-ইনসেনসিটিভ সার্চ (ছোট-বড় হাতের যাই হোক ডাটাবেস খুঁজে নেবে)
$stmt = $pdo->prepare("SELECT * FROM attendees WHERE UPPER(qr_token) = ?");
$stmt->execute([$cleanToken]);
$attendee = $stmt->fetch();

if (!$attendee) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid QR Code! Ticket not found in records.']);
    exit;
}

// আগে থেকেই স্ক্যান করা থাকলে ওয়ার্নিং
if ((int)$attendee['is_present'] === 1) {
    echo json_encode([
        'status' => 'warning',
        'message' => 'Already Marked Present!',
        'name' => $attendee['student_name'],
        'student_id' => $attendee['student_id'],
        'scanned_at' => $attendee['scanned_at']
    ]);
    exit;
}

// Atomic update: রেস কন্ডিশন এড়াতে is_present = 0 শর্তসহ আপডেট
$scanned_at = date('Y-m-d H:i:s');
$updateStmt = $pdo->prepare("UPDATE attendees SET is_present = 1, scanned_at = ? WHERE id = ? AND is_present = 0");
$updateStmt->execute([$scanned_at, $attendee['id']]);

if ($updateStmt->rowCount() === 0) {
    $stmt->execute([$cleanToken]);
    $latest = $stmt->fetch();
    echo json_encode([
        'status' => 'warning',
        'message' => 'Already Marked Present!',
        'name' => $attendee['student_name'],
        'student_id' => $attendee['student_id'],
        'scanned_at' => $latest['scanned_at'] ?? $scanned_at
    ]);
    exit;
}

echo json_encode([
    'status' => 'success',
    'message' => 'Attendance Marked Successfully!',
    'name' => $attendee['student_name'],
    'student_id' => $attendee['student_id'],
    'scanned_at' => $scanned_at
]);
exit;
