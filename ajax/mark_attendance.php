<?php
/**
 * AJAX: Mark / Update Attendance for a Student on a Date
 * POST params: student_id, date (Y-m-d), status (present|absent|leave)
 * Returns updated attendance percentage.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isTeacherLoggedIn()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$studentId = (int)($_POST['student_id'] ?? 0);
$date      = sanitize($_POST['date']      ?? '');
$status    = sanitize($_POST['status']    ?? '');
$tid       = teacherId();

// Validate inputs
if ($studentId <= 0) {
    echo json_encode(['error' => 'Invalid student ID.']);
    exit();
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['error' => 'Invalid date format.']);
    exit();
}
if (!in_array($status, ['present', 'absent', 'leave'], true)) {
    echo json_encode(['error' => 'Invalid attendance status.']);
    exit();
}

// Upsert attendance record
$stmt = $conn->prepare(
    "INSERT INTO attendance (student_id, date, status, marked_by)
     VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by), updated_at = NOW()"
);
$stmt->bind_param('issi', $studentId, $date, $status, $tid);

if ($stmt->execute()) {
    $stmt->close();

    // Recalculate attendance in students table
    recalculateAttendance($studentId);

    // Fetch updated percentage
    $newPct = calculateAttendancePercent($studentId);

    echo json_encode([
        'success'    => true,
        'message'    => 'Attendance marked as ' . ucfirst($status) . '.',
        'new_status' => $status,
        'percentage' => $newPct,
    ]);
} else {
    echo json_encode(['error' => 'Failed to mark attendance. Please try again.']);
}
