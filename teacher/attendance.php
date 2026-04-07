<?php
/**
 * Teacher – Mark/View Attendance
 * Online Leave Application System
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

// Selected date (default: today)
$selectedDate = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'])
    ? $_GET['date']
    : date('Y-m-d');

// Fetch all students with their attendance for the selected date
$stmt = $conn->prepare(
    "SELECT s.id, s.name, s.department, s.total_classes, s.classes_attended,
            a.status AS att_status, a.id AS att_id
     FROM students s
     LEFT JOIN attendance a ON a.student_id = s.id AND a.date = ?
     ORDER BY s.name ASC"
);
$stmt->bind_param('s', $selectedDate);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance – Leave System</title>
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
            <a href="dashboard.php" class="btn btn-sm btn-outline">← Dashboard</a>
            <a href="logout.php"    class="btn btn-sm btn-outline">Logout</a>
        </div>
    </nav>

    <div class="dashboard-layout">
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php">🏠 Dashboard</a></li>
                <li><a href="attendance.php" class="active">📅 Mark Attendance</a></li>
                <li><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <?= getFlash() ?>

            <div class="page-header">
                <h2>📅 Mark Attendance</h2>
                <div class="date-picker-wrap">
                    <label for="attendanceDate">Select Date:</label>
                    <input type="date" id="attendanceDate" class="form-control date-input"
                           max="<?= date('Y-m-d') ?>" value="<?= $selectedDate ?>">
                </div>
            </div>

            <div class="card" id="attendanceCard">
                <div class="card-header">
                    <h3>📋 Students – <?= date('d M Y', strtotime($selectedDate)) ?></h3>
                    <div class="att-legend">
                        <span class="att-pill present">Present</span>
                        <span class="att-pill absent">Absent</span>
                        <span class="att-pill leave">Leave</span>
                    </div>
                </div>

                <?php if (empty($students)): ?>
                    <div class="empty-state"><p>No students found.</p></div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table" id="attendanceTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Student</th>
                                    <th>Department</th>
                                    <th>Attendance %</th>
                                    <th>Today's Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($students as $i => $s): ?>
                                <?php
                                    $sPct = $s['total_classes'] > 0
                                        ? round(($s['classes_attended'] / $s['total_classes']) * 100, 1)
                                        : 0;
                                    $currentStatus = $s['att_status'] ?? null;
                                ?>
                                <tr id="row-<?= $s['id'] ?>">
                                    <td><?= $i + 1 ?></td>
                                    <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($s['department']) ?></td>
                                    <td>
                                        <div class="mini-progress">
                                            <div class="mini-progress-fill <?= $sPct >= 75 ? 'good' : 'low' ?>"
                                                 style="width: <?= min($sPct, 100) ?>%"></div>
                                        </div>
                                        <small id="pct-<?= $s['id'] ?>"><?= $sPct ?>%</small>
                                    </td>
                                    <td id="status-<?= $s['id'] ?>">
                                        <?php if ($currentStatus): ?>
                                            <span class="att-pill <?= $currentStatus ?>"><?= ucfirst($currentStatus) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Not marked</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="att-actions">
                                        <button class="att-btn present"
                                                onclick="markAttendance(<?= $s['id'] ?>, 'present', '<?= $selectedDate ?>')">
                                            ✓ Present
                                        </button>
                                        <button class="att-btn absent"
                                                onclick="markAttendance(<?= $s['id'] ?>, 'absent', '<?= $selectedDate ?>')">
                                            ✗ Absent
                                        </button>
                                        <button class="att-btn leave"
                                                onclick="markAttendance(<?= $s['id'] ?>, 'leave', '<?= $selectedDate ?>')">
                                            📋 Leave
                                        </button>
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

    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/attendance.js"></script>
</body>
</html>
