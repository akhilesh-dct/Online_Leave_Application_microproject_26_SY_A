<?php
/**
 * Student Leave History
 * Online Leave Application System
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireStudent();

$sid = studentId();

// Fetch student name
$stmt = $conn->prepare("SELECT name FROM students WHERE id = ?");
$stmt->bind_param('i', $sid);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Status filter
$statusFilter = $_GET['status'] ?? 'all';
$allowed = ['all', 'pending', 'approved', 'rejected'];
if (!in_array($statusFilter, $allowed)) $statusFilter = 'all';

// Build query
if ($statusFilter === 'all') {
    $stmt = $conn->prepare(
        "SELECT l.*, t.name AS teacher_name
         FROM leaves l
         LEFT JOIN teachers t ON t.id = l.teacher_id
         WHERE l.student_id = ?
         ORDER BY l.applied_at DESC"
    );
    $stmt->bind_param('i', $sid);
} else {
    $stmt = $conn->prepare(
        "SELECT l.*, t.name AS teacher_name
         FROM leaves l
         LEFT JOIN teachers t ON t.id = l.teacher_id
         WHERE l.student_id = ? AND l.status = ?
         ORDER BY l.applied_at DESC"
    );
    $stmt->bind_param('is', $sid, $statusFilter);
}
$stmt->execute();
$leaves = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pct = calculateAttendancePercent($sid);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave History – Leave System</title>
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
                <li><a href="apply_leave.php">📝 Apply Leave</a></li>
                <li><a href="leave_history.php" class="active">📋 Leave History</a></li>
                <li><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <?= getFlash() ?>

            <div class="page-header">
                <h2>📋 Leave History</h2>
                <a href="apply_leave.php" class="btn btn-primary">+ New Application</a>
            </div>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <a href="?status=all"      class="filter-tab <?= $statusFilter==='all'      ? 'active' : '' ?>">All</a>
                <a href="?status=pending"  class="filter-tab pending <?= $statusFilter==='pending'  ? 'active' : '' ?>">Pending</a>
                <a href="?status=approved" class="filter-tab approved <?= $statusFilter==='approved' ? 'active' : '' ?>">Approved</a>
                <a href="?status=rejected" class="filter-tab rejected <?= $statusFilter==='rejected' ? 'active' : '' ?>">Rejected</a>
            </div>

            <div class="card">
                <?php if (empty($leaves)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📄</div>
                        <p>No leave applications found.<br>
                           <a href="apply_leave.php">Apply for leave →</a>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Type</th>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Days</th>
                                    <th>Document</th>
                                    <th>Status</th>
                                    <th>Reviewed By</th>
                                    <th>Remark</th>
                                    <th>Applied</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leaves as $i => $leave): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><span class="leave-type-badge <?= $leave['leave_type'] ?>"><?= ucfirst($leave['leave_type']) ?></span></td>
                                    <td><?= formatDate($leave['from_date']) ?></td>
                                    <td><?= formatDate($leave['to_date']) ?></td>
                                    <td><?= leaveDays($leave['from_date'], $leave['to_date']) ?></td>
                                    <td>
                                        <?php if ($leave['document_path']): ?>
                                            <a href="../<?= htmlspecialchars($leave['document_path']) ?>"
                                               target="_blank" class="btn btn-sm btn-outline">📄 View</a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= statusBadge($leave['status']) ?></td>
                                    <td><?= $leave['teacher_name'] ? htmlspecialchars($leave['teacher_name']) : '<span class="text-muted">—</span>' ?></td>
                                    <td>
                                        <?php if ($leave['teacher_remark']): ?>
                                            <span class="remark-text" title="<?= htmlspecialchars($leave['teacher_remark']) ?>">
                                                <?= htmlspecialchars(mb_substr($leave['teacher_remark'], 0, 40)) ?>...
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d M Y', strtotime($leave['applied_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script src="../assets/js/main.js"></script>
</body>
</html>
