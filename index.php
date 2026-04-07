<?php
/**
 * index.php — Landing Page
 * Online Leave Application System
 */
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to proper dashboard
redirectIfLoggedIn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Leave Application System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .landing-hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--bg-dark) 0%, #0f1f3d 100%);
            position: relative;
            overflow: hidden;
        }
        .landing-hero::before {
            content: '';
            position: absolute;
            width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(99,102,241,0.15) 0%, transparent 70%);
            top: -100px; right: -100px;
            border-radius: 50%;
            pointer-events: none;
        }
        .landing-hero::after {
            content: '';
            position: absolute;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(16,185,129,0.1) 0%, transparent 70%);
            bottom: -80px; left: -80px;
            border-radius: 50%;
            pointer-events: none;
        }
        .hero-content {
            text-align: center;
            z-index: 1;
            padding: 2rem;
            max-width: 560px;
        }
        .hero-icon {
            width: 80px; height: 80px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            box-shadow: 0 8px 32px rgba(99,102,241,0.4);
        }
        .hero-title {
            font-size: 2.4rem;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.2;
            margin-bottom: 0.75rem;
        }
        .hero-subtitle {
            font-size: 1.05rem;
            color: var(--text-secondary);
            margin-bottom: 2.5rem;
            line-height: 1.6;
        }
        .role-cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
        }
        .role-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 2rem 1.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
        }
        .role-card:hover {
            border-color: var(--primary);
            transform: translateY(-4px);
            box-shadow: 0 16px 40px rgba(99,102,241,0.2);
        }
        .role-card-icon {
            width: 56px; height: 56px;
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.6rem;
        }
        .role-card.student .role-card-icon { background: rgba(16,185,129,0.15); }
        .role-card.teacher .role-card-icon { background: rgba(99,102,241,0.15); }
        .role-card-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        .role-card-sub {
            font-size: 0.82rem;
            color: var(--text-secondary);
            text-align: center;
        }
        .role-card-btn {
            margin-top: 0.5rem;
            padding: 0.45rem 1.2rem;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: opacity 0.2s;
        }
        .role-card.student .role-card-btn { background: var(--success); color: #fff; }
        .role-card.teacher .role-card-btn { background: var(--primary); color: #fff; }
        .role-card:hover .role-card-btn { opacity: 0.9; }
        .footer-note {
            margin-top: 2rem;
            font-size: 0.78rem;
            color: var(--text-muted);
        }
    </style>
</head>
<body>
    <main class="landing-hero">
        <div class="hero-content">
            <div class="hero-icon">🎓</div>
            <h1 class="hero-title">Online Leave<br>Application System</h1>
            <p class="hero-subtitle">A smart, paperless leave management platform for students and teachers. Apply, review, and track leaves all in one place.</p>

            <div class="role-cards">
                <!-- Student Card -->
                <a href="student/login.php" class="role-card student">
                    <div class="role-card-icon">🧑‍🎓</div>
                    <div class="role-card-title">Student</div>
                    <div class="role-card-sub">Apply for leave, track status &amp; view attendance</div>
                    <span class="role-card-btn">Login / Register</span>
                </a>

                <!-- Teacher Card -->
                <a href="teacher/login.php" class="role-card teacher">
                    <div class="role-card-icon">👨‍🏫</div>
                    <div class="role-card-title">Teacher</div>
                    <div class="role-card-sub">Review, approve/reject leaves &amp; mark attendance</div>
                    <span class="role-card-btn">Teacher Login</span>
                </a>
            </div>

            <p class="footer-note">© 2026 College Leave Management System &nbsp;·&nbsp; Academic Mini Project</p>
        </div>
    </main>
</body>
</html>
