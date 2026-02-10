<?php
session_start();

if (!isset($_SESSION['active_admin'])) {
    header('Location: login.php');
    exit;
}

$activeAdmin = $_SESSION['active_admin'];

require_once __DIR__ . '/includes/firestore_dashboard_metrics.php';

$departmentLabels = [
    'Aerospace Engineering',
    'Bioengineering',
    'Computer Science & Engineering',
    'Computer Science & Engineering (Artificial Intelligence & Machine Learning)',
    'Computer Science & Engineering (Cyber Security & Digital Forensics)',
    'Computer Science & Engineering (Cloud Computing & Automation)',
    'Computer Science & Engineering (E-Commerce Technology)',
    'Computer Science & Engineering (Education Technology)',
    'Computer Science & Engineering (Gaming Technology)',
    'Computer Science & Engineering (Health Informatics)',
    'Electronics & Communication Engineering',
    'Electronics & Communication Engineering (Artificial Intelligence & Cybernetics)',
    'Mechanical Engineering',
    'Mechanical Engineering (Artificial Intelligence & Robotics)',
];

$departmentColors = [
    '#0b1b4a',
    '#12306f',
    '#1b4aa5',
    '#2a6cdf',
    '#3b82f6',
    '#4f8ef7',
    '#63a0ff',
    '#79b2ff',
    '#93c5fd',
    '#a5b4fc',
    '#8ea2b7',
    '#64748b',
    '#475569',
    '#1e293b',
];

$departmentSeries = [];
$departmentTotal = 0;
$otherCount = 0;
$knownDepartments = array_flip($departmentLabels);

foreach ($departmentLabels as $label) {
    $count = $departmentCounts[$label] ?? 0;
    $departmentSeries[$label] = $count;
    $departmentTotal += $count;
}

if (!empty($departmentCounts)) {
    foreach ($departmentCounts as $label => $count) {
        if (!isset($knownDepartments[$label])) {
            $otherCount += $count;
        }
    }
}

if ($otherCount > 0) {
    $departmentSeries['Other'] = $otherCount;
    $departmentColors[] = '#cbd5f5';
    $departmentTotal += $otherCount;
}

function piePath(float $cx, float $cy, float $r, float $startAngle, float $endAngle): string
{
    $startRad = deg2rad($startAngle);
    $endRad = deg2rad($endAngle);
    $x1 = $cx + $r * cos($startRad);
    $y1 = $cy + $r * sin($startRad);
    $x2 = $cx + $r * cos($endRad);
    $y2 = $cy + $r * sin($endRad);
    $largeArc = ($endAngle - $startAngle) > 180 ? 1 : 0;

    return sprintf(
        'M %.3f %.3f L %.3f %.3f A %.3f %.3f 0 %d 1 %.3f %.3f Z',
        $cx,
        $cy,
        $x1,
        $y1,
        $r,
        $r,
        $largeArc,
        $x2,
        $y2
    );
}

$pieSlices = [];
$currentAngle = -90.0;
$index = 0;
foreach ($departmentSeries as $label => $count) {
    $percent = $departmentTotal > 0 ? ($count / $departmentTotal) * 100 : 0;
    $angle = $percent * 3.6;
    $color = $departmentColors[$index] ?? '#94a3b8';
    $pieSlices[] = [
        'label' => $label,
        'count' => $count,
        'percent' => $percent,
        'color' => $color,
        'start' => $currentAngle,
        'end' => $currentAngle + $angle,
    ];
    $currentAngle += $angle;
    $index++;
}

