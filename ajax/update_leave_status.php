<?php
/**
 * AJAX: Update Leave Status (Approve / Reject)
 * POST params: leave_id, status (approved|rejected), remark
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

$leaveId = (int)($_POST['leave_id'] ?? 0);
$status  = sanitize($_POST['status'] ?? '');
$remark  = sanitize($_POST['remark'] ?? '');
$tid     = teacherId();

// Validate
if ($leaveId <= 0 || !in_array($status, ['approved', 'rejected'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid parameters.']);
    exit();
}

// Reject requires a remark
if ($status === 'rejected' && strlen(trim($remark)) < 3) {
    echo json_encode(['error' => 'Please provide a remark when rejecting a leave.']);
    exit();
}

// Ensure the leave exists and is still pending
$stmt = $conn->prepare("SELECT id, student_id FROM leaves WHERE id = ? AND status = 'pending'");
$stmt->bind_param('i', $leaveId);
$stmt->execute();
$leave = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$leave) {
    echo json_encode(['error' => 'Leave request not found or already processed.']);
    exit();
}

// Update status
$stmt = $conn->prepare(
    "UPDATE leaves SET status = ?, teacher_id = ?, teacher_remark = ?, updated_at = NOW()
     WHERE id = ?"
);
$stmt->bind_param('sisi', $status, $tid, $remark, $leaveId);

if ($stmt->execute()) {
    $stmt->close();
    // If approved, optionally mark the leave days in attendance
    if ($status === 'approved') {
        $stmtL = $conn->prepare("SELECT from_date, to_date, student_id FROM leaves WHERE id = ?");
        $stmtL->bind_param('i', $leaveId);
        $stmtL->execute();
        $leaveDet = $stmtL->get_result()->fetch_assoc();
        $stmtL->close();

        if ($leaveDet) {
            $from  = new DateTime($leaveDet['from_date']);
            $to    = new DateTime($leaveDet['to_date']);
            $sid   = $leaveDet['student_id'];
            $interval = new DateInterval('P1D');
            $period = new DatePeriod($from, $interval, $to->modify('+1 day'));

            foreach ($period as $day) {
                $dateStr = $day->format('Y-m-d');
                $stmtA = $conn->prepare(
                    "INSERT INTO attendance (student_id, date, status, marked_by)
                     VALUES (?, ?, 'leave', ?)
                     ON DUPLICATE KEY UPDATE status = 'leave', marked_by = ?"
                );
                $stmtA->bind_param('isii', $sid, $dateStr, $tid, $tid);
                $stmtA->execute();
                $stmtA->close();
            }
            // Recalculate attendance totals
            recalculateAttendance($sid);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Leave ' . $status . ' successfully.']);
} else {
    echo json_encode(['error' => 'Database error. Please try again.']);
}
