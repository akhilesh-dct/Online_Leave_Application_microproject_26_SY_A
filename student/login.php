<?php
/**
 * Student Login
 * Online Leave Application System
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

redirectIfLoggedIn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $email    = filter_var(trim($_POST['email']    ?? ''), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } else {
            $stmt = $conn->prepare("SELECT id, name, password FROM students WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $student = $result->fetch_assoc();
            $stmt->close();

            if ($student && password_verify($password, $student['password'])) {
                // Regenerate session ID on login (session fixation prevention)
                session_regenerate_id(true);
                $_SESSION['student_id']   = $student['id'];
                $_SESSION['student_name'] = $student['name'];
                $_SESSION['role']         = 'student';

                header('Location: dashboard.php');
                exit();
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login – Leave System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-icon">🧑‍🎓</div>
                <h1>Student Login</h1>
                <p>Sign in to manage your leave applications</p>
            </div>

            <?= getFlash() ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="you@college.edu" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Your password" required>
                </div>

                <button type="submit" class="btn btn-success btn-full">Login</button>
            </form>

            <p class="auth-footer">New student? <a href="register.php">Create an account</a></p>
            <p class="auth-footer"><a href="../index.php">← Back to Home</a></p>

            <div class="demo-creds">
                <strong>Demo Credentials:</strong><br>
                Email: rahul@student.com &nbsp;|&nbsp; Password: student123
            </div>
        </div>
    </div>
    <script src="../assets/js/main.js"></script>
</body>
</html>
