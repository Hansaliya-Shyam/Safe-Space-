<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SAFE - Mental Health & Safety Platform</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="landing-page">
    <!-- Navigation -->
    <nav class="landing-navbar">
        <h1>SAFE</h1>
        <div class="nav-links">
            <?php if ($is_logged_in): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="signup.php">Sign Up</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <h2>Welcome to SAFE</h2>
        <p>Your Personal Mental Health and Safety Platform</p>
        <?php if (!$is_logged_in): ?>
            <div class="hero-buttons">
                <a href="login.php" class="btn-login">Login</a>
                <a href="signup.php" class="btn-signup">Create Account</a>
            </div>
        <?php else: ?>
            <div class="hero-buttons">
                <a href="dashboard.php" class="btn-login">Go to Dashboard</a>
            </div>
        <?php endif; ?>
    </section>

    <!-- Features Section -->
    <section class="features">
        <h2>Why Choose SAFE?</h2>
        <div class="features-grid">
            <div class="feature-card">
                <h3>Daily Assessments</h3>
                <p>Track your mental health with daily assessments and gain insights into your wellness patterns and trends.</p>
            </div>
            <div class="feature-card">
                <h3>Progress Tracking</h3>
                <p>Monitor your progress over time with comprehensive analytics and visual representations of your journey.</p>
            </div>
            <div class="feature-card">
                <h3>Private & Secure</h3>
                <p>Your data is encrypted and kept confidential. We prioritize your privacy and security above all.</p>
            </div>
            <div class="feature-card">
                <h3>Insights & Trends</h3>
                <p>Understand your patterns with intelligent analysis of your responses and behavioral trends.</p>
            </div>
            <div class="feature-card">
                <h3>Easy to Use</h3>
                <p>Simple and intuitive interface designed for everyone. No technical knowledge required.</p>
            </div>
            <div class="feature-card">
                <h3>Goal Setting</h3>
                <p>Set and track your wellness goals with actionable steps and regular reminders.</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2026 SAFE - Mental Health & Safety Platform. All rights reserved.</p>
    </footer>
</body>
</html>
