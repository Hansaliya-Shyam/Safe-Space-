<?php
session_start();

if (!isset($_SESSION['active_admin'])) {
    header('Location: login.php');
    exit;
}

$activeAdmin = $_SESSION['active_admin'];

require_once __DIR__ . '/includes/firestore_dashboard_metrics.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Admin Dashboard - Assessment Engagement</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="dashboard-page">
    <!-- NAVBAR -->
    <header class="navbar">
        <button class="sidebar-toggle-btn logo-toggle" id="sidebarToggleNav" aria-label="Toggle Sidebar">
            <img src="assets/Images/Logo.jpeg" alt="SafeSpace">
        </button>
        <div class="navbar-content">
            <h1>VIT Bhopal Admin Panel</h1>
            <p>SafeSpace</p>
        </div>
        <form method="post" action="logout.php">
            <button type="submit" class="btn-logout">Logout</button>
        </form>
    </header>

    <!-- SIDEBAR MENU -->
    <div class="dashboard-wrapper">
        <aside class="sidebar portfolio-sidebar">
            <div class="sidebar-top">
                <button class="toggle-sidebar" id="sidebarToggle" aria-label="Close Sidebar">X</button>
            </div>
            <ul class="sidebar-menu nav-items">
                <span class="sidebar-menu-label">Dashboard</span>
                <li><a href="dashboard-overview.php"><img class="nav-icon" src="assets/Images/Overview.png" alt="Overview"><span class="nav-text">Overview</span></a></li>
                
                <span class="sidebar-menu-label">Analytics</span>
                <li><a href="dashboard-growth.php"><img class="nav-icon" src="assets/Images/Registration.png" alt="Registrations"><span class="nav-text">User Growth & Registrations</span></a></li>
                <li><a href="dashboard-engagement.php" class="active"><img class="nav-icon" src="assets/Images/Assessment_Engagement.png" alt="Engagement"><span class="nav-text">Assessment Engagement</span></a></li>
                <li><a href="dashboard-trends.php"><img class="nav-icon" src="assets/Images/Analysis.png" alt="Trends"><span class="nav-text">Mental-Health Trends & Analysis</span></a></li>
                
                <span class="sidebar-menu-label">Department Analytics</span>
                <li><a href="dashboard-department-analytics.php"><img class="nav-icon" src="assets/Images/Department.png" alt="Department"><span class="nav-text">Department wise Analytics</span></a></li>
                
                <span class="sidebar-menu-label">General</span>
                <li><a href="dashboard.php"><img class="nav-icon" src="assets/Images/home.png" alt="Home"><span class="nav-text">Dashboard Home</span></a></li>
                <li><a href="logout.php"><img class="nav-icon" src="assets/Images/logout.png" alt="Logout"><span class="nav-text">Logout</span></a></li>
            </ul>
            <div class="profile">
                <div class="avatar"><img src="assets/Images/Admin.png" alt="Admin"></div>
                <span>Admin</span>
            </div>
        </aside>

        <!-- MAIN DASHBOARD -->
        <main class="dashboard">
            <!-- SECTION 3: ENGAGEMENT CHARTS -->
            <section class="engagement-section">
                <h2>Assessment Engagement</h2>

                <!-- Metric 4a: Daily Assessment Activity -->
                <div class="chart-card">
                    <h3>Daily Assessment Activity (Last 10 Days)</h3>
                    <div class="chart stepped-chart">
                        <?php foreach ($assessmentsPerDay as $day => $count): ?>
                            <div class="step-bar">
                                <div class="step-fill" style="height: <?php echo ($count / $maxDailyAssessments) * 100; ?>%;"></div>
                                <div class="step-label"><?php echo $day; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Metric 4b: Weekly Assessment Activity -->
                <div class="chart-card">
                    <h3>Weekly Assessment Trend (Last 12 Weeks)</h3>
                    <div class="chart stepped-chart">
                        <?php foreach ($assessmentsPerWeek as $week => $count): ?>
                            <div class="step-bar">
                                <div class="step-fill" style="height: <?php echo ($count / $maxWeeklyAssessments) * 100; ?>%;"></div>
                                <div class="step-label"><?php echo $week; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Metric 4c: Monthly Assessment Volume -->
                <div class="chart-card full-width">
                    <h3>Monthly Assessment Volume (Last 12 Months)</h3>
                    <div class="chart vertical-bar-chart wide">
                        <?php foreach ($assessmentsPerMonth as $month => $count): ?>
                            <div class="bar-wrapper">
                                <div class="bar-container">
                                    <div class="bar" style="height: <?php echo ($count / $maxMonthlyAssessments) * 100; ?>%;"></div>
                                </div>
                                <div class="bar-label"><?php echo $month; ?></div>
                                <div class="bar-value"><?php echo $count; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="assets/app.js"></script>
    <script>
        function toggleDropdown(button) {
            const menu = button.nextElementSibling;
            button.classList.toggle('active');
            menu.classList.toggle('show');
        }
    </script>
</body>
</html>
