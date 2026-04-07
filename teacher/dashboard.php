<?php
/**
 * Teacher Dashboard
 * Online Leave Application System
 * - Tabs: Pending / Approved / Rejected
 * - Real-time updates via AJAX polling every 5 seconds
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireTeacher();

$tid = teacherId();

// Fetch teacher name
$stmt = $conn->prepare("SELECT name FROM teachers WHERE id = ?");
$stmt->bind_param('i', $tid);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Count pending leaves (for badge)
$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM leaves WHERE status = 'pending'");
$stmt->execute();
$pendingCount = (int)$stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

// Summary counts
$stmt = $conn->prepare(
    "SELECT
        SUM(status='pending')  AS pending,
        SUM(status='approved') AS approved,
        SUM(status='rejected') AS rejected,
        COUNT(*)               AS total
     FROM leaves"
);
$stmt->execute();
$counts = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Approved / Rejected leaves (static, loaded on page load)
$stmt = $conn->prepare(
    "SELECT l.*, s.name AS student_name, s.department,
            s.total_classes, s.classes_attended, t.name AS teacher_name
     FROM leaves l
     JOIN students s ON s.id = l.student_id
     LEFT JOIN teachers t ON t.id = l.teacher_id
     WHERE l.status IN ('approved','rejected')
     ORDER BY l.updated_at DESC"
);
$stmt->execute();
$decidedLeaves = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard – Leave System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/teacher.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand"><span>🎓</span><span>Leave System</span></div>
        <div class="nav-user">
            <span class="nav-role-badge teacher">Teacher</span>
            <span class="nav-name"><?= htmlspecialchars($teacher['name']) ?></span>
            <a href="attendance.php" class="btn btn-sm btn-outline">📅 Attendance</a>
            <a href="logout.php"    class="btn btn-sm btn-outline">Logout</a>
        </div>
    </nav>

    <div class="dashboard-layout">
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active">🏠 Dashboard</a></li>
                <li><a href="attendance.php">📅 Mark Attendance</a></li>
                <li><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <?= getFlash() ?>

            <div class="page-header">
                <h2>👨‍🏫 Teacher Dashboard</h2>
                <div class="realtime-indicator">
                    <span class="pulse-dot"></span> Live updates every 5s
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="teacher-stats">
                <div class="t-stat-card pending">
                    <div class="t-stat-value" id="pendingCount"><?= (int)$counts['pending'] ?></div>
                    <div class="t-stat-label">⏳ Pending</div>
                </div>
                <div class="t-stat-card approved">
                    <div class="t-stat-value"><?= (int)$counts['approved'] ?></div>
                    <div class="t-stat-label">✅ Approved</div>
                </div>
                <div class="t-stat-card rejected">
                    <div class="t-stat-value"><?= (int)$counts['rejected'] ?></div>
                    <div class="t-stat-label">❌ Rejected</div>
                </div>
                <div class="t-stat-card total">
                    <div class="t-stat-value"><?= (int)$counts['total'] ?></div>
                    <div class="t-stat-label">📋 Total</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tab-bar">
                <button class="tab-btn active" data-tab="pending">
                    ⏳ Pending
                    <span class="tab-badge" id="pendingBadge"><?= $pendingCount ?></span>
                </button>
                <button class="tab-btn" data-tab="decided">✅ Approved / ❌ Rejected</button>
            </div>

            <!-- Pending Tab (AJAX-driven) -->
            <div id="tab-pending" class="tab-content active">
                <div id="pendingLeavesList">
                    <!-- Populated by AJAX polling in teacher.js -->
                    <div class="loading-spinner">Loading...</div>
                </div>
            </div>

            <!-- Decided Tab -->
            <div id="tab-decided" class="tab-content">
                <?php if (empty($decidedLeaves)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📋</div>
                        <p>No approved or rejected leaves yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Dept.</th>
                                    <th>Type</th>
                                    <th>Dates</th>
                                    <th>Attendance</th>
                                    <th>Status</th>
                                    <th>Reviewed By</th>
                                    <th>Remark</th>
                                    <th>Doc</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($decidedLeaves as $l): ?>
                                <?php
                                    $lPct = $l['total_classes'] > 0
                                        ? round(($l['classes_attended'] / $l['total_classes']) * 100, 1)
                                        : 0;
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($l['student_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($l['department']) ?></td>
                                    <td><span class="leave-type-badge <?= $l['leave_type'] ?>"><?= ucfirst($l['leave_type']) ?></span></td>
                                    <td><?= formatDate($l['from_date']) ?> → <?= formatDate($l['to_date']) ?></td>
                                    <td>
                                        <div class="mini-progress">
                                            <div class="mini-progress-fill <?= $lPct>=75?'good':'low' ?>"
                                                 style="width:<?= min($lPct,100) ?>%"></div>
                                        </div>
                                        <small><?= $lPct ?>%</small>
                                    </td>
                                    <td><?= statusBadge($l['status']) ?></td>
                                    <td><?= htmlspecialchars($l['teacher_name'] ?? '—') ?></td>
                                    <td><?= $l['teacher_remark'] ? htmlspecialchars(mb_substr($l['teacher_remark'],0,50)) . '...' : '—' ?></td>
                                    <td>
                                        <?php if ($l['document_path']): ?>
                                            <a href="../<?= htmlspecialchars($l['document_path']) ?>" target="_blank" class="btn btn-sm btn-outline">📄</a>
                                        <?php else: ?>—<?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Approve / Reject Modal -->
    <div id="leaveModal" class="modal-overlay hidden">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalTitle">Review Leave Request</h3>
                <button class="modal-close" onclick="closeModal()">✕</button>
            </div>
            <div id="modalBody" class="modal-body">
                <!-- Filled by JS -->
            </div>
            <form id="leaveActionForm">
                <input type="hidden" id="actionLeaveId" name="leave_id">
                <input type="hidden" id="actionStatus"  name="status">
                <div class="form-group" id="remarkGroup">
                    <label for="teacherRemark">Remark <span id="remarkRequired" class="text-danger"></span></label>
                    <textarea id="teacherRemark" name="remark" class="form-control" rows="3"
                              placeholder="Enter your remark..."></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn" id="confirmActionBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/teacher.js"></script>
</body>
</html>
