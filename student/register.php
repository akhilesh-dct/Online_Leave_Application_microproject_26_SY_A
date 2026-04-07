<?php
/**
 * Student Registration
 * Online Leave Application System
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

redirectIfLoggedIn();

$errors   = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $name       = sanitize($_POST['name']       ?? '');
        $email      = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password   = $_POST['password']   ?? '';
        $confirm    = $_POST['confirm']    ?? '';
        $department = sanitize($_POST['department'] ?? '');

        $formData = compact('name', 'email', 'department');

        // Validation
        if (strlen($name) < 2)            $errors[] = 'Full name must be at least 2 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (strlen($password) < 6)        $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm)        $errors[] = 'Passwords do not match.';
        if (empty($department))            $errors[] = 'Please enter your department.';

        if (empty($errors)) {
            // Check email uniqueness
            $stmt = $conn->prepare("SELECT id FROM students WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = 'An account with this email already exists.';
            }
            $stmt->close();
        }

        if (empty($errors)) {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt   = $conn->prepare(
                "INSERT INTO students (name, email, password, department) VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param('ssss', $name, $email, $hashed, $department);
            if ($stmt->execute()) {
                setFlash('success', 'Registration successful! Please login.');
                header('Location: login.php');
                exit();
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration – Leave System</title>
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
                <h1>Create Account</h1>
                <p>Join as a student to apply for leave</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" class="form-control"
                           value="<?= htmlspecialchars($formData['name'] ?? '') ?>"
                           placeholder="e.g. Rahul Sharma" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?= htmlspecialchars($formData['email'] ?? '') ?>"
                           placeholder="you@college.edu" required>
                </div>

                <div class="form-group">
                    <label for="department">Department</label>
                    <input type="text" id="department" name="department" class="form-control"
                           value="<?= htmlspecialchars($formData['department'] ?? '') ?>"
                           placeholder="e.g. Computer Science" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password"
                               class="form-control" placeholder="Min. 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm">Confirm Password</label>
                        <input type="password" id="confirm" name="confirm"
                               class="form-control" placeholder="Repeat password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Create Account</button>
            </form>

            <p class="auth-footer">Already have an account? <a href="login.php">Login here</a></p>
            <p class="auth-footer"><a href="../index.php">← Back to Home</a></p>
        </div>
    </div>
    <script src="../assets/js/main.js"></script>
</body>
</html>
