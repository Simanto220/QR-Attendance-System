<?php
// export.php - Download Attendance list as Excel / CSV file
require_once __DIR__ . '/db.php';
requireAdmin();

function sanitizeCsvCell($value): string {
    $str = (string)($value ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
}

$pdo = getDB();
$stmt = $pdo->query("
    SELECT a.id, a.student_name, a.student_id, a.email, a.qr_token,
           CASE WHEN a.is_present = 1 THEN 'Present' ELSE 'Absent' END as status,
           a.scanned_at, a.registered_at, e.title as event_title
    FROM attendees a
    JOIN events e ON a.event_id = e.id
    ORDER BY a.id ASC
");
$rows = $stmt->fetchAll();

// CSV Headers পাঠানো যাতে ব্রাউজার সরাসরি ডাউনলোড করে
$filename = "attendance_report_" . date('Y-m-d_His') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// UTF-8 BOM যাতে Windows Excel-এ বাংলা/ইউনিকোড ঠিকভাবে দেখায়
fwrite($output, "\xEF\xBB\xBF");

// এক্সেল কলামের শিরোনাম
fputcsv($output, ['ID', 'Student Name', 'Student ID', 'Email', 'QR Token', 'Attendance Status', 'Scanned Time', 'Registration Time', 'Event Title']);

// ডাটাবেসের তথ্য এক্সেলে রাইট করা (Formula Injection সুরক্ষিত)
foreach ($rows as $row) {
    fputcsv($output, [
        $row['id'],
        sanitizeCsvCell($row['student_name']),
        sanitizeCsvCell($row['student_id']),
        sanitizeCsvCell($row['email']),
        sanitizeCsvCell($row['qr_token']),
        $row['status'],
        $row['scanned_at'] ?? 'N/A',
        $row['registered_at'],
        sanitizeCsvCell($row['event_title']),
    ]);
}

fclose($output);
exit;
