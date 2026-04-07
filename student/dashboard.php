<?php
/**
 * Student Dashboard
 * Online Leave Application System
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireStudent();

$sid = studentId();

// Fetch student info
$stmt = $conn->prepare("SELECT name, department, total_classes, classes_attended FROM students WHERE id = ?");
$stmt->bind_param('i', $sid);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Attendance percentage
$pct    = calculateAttendancePercent($sid);
$eligible = $pct >= 75;

// Leave counts
$stmt = $conn->prepare(
    "SELECT
        SUM(status = 'pending')  AS pending,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected,
        COUNT(*)                 AS total
     FROM leaves WHERE student_id = ?"
);
$stmt->bind_param('i', $sid);
$stmt->execute();
$counts = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Recent leaves (last 5)
$stmt = $conn->prepare(
    "SELECT id, leave_type, from_date, to_date, status, applied_at
     FROM leaves WHERE student_id = ?
     ORDER BY applied_at DESC LIMIT 5"
);
$stmt->bind_param('i', $sid);
$stmt->execute();
$recentLeaves = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard – Leave System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-brand">
            <span>🎓</span>
            <span>Leave System</span>
        </div>
        <div class="nav-user">
            <span class="nav-role-badge student">Student</span>
            <span class="nav-name"><?= htmlspecialchars($student['name']) ?></span>
            <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
        </div>
    </nav>

    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active">🏠 Dashboard</a></li>
                <li><a href="apply_leave.php">📝 Apply Leave</a></li>
                <li><a href="leave_history.php">📋 Leave History</a></li>
                <li><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <?= getFlash() ?>

            <div class="page-header">
                <h2>Welcome, <?= htmlspecialchars(explode(' ', $student['name'])[0]) ?>! 👋</h2>
                <p class="text-muted">Department: <?= htmlspecialchars($student['department']) ?></p>
            </div>

            <!-- Attendance Card -->
            <div class="stats-grid">
                <div class="stat-card attendance-card">
                    <div class="stat-card-header">
                        <span class="stat-icon">📊</span>
                        <h3>Attendance</h3>
                    </div>
                    <div class="attendance-percentage" id="attendancePct" data-pct="<?= $pct ?>">
                        <?= $pct ?>%
                    </div>
                    <div class="progress-bar-wrap">
                        <div class="progress-bar">
                            <div class="progress-fill <?= $pct >= 75 ? 'good' : 'low' ?>"
                                 style="width: 0%"
                                 data-target="<?= min($pct, 100) ?>"></div>
                        </div>
                        <div class="progress-labels">
                            <span><?= $student['classes_attended'] ?> attended</span>
                            <span><?= $student['total_classes'] ?> total</span>
                        </div>
                    </div>
                    <?php if ($eligible): ?>
                        <div class="eligibility-badge eligible">✅ Eligible for Leave</div>
                    <?php else: ?>
                        <div class="eligibility-badge ineligible">⚠️ Below 75% – Emergency Only</div>
                    <?php endif; ?>
                </div>

                <!-- Leave Summary Cards -->
                <div class="mini-stats">
                    <div class="mini-stat pending">
                        <div class="mini-stat-value"><?= (int)$counts['pending'] ?></div>
                        <div class="mini-stat-label">Pending</div>
                    </div>
                    <div class="mini-stat approved">
                        <div class="mini-stat-value"><?= (int)$counts['approved'] ?></div>
                        <div class="mini-stat-label">Approved</div>
                    </div>
                    <div class="mini-stat rejected">
                        <div class="mini-stat-value"><?= (int)$counts['rejected'] ?></div>
                        <div class="mini-stat-label">Rejected</div>
                    </div>
                    <div class="mini-stat total">
                        <div class="mini-stat-value"><?= (int)$counts['total'] ?></div>
                        <div class="mini-stat-label">Total Applied</div>
                    </div>
                </div>
            </div>

            <!-- Quick Apply CTA -->
            <div class="quick-apply-banner">
                <div>
                    <strong>Need to apply leave?</strong>
                    <span class="text-muted"> Upload your leave letter and get it approved online.</span>
                </div>
                <a href="apply_leave.php" class="btn btn-primary">📝 Apply Now</a>
            </div>

            <!-- Recent Leaves -->
            <div class="card">
                <div class="card-header">
                    <h3>Recent Leave Applications</h3>
                    <a href="leave_history.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <?php if (empty($recentLeaves)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📋</div>
                        <p>No leave applications yet.<br>
                           <a href="apply_leave.php">Apply for your first leave →</a>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Applied On</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentLeaves as $leave): ?>
                                    <tr>
                                        <td><span class="leave-type-badge <?= $leave['leave_type'] ?>"><?= ucfirst($leave['leave_type']) ?></span></td>
                                        <td><?= formatDate($leave['from_date']) ?></td>
                                        <td><?= formatDate($leave['to_date']) ?></td>
                                        <td><?= date('d M Y', strtotime($leave['applied_at'])) ?></td>
                                        <td><?= statusBadge($leave['status']) ?></td>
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
    <script src="../assets/js/student.js"></script>
</body>
</html>