$departmentChartLabels = array_keys($departmentSeries);
$departmentChartValues = array_values($departmentSeries);
$departmentChartColors = array_slice($departmentColors, 0, count($departmentChartLabels));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Admin Dashboard - Overview</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
    </style>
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
                <li><a href="dashboard-overview.php" class="active"><img class="nav-icon" src="assets/Images/Overview.png" alt="Overview"><span class="nav-text">Overview</span></a></li>
                
                <span class="sidebar-menu-label">Analytics</span>
                <li><a href="dashboard-growth.php"><img class="nav-icon" src="assets/Images/Registration.png" alt="Registrations"><span class="nav-text">User Growth & Registrations</span></a></li>
                <li><a href="dashboard-engagement.php"><img class="nav-icon" src="assets/Images/Assessment_Engagement.png" alt="Engagement"><span class="nav-text">Assessment Engagement</span></a></li>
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
            <!-- SECTION 1: KPI CARDS -->
            <section class="kpi-section">
                <h2>Overview</h2>
                <div class="kpi-grid kpi-grid-4x5">
                    <!-- KPI 1: Total Registered Users -->
                    <div class="kpi-card">
                        <div class="kpi-label">Total Registered Users</div>
                        <div class="kpi-value"><?php echo $totalUsers; ?></div>
                        <div class="kpi-subtitle">Active students</div>
                    </div>

                    <!-- KPI 2: New Registrations (7 days) -->
                    <div class="kpi-card">
                        <div class="kpi-label">New Registrations (7 days)</div>
                        <div class="kpi-value"><?php echo $newUsers7d; ?></div>
                        <div class="kpi-subtitle">Recent sign-ups</div>
                    </div>

                    <!-- KPI 3: Total Assessments Taken -->
                    <div class="kpi-card">
                        <div class="kpi-label">Total Assessments Taken</div>
                        <div class="kpi-value"><?php echo $totalAssessments; ?></div>
                        <div class="kpi-subtitle">Cumulative responses</div>
                    </div>

                    <!-- KPI 4: Average Assessments per User -->
                    <div class="kpi-card">
                        <div class="kpi-label">Avg Assessments/User</div>
                        <div class="kpi-value"><?php echo $avgAssessmentsPerUser; ?></div>
                        <div class="kpi-subtitle">Engagement rate</div>
                    </div>
                </div>
            </section>

            <section class="overview-pie-section">
                <div class="overview-pie-grid single">
                    <div class="chart-card users-by-dept-card">
                        <h3>Users by Department</h3>
                        <div class="pie-chart-wrapper">
                            <div class="pie-chart rounded">
                                <svg viewBox="0 0 200 200" class="pie-svg" role="img" aria-label="Users by Department">
                                    <?php if ($departmentTotal === 0): ?>
                                        <circle cx="100" cy="100" r="90" fill="#cbd5f5"></circle>
                                    <?php else: ?>
                                        <?php foreach ($pieSlices as $slice): ?>
                                            <?php if ($slice['percent'] <= 0): ?>
                                                <?php continue; ?>
                                            <?php endif; ?>
                                            <?php
                                                $span = $slice['end'] - $slice['start'];
                                                $percent = $departmentTotal > 0 ? round(($slice['count'] / $departmentTotal) * 100, 1) : 0;
                                                $tooltipLabel = htmlspecialchars($slice['label'] . ' (' . $percent . '%)', ENT_QUOTES);
                                                if ($span >= 359.9) {
                                                    $path = '';
                                                } else {
                                                    $path = piePath(100, 100, 90, $slice['start'], $slice['end']);
                                                }
                                            ?>
                                            <?php if ($span >= 359.9): ?>
                                                <circle cx="100" cy="100" r="90" fill="<?php echo $slice['color']; ?>" data-label="<?php echo $tooltipLabel; ?>"></circle>
                                            <?php else: ?>
                                                <path d="<?php echo $path; ?>" fill="<?php echo $slice['color']; ?>" data-label="<?php echo $tooltipLabel; ?>"></path>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </svg>
                            </div>
                            <div class="pie-tooltip" role="tooltip" aria-hidden="true"></div>
                            <div class="pie-legend">
                                <?php $colorIndex = 0; ?>
                                <?php foreach ($departmentSeries as $label => $count): ?>
                                    <?php
                                        $color = $departmentColors[$colorIndex] ?? '#94a3b8';
                                        $colorIndex++;
                                    ?>
                                    <div class="legend-row">
                                        <span class="legend-swatch" style="background: <?php echo $color; ?>;"></span>
                                        <?php $percent = $departmentTotal > 0 ? round(($count / $departmentTotal) * 100, 1) : 0; ?>
                                        <span class="legend-label"><?php echo htmlspecialchars($label . ' (' . $percent . '%)'); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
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
    <script>
        const usersByDeptCard = document.querySelector('.users-by-dept-card');
        if (usersByDeptCard) {
            const tooltip = usersByDeptCard.querySelector('.pie-tooltip');
            const wrapper = usersByDeptCard.querySelector('.pie-chart-wrapper');
            const slices = usersByDeptCard.querySelectorAll('.pie-svg path, .pie-svg circle');

            const showTooltip = (event) => {
                if (!tooltip) {
                    return;
                }
                const label = event.target.getAttribute('data-label');
                if (!label) {
                    return;
                }
                tooltip.textContent = label;
                tooltip.classList.add('visible');
                tooltip.setAttribute('aria-hidden', 'false');
            };

            const moveTooltip = (event) => {
                if (!tooltip || !wrapper || !tooltip.classList.contains('visible')) {
                    return;
                }
                const rect = wrapper.getBoundingClientRect();
                const offsetX = event.clientX - rect.left;
                const offsetY = event.clientY - rect.top;
                tooltip.style.left = `${offsetX + 12}px`;
                tooltip.style.top = `${offsetY + 12}px`;
            };

            const hideTooltip = () => {
                if (!tooltip) {
                    return;
                }
                tooltip.classList.remove('visible');
                tooltip.setAttribute('aria-hidden', 'true');
            };

            slices.forEach((slice) => {
                slice.addEventListener('mouseenter', showTooltip);
                slice.addEventListener('mousemove', moveTooltip);
                slice.addEventListener('mouseleave', hideTooltip);
            });
        }
    </script>
</body>
</html>
