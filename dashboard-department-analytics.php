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

$engineeringDepartments = array_combine($departmentLabels, $departmentLabels);
$departments = [];

$userDocs = $serviceAccount ? fetchFirestoreDocuments($serviceAccount, 'users') : null;
$departmentCounts = is_array($userDocs) ? buildDepartmentCounts($userDocs, 'department') : [];

foreach ($departmentLabels as $label) {
    $departments[$label] = $departmentCounts[$label] ?? 0;
}

// Semester Data
$semesterData = [
    'Semester 1' => 214,
    'Semester 2' => 208,
    'Semester 3' => 201,
    'Semester 4' => 195,
    'Semester 5' => 187,
    'Semester 6' => 192,
    'Semester 7' => 176,
    'Semester 8' => 168,
];

// Get filter values from GET or POST
$selectedSemester = isset($_REQUEST['semester']) ? $_REQUEST['semester'] : '';
$selectedDepartment = isset($_REQUEST['department']) ? $_REQUEST['department'] : '';

// Get the maximum values for chart scaling
$maxDeptUsers = !empty($departments) ? max($departments) : 1;
$maxSemesterUsers = max($semesterData);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Admin Dashboard - Department Analytics</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="dashboard-page department-analytics-page">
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
                <li><a href="dashboard.php"><img class="nav-icon" src="assets/Images/home.png" alt="Home"><span class="nav-text">Dashboard Home</span></a></li>
                <li><a href="dashboard-overview.php"><img class="nav-icon" src="assets/Images/Overview.png" alt="Overview"><span class="nav-text">Overview</span></a></li>
                
                <span class="sidebar-menu-label">Analytics</span>
                <li><a href="dashboard-growth.php"><img class="nav-icon" src="assets/Images/Registration.png" alt="Registrations"><span class="nav-text">User Growth & Registrations</span></a></li>
                <li><a href="dashboard-engagement.php"><img class="nav-icon" src="assets/Images/Assessment_Engagement.png" alt="Engagement"><span class="nav-text">Assessment Engagement</span></a></li>
                <li><a href="dashboard-trends.php"><img class="nav-icon" src="assets/Images/Analysis.png" alt="Trends"><span class="nav-text">Mental-Health Trends & Analysis</span></a></li>
                
                <span class="sidebar-menu-label">Department Analytics</span>
                <li><a href="dashboard-department-analytics.php" class="active"><img class="nav-icon" src="assets/Images/Department.png" alt="Department"><span class="nav-text">Department wise Analytics</span></a></li>
                
                <span class="sidebar-menu-label">General</span>
                <li><a href="logout.php"><img class="nav-icon" src="assets/Images/logout.png" alt="Logout"><span class="nav-text">Logout</span></a></li>
            </ul>
            <div class="profile">
                <div class="avatar"><img src="assets/Images/Admin.png" alt="Admin"></div>
                <span>Admin</span>
            </div>
        </aside>

        <!-- MAIN DASHBOARD -->
        <main class="dashboard">
            <h1>Department wise Analytics</h1>

            <!-- FILTER SECTION -->
            <form method="GET" class="filter-section">
                <div class="filter-group">
                    <label for="semester">Filter by Semester:</label>
                    <select name="semester" id="semester">
                        <option value="">All Semesters</option>
                        <option value="1" <?php echo $selectedSemester === '1' ? 'selected' : ''; ?>>Semester 1</option>
                        <option value="2" <?php echo $selectedSemester === '2' ? 'selected' : ''; ?>>Semester 2</option>
                        <option value="3" <?php echo $selectedSemester === '3' ? 'selected' : ''; ?>>Semester 3</option>
                        <option value="4" <?php echo $selectedSemester === '4' ? 'selected' : ''; ?>>Semester 4</option>
                        <option value="5" <?php echo $selectedSemester === '5' ? 'selected' : ''; ?>>Semester 5</option>
                        <option value="6" <?php echo $selectedSemester === '6' ? 'selected' : ''; ?>>Semester 6</option>
                        <option value="7" <?php echo $selectedSemester === '7' ? 'selected' : ''; ?>>Semester 7</option>
                        <option value="8" <?php echo $selectedSemester === '8' ? 'selected' : ''; ?>>Semester 8</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="department">Filter by Department:</label>
                    <select name="department" id="department">
                        <option value="">All Engineering Departments</option>
                        <?php foreach ($engineeringDepartments as $key => $fullName): ?>
                            <option value="<?php echo $key; ?>" <?php echo $selectedDepartment === $key ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($fullName); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <button type="submit" class="btn-filter">Apply Filters</button>
                    <a href="dashboard-department-analytics.php" style="text-decoration: none;">
                        <button type="button" class="btn-reset">Reset</button>
                    </a>
                </div>
            </form>

            <!-- SECTION 1: LIST OF DEPARTMENTS -->
            <section class="kpi-section">
                <h2>Engineering Departments - Student Distribution</h2>
                <div class="kpi-grid kpi-grid-4x5">
                    <?php 
                    if ($selectedDepartment) {
                        // Show single department details
                        if (isset($departments[$selectedDepartment])):
                            $fullName = $engineeringDepartments[$selectedDepartment];
                            $count = $departments[$selectedDepartment];
                    ?>
                        <div class="kpi-card">
                            <div class="kpi-label"><?php echo htmlspecialchars($fullName); ?></div>
                            <div class="kpi-value"><?php echo $count; ?></div>
                            <div class="kpi-subtitle">Registered Students</div>
                        </div>
                    <?php 
                        endif;
                    } else {
                        // Show all departments
                        foreach ($departments as $dept => $count): 
                            $fullName = $engineeringDepartments[$dept];
                    ?>
                        <div class="kpi-card">
                            <div class="kpi-label"><?php echo htmlspecialchars($fullName); ?></div>
                            <div class="kpi-value"><?php echo $count; ?></div>
                            <div class="kpi-subtitle">Registered Students</div>
                        </div>
                    <?php 
                        endforeach;
                    }
                    ?>
                </div>
            </section>

            <!-- SECTION 2: REGISTERED USERS BY DEPARTMENT -->
            <section class="kpi-section">
                <h2>Registered Users by Engineering Department</h2>
                
                <div class="chart-card">
                    <h3>Department wise User Distribution</h3>
                    <?php 
                    if ($selectedDepartment) {
                        // Show single department
                        if (isset($departments[$selectedDepartment])):
                            $fullName = $engineeringDepartments[$selectedDepartment];
                            $count = $departments[$selectedDepartment];
                    ?>
                        <div class="h-bar-wrapper">
                            <div class="h-bar-label"><?php echo htmlspecialchars($fullName); ?></div>
                            <div class="h-bar-container">
                                <div class="h-bar" style="width: 100%;"></div>
                            </div>
                            <div class="h-bar-value"><?php echo $count; ?></div>
                        </div>
                    <?php 
                        endif;
                    } else {
                        // Show all departments
                        foreach ($departments as $dept => $count):
                            $fullName = $engineeringDepartments[$dept];
                    ?>
                        <div class="h-bar-wrapper">
                            <div class="h-bar-label"><?php echo htmlspecialchars($fullName); ?></div>
                            <div class="h-bar-container">
                                <div class="h-bar" style="width: <?php echo ($count / $maxDeptUsers) * 100; ?>%;"></div>
                            </div>
                            <div class="h-bar-value"><?php echo $count; ?></div>
                        </div>
                    <?php 
                        endforeach;
                    }
                    ?>
                </div>
            </section>

        </main>
    </div>

    <script src="assets/app.js"></script>
</body>
</html>
