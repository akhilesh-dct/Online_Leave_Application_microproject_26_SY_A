<?php
/**
 * AJAX: Get Pending Leave Requests
 * Returns JSON array of all pending leaves for teacher dashboard polling.
 *
 * Called every 5 seconds by teacher.js
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Only accessible to logged-in teachers
if (!isTeacherLoggedIn()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$stmt = $conn->prepare(
    "SELECT l.id, l.leave_type, l.from_date, l.to_date, l.reason, l.document_path,
            l.applied_at, l.status,
            s.id AS student_id, s.name AS student_name, s.department,
            s.total_classes, s.classes_attended
     FROM leaves l
     JOIN students s ON s.id = l.student_id
     WHERE l.status = 'pending'
     ORDER BY l.applied_at ASC"
);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate attendance percentage for each student
$result = [];
foreach ($rows as $row) {
    $pct = $row['total_classes'] > 0
        ? round(($row['classes_attended'] / $row['total_classes']) * 100, 1)
        : 0;

    $result[] = [
        'id'           => $row['id'],
        'student_id'   => $row['student_id'],
        'student_name' => $row['student_name'],
        'department'   => $row['department'],
        'leave_type'   => $row['leave_type'],
        'from_date'    => $row['from_date'],
        'to_date'      => $row['to_date'],
        'reason'       => $row['reason'],
        'document_path'=> $row['document_path'],
        'applied_at'   => $row['applied_at'],
        'attendance_pct' => $pct,
        'eligible'     => $pct >= 75,
    ];
}

echo json_encode(['success' => true, 'data' => $result, 'count' => count($result)]);
