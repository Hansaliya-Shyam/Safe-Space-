<?php
session_start();

if (!isset($_SESSION['active_admin'])) {
    header('Location: login.php');
    exit;
}

$activeAdmin = $_SESSION['active_admin'];

// Registered Users by Department
$departmentUsers = [
    'Engineering' => 520,
    'Science' => 310,
    'Arts' => 260,
    'Commerce' => 190,
    'Medical' => 140,
    'Law' => 95,
    'Management' => 170,
    'Technology' => 210,
];

$maxUsers = max($departmentUsers);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Admin Dashboard - Registered Users Department wise</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="dashboard-page department-dropdown-page department-users-page">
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
                <li><a href="dashboard-engagement.php"><img class="nav-icon" src="assets/Images/Assessment_Engagement.png" alt="Engagement"><span class="nav-text">Assessment Engagement</span></a></li>
                <li><a href="dashboard-trends.php"><img class="nav-icon" src="assets/Images/Analysis.png" alt="Trends"><span class="nav-text">Mental-Health Trends & Analysis</span></a></li>
                
                <span class="sidebar-menu-label">Department Analytics</span>
                <li>
                    <button class="dropdown-toggle active" onclick="toggleDropdown(this)">
                        <img class="nav-icon" src="assets/Images/Department.png" alt="Department">
                        <span class="nav-text">Department wise Analytics</span>
                    </button>
                    <ul class="dropdown-menu show">
                        <li><a href="dashboard-department-list.php"><img class="nav-icon" src="assets/Images/Department.png" alt="Departments"><span class="nav-text">List of Department</span></a></li>
                        <li><a href="dashboard-department-semester.php"><img class="nav-icon" src="assets/Images/Overview.png" alt="Semester"><span class="nav-text">Semester</span></a></li>
                        <li><a href="dashboard-department-users.php" class="active"><img class="nav-icon" src="assets/Images/Admin.png" alt="Users"><span class="nav-text">Registered Users Department wise</span></a></li>
                    </ul>
                </li>
                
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
            <section class="kpi-section">
                <h2>Registered Users by Department</h2>
                
                <div class="chart-card">
                    <h3>Department wise User Distribution</h3>
                    <?php foreach ($departmentUsers as $dept => $count): ?>
                        <div class="h-bar-wrapper">
                            <div class="h-bar-label"><?php echo $dept; ?></div>
                            <div class="h-bar-container">
                                <div class="h-bar" style="width: <?php echo ($count / $maxUsers) * 100; ?>%;"></div>
                            </div>
                            <div class="h-bar-value"><?php echo $count; ?></div>
                        </div>
                    <?php endforeach; ?>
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
