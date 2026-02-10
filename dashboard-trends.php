<?php
session_start();

if (!isset($_SESSION['active_admin'])) {
    header('Location: login.php');
    exit;
}

$activeAdmin = $_SESSION['active_admin'];

require_once __DIR__ . '/includes/firestore_dashboard_metrics.php';

$examTrend = [
    'Exam Period' => 62,
    'Non-Exam Period' => 75,
];

$seasonalTrend = [
    'Spring' => 72,
    'Summer' => 67,
    'Autumn' => 70,
    'Winter' => 74,
];

$maxScore = 100;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Admin Dashboard - Mental Health Trends</title>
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
                <li><a href="dashboard-engagement.php"><img class="nav-icon" src="assets/Images/Assessment_Engagement.png" alt="Engagement"><span class="nav-text">Assessment Engagement</span></a></li>
                <li><a href="dashboard-trends.php" class="active"><img class="nav-icon" src="assets/Images/Analysis.png" alt="Trends"><span class="nav-text">Mental-Health Trends & Analysis</span></a></li>
                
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
            <!-- SECTION 4: MENTAL-HEALTH INSIGHTS -->
            <section class="mental-health-section">
                <h2>Mental-Health Trends & Analysis</h2>

                <!-- Metric 6: Average Score Trend Over Time -->
                <div class="chart-card full-width">
                    <h3>Average Mental-Health Score Trend (0-100)</h3>
                    <div class="chart score-grid">
                        <?php 
                        $totalScores = count($scoresByMonth);
                        $padCount = max(0, 20 - $totalScores);
                        foreach ($scoresByMonth as $month => $score):
                        ?>
                            <div class="score-cell">
                                <div class="score-month"><?php echo $month; ?></div>
                                <div class="score-value"><?php echo $score; ?></div>
                            </div>
                        <?php endforeach; ?>
                        <?php for ($i = 0; $i < $padCount; $i++): ?>
                            <div class="score-cell score-empty"></div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Metric 7: Semester Comparison -->
                <div class="chart-card">
                    <h3>Semester-Wise Comparison</h3>

                    <!-- Odd Semesters Line Chart -->
                    <div class="chart line-chart">
                        <h4>Odd Semesters</h4>
                        <?php
                            $oddLabels = array_keys($oddSemesterTrend);
                            $oddValues = array_values($oddSemesterTrend);
                            $oddCount = count($oddLabels);
                        ?>
                        <div class="line-grid">
                            <div class="line-points">
                                <?php foreach ($oddLabels as $index => $label):
                                    $value = $oddValues[$index];
                                    $left = $oddCount > 1 ? ($index / max(1, $oddCount - 1)) * 100 : 50;
                                    $bottom = ($value / $maxScore) * 90;
                                    $shortLabel = str_replace('Semester ', 'S', $label);
                                ?>
                                    <div class="point" style="left: <?php echo $left; ?>%; bottom: <?php echo $bottom; ?>%;">
                                        <div class="tooltip"><?php echo htmlspecialchars($label . ' - ' . $value); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="chart-axis-labels">
                            <?php foreach ($oddLabels as $label):
                                $shortLabel = str_replace('Semester ', 'S', $label);
                            ?>
                                <div class="x-label"><?php echo htmlspecialchars($shortLabel); ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Even Semesters Line Chart -->
                    <div class="chart line-chart">
                        <h4>Even Semesters</h4>
                        <?php
                            $evenLabels = array_keys($evenSemesterTrend);
                            $evenValues = array_values($evenSemesterTrend);
                            $evenCount = count($evenLabels);
                        ?>
                        <div class="line-grid">
                            <div class="line-points">
                                <?php foreach ($evenLabels as $index => $label):
                                    $value = $evenValues[$index];
                                    $left = $evenCount > 1 ? ($index / max(1, $evenCount - 1)) * 100 : 50;
                                    $bottom = ($value / $maxScore) * 90;
                                ?>
                                    <div class="point" style="left: <?php echo $left; ?>%; bottom: <?php echo $bottom; ?>%;">
                                        <div class="tooltip"><?php echo htmlspecialchars($label . ' - ' . $value); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="chart-axis-labels">
                            <?php foreach ($evenLabels as $label):
                                $shortLabel = str_replace('Semester ', 'S', $label);
                            ?>
                                <div class="x-label"><?php echo htmlspecialchars($shortLabel); ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Metric 8: Exam Period vs Non-Exam Period -->
                <div class="chart-card">
                    <h3>Exam Period Impact on Mental Health</h3>
                    <div class="chart horizontal-bar-chart comparison">
                        <?php 
                        $examColors = [
                            'Exam Period' => '#ef4444',
                            'Non-Exam Period' => '#22c55e'
                        ];
                        foreach ($examTrend as $period => $score): 
                            $color = $examColors[$period] ?? '#4169E1';
                        ?>
                            <div class="h-bar-wrapper">
                                <div class="h-bar-label"><?php echo $period; ?></div>
                                <div class="h-bar-container">
                                    <div class="h-bar" style="width: <?php echo $score; ?>%; background: <?php echo $color; ?>;"></div>
                                </div>
                                <div class="h-bar-value"><?php echo $score; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Metric 9: Seasonal Variation -->
                <div class="chart-card full-width">
                    <h3>Seasonal Mental-Health Variation</h3>
                    <div class="chart seasonal-chart">
                        <?php foreach ($seasonalTrend as $season => $score): ?>
                            <div class="seasonal-item">
                                <div class="seasonal-name"><?php echo $season; ?></div>
                                <div class="seasonal-bar-container">
                                    <div class="seasonal-bar" style="width: <?php echo $score; ?>%;"></div>
                                </div>
                                <div class="seasonal-score"><?php echo $score; ?></div>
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
