<?php
/**
 * Authentication & Session Helpers
 * Online Leave Application System
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── CSRF ────────────────────────────────────────────────────────────────────

/**
 * Generate and store a CSRF token in the session.
 */
function generateCSRF(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token against the session token.
 */
function verifyCSRF(string $token): bool {
    return isset($_SESSION['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Output a hidden CSRF input field.
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCSRF()) . '">';
}

// ─── STUDENT AUTH ─────────────────────────────────────────────────────────────

/**
 * Returns true if a student is logged in.
 */
function isStudentLoggedIn(): bool {
    return !empty($_SESSION['student_id']) && !empty($_SESSION['role']) && $_SESSION['role'] === 'student';
}

/**
 * Require student login. Redirects to login page if not authenticated.
 */
function requireStudent(): void {
    if (!isStudentLoggedIn()) {
        header('Location: /online-leave-application/student/login.php');
        exit();
    }
}

/**
 * Return the ID of the currently logged-in student.
 */
function studentId(): int {
    return (int)$_SESSION['student_id'];
}

// ─── TEACHER AUTH ─────────────────────────────────────────────────────────────

/**
 * Returns true if a teacher is logged in.
 */
function isTeacherLoggedIn(): bool {
    return !empty($_SESSION['teacher_id']) && !empty($_SESSION['role']) && $_SESSION['role'] === 'teacher';
}

/**
 * Require teacher login. Redirects to login page if not authenticated.
 */
function requireTeacher(): void {
    if (!isTeacherLoggedIn()) {
        header('Location: /online-leave-application/teacher/login.php');
        exit();
    }
}

/**
 * Return the ID of the currently logged-in teacher.
 */
function teacherId(): int {
    return (int)$_SESSION['teacher_id'];
}

// ─── SHARED ──────────────────────────────────────────────────────────────────

/**
 * Destroy session and redirect.
 */
function logoutAndRedirect(string $redirectTo = '/'): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: ' . $redirectTo);
    exit();
}

/**
 * Redirect if already logged in.
 */
function redirectIfLoggedIn(): void {
    if (isStudentLoggedIn()) {
        header('Location: /online-leave-application/student/dashboard.php');
        exit();
    }
    if (isTeacherLoggedIn()) {
        header('Location: /online-leave-application/teacher/dashboard.php');
        exit();
    }
}
