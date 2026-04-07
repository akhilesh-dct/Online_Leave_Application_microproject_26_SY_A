 <?php
/**
 * Helper Functions
 * Online Leave Application System
 */

require_once __DIR__ . '/../config/db.php';

// ─── INPUT SANITIZATION ───────────────────────────────────────────────────────

/**
 * Sanitize a string value.
 */
function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

// ─── ATTENDANCE LOGIC ─────────────────────────────────────────────────────────

/**
 * Calculate attendance percentage from the students table.
 */
function calculateAttendancePercent(int $studentId): float {
    global $conn;
    $stmt = $conn->prepare("SELECT total_classes, classes_attended FROM students WHERE id = ?");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$result || $result['total_classes'] == 0) {
        return 0.0;
    }
    return round(($result['classes_attended'] / $result['total_classes']) * 100, 2);
}

/**
 * Check if a student is eligible to apply leave.
 *
 * Rules:
 *  - If attendance >= 75%  → always eligible.
 *  - If attendance < 75%   → only emergency leave is allowed.
 *
 * Returns ['eligible' => bool, 'percentage' => float, 'message' => string]
 */
function checkLeaveEligibility(int $studentId, string $leaveType): array {
    $pct = calculateAttendancePercent($studentId);

    if ($pct >= 75) {
        return ['eligible' => true, 'percentage' => $pct, 'message' => ''];
    }

    if ($leaveType === 'emergency') {
        return [
            'eligible'   => true,
            'percentage' => $pct,
            'message'    => 'Emergency leave granted despite low attendance (' . $pct . '%).'
        ];
    }

    return [
        'eligible'   => false,
        'percentage' => $pct,
        'message'    => 'Your attendance is ' . $pct . '% (below 75%). You can only apply for Emergency leave.'
    ];
}

// ─── OVERLAP CHECK ────────────────────────────────────────────────────────────

/**
 * Check if a student already has a leave application overlapping the given dates.
 * Excludes rejected leaves.
 */
function hasOverlappingLeave(int $studentId, string $fromDate, string $toDate): bool {
    global $conn;
    $sql = "SELECT id FROM leaves
            WHERE student_id = ?
              AND status != 'rejected'
              AND from_date <= ?
              AND to_date   >= ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iss', $studentId, $toDate, $fromDate);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

// ─── FILE UPLOAD ──────────────────────────────────────────────────────────────

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx']);
define('ALLOWED_MIME_TYPES', [
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
]);

/**
 * Handle a file upload.
 *
 * Returns ['success' => true, 'path' => 'uploads/filename.ext'] on success,
 *         ['success' => false, 'error' => 'message'] on failure.
 */
function handleFileUpload(array $file): array {
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload error (code: ' . ($file['error'] ?? '?') . ').'];
    }

    // Size check
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'error' => 'File size exceeds 5 MB limit.'];
    }

    // Extension check
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        return ['success' => false, 'error' => 'Invalid file type. Only PDF, DOC, DOCX are allowed.'];
    }

    // MIME type check (server-side validation)
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, ALLOWED_MIME_TYPES, true)) {
        return ['success' => false, 'error' => 'Invalid file MIME type detected.'];
    }

    // Create unique filename
    $newName   = 'leave_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath  = UPLOAD_DIR . $newName;

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['success' => false, 'error' => 'Failed to save the uploaded file.'];
    }

    return ['success' => true, 'path' => 'uploads/' . $newName];
}

// ─── LEAVE STATUS HELPERS ─────────────────────────────────────────────────────

/**
 * Return a Bootstrap-style badge HTML for leave status.
 */
function statusBadge(string $status): string {
    $map = [
        'pending'  => '<span class="badge badge-pending">Pending</span>',
        'approved' => '<span class="badge badge-approved">Approved</span>',
        'rejected' => '<span class="badge badge-rejected">Rejected</span>',
    ];
    return $map[$status] ?? '<span class="badge">Unknown</span>';
}

/**
 * Recalculate and update student's classes_attended from the attendance table.
 */
function recalculateAttendance(int $studentId): void {
    global $conn;
    $stmt = $conn->prepare(
        "UPDATE students
            SET classes_attended = (
                SELECT COUNT(*) FROM attendance
                WHERE student_id = ? AND status = 'present'
            ),
            total_classes = (
                SELECT COUNT(*) FROM attendance
                WHERE student_id = ?
            )
         WHERE id = ?"
    );
    $stmt->bind_param('iii', $studentId, $studentId, $studentId);
    $stmt->execute();
    $stmt->close();
}

// ─── DATE HELPERS ─────────────────────────────────────────────────────────────

/**
 * Count the number of calendar days in a leave range (inclusive).
 */
function leaveDays(string $from, string $to): int {
    $d1 = new DateTime($from);
    $d2 = new DateTime($to);
    return max(1, (int)$d1->diff($d2)->days + 1);
}

/**
 * Format a MySQL date string to d M Y (e.g., 27 Feb 2026).
 */
function formatDate(string $date): string {
    return date('d M Y', strtotime($date));
}

// ─── FLASH MESSAGES ──────────────────────────────────────────────────────────

/**
 * Set a flash message in the session.
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear a flash message, if present.
 * Returns HTML string or empty string.
 */
function getFlash(): string {
    if (!empty($_SESSION['flash'])) {
        $f   = $_SESSION['flash'];
        $type = htmlspecialchars($f['type']);
        $msg  = htmlspecialchars($f['message']);
        unset($_SESSION['flash']);
        return "<div class=\"alert alert-{$type}\">{$msg}</div>";
    }
    return '';
}
