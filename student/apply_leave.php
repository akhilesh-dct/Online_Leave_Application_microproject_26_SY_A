<?php
/**
 * Apply for Leave
 * Online Leave Application System
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireStudent();

$sid    = studentId();
$errors = [];
$pct    = calculateAttendancePercent($sid);

// Fetch student name for display
$stmt = $conn->prepare("SELECT name FROM students WHERE id = ?");
$stmt->bind_param('i', $sid);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $leaveType = sanitize($_POST['leave_type'] ?? '');
        $fromDate  = sanitize($_POST['from_date']  ?? '');
        $toDate    = sanitize($_POST['to_date']    ?? '');
        $reason    = sanitize($_POST['reason']     ?? '');

        // Validations
        if (!in_array($leaveType, ['normal', 'emergency']))
            $errors[] = 'Invalid leave type selected.';
        if (empty($fromDate) || empty($toDate))
            $errors[] = 'Please select both start and end dates.';
        if (!empty($fromDate) && !empty($toDate) && $fromDate > $toDate)
            $errors[] = 'End date must be on or after start date.';
        if (strlen($reason) < 10)
            $errors[] = 'Please enter a reason (at least 10 characters).';
        if ($leaveType === 'emergency' && strlen($reason) < 20)
            $errors[] = 'Emergency leave requires a detailed explanation (at least 20 characters).';

        // File validation
        $docPath = null;
        if (isset($_FILES['document']) && $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = handleFileUpload($_FILES['document']);
            if (!$uploadResult['success']) {
                $errors[] = $uploadResult['error'];
            } else {
                $docPath = $uploadResult['path'];
            }
        }

        if (empty($errors)) {
            // Eligibility check (75% rule)
            $elig = checkLeaveEligibility($sid, $leaveType);
            if (!$elig['eligible']) {
                $errors[] = $elig['message'];
            }
        }

        if (empty($errors)) {
            // Overlap check
            if (hasOverlappingLeave($sid, $fromDate, $toDate)) {
                $errors[] = 'You already have a leave application for overlapping dates.';
            }
        }

        if (empty($errors)) {
            $stmt = $conn->prepare(
                "INSERT INTO leaves (student_id, leave_type, from_date, to_date, reason, document_path, status)
                 VALUES (?,?,?,?,?,?,'pending')"
            );
            $stmt->bind_param('isssss', $sid, $leaveType, $fromDate, $toDate, $reason, $docPath);
            if ($stmt->execute()) {
                setFlash('success', 'Leave application submitted successfully! Awaiting teacher review.');
                header('Location: dashboard.php');
                exit();
            } else {
                $errors[] = 'Failed to submit application. Please try again.';
            }
            $stmt->close();
        }
    }
}

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply Leave – Leave System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand"><span>🎓</span><span>Leave System</span></div>
        <div class="nav-user">
            <span class="nav-role-badge student">Student</span>
            <span class="nav-name"><?= htmlspecialchars($student['name']) ?></span>
            <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
        </div>
    </nav>

    <div class="dashboard-layout">
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php">🏠 Dashboard</a></li>
                <li><a href="apply_leave.php" class="active">📝 Apply Leave</a></li>
                <li><a href="leave_history.php">📋 Leave History</a></li>
                <li><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <?= getFlash() ?>
            <div class="page-header">
                <h2>📝 Apply for Leave</h2>
                <p class="text-muted">Your attendance: <strong><?= $pct ?>%</strong>
                <?= $pct >= 75
                    ? ' <span class="badge badge-approved">Eligible</span>'
                    : ' <span class="badge badge-rejected">Below 75% – Emergency Only</span>'
                ?></p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul>
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card">
                <form method="POST" action="" enctype="multipart/form-data" id="leaveForm" novalidate>
                    <?= csrfField() ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="leave_type">Leave Type</label>
                            <select name="leave_type" id="leave_type" class="form-control" required>
                                <option value="">-- Select Type --</option>
                                <option value="normal"    <?= $pct < 75 ? 'disabled' : '' ?>>Normal Leave</option>
                                <option value="emergency">Emergency Leave</option>
                            </select>
                            <?php if ($pct < 75): ?>
                                <small class="form-hint warning">⚠ Attendance below 75% – Only Emergency leave available.</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="from_date">From Date</label>
                            <input type="date" id="from_date" name="from_date" class="form-control"
                                   min="<?= $today ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="to_date">To Date</label>
                            <input type="date" id="to_date" name="to_date" class="form-control"
                                   min="<?= $today ?>" required>
                        </div>
                    </div>
                    <div class="form-hint" id="leaveDaysInfo"></div>

                    <div class="form-group">
                        <label for="reason">Reason for Leave</label>
                        <textarea name="reason" id="reason" class="form-control" rows="4"
                                  placeholder="Describe the reason for your leave application..." required></textarea>
                        <small class="form-hint">Minimum 10 characters. For emergency leave, at least 20 characters.</small>
                    </div>

                    <div class="form-group">
                        <label for="document">Upload Leave Letter <span class="text-muted">(PDF, DOC, DOCX – max 5 MB)</span></label>
                        <div class="file-upload-zone" id="fileUploadZone">
                            <div class="file-upload-icon">📄</div>
                            <p>Drag &amp; drop your file here, or <strong>click to browse</strong></p>
                            <small>Allowed: PDF, DOC, DOCX &nbsp;|&nbsp; Max: 5 MB</small>
                            <input type="file" id="document" name="document"
                                   accept=".pdf,.doc,.docx" class="file-input">
                        </div>
                        <div id="filePreview" class="file-preview hidden"></div>
                    </div>

                    <div class="form-actions">
                        <a href="dashboard.php" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            🚀 Submit Application
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/student.js"></script>
</body>
</html>
