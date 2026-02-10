<?php
/**
 * SAFE Admin Dashboard - Pure PHP + CSS Static Prototype
 * 
 * A visual analytics prototype with NO JavaScript, NO databases.
 * All data is hardcoded dummy data in PHP arrays.
 * All charts are built with pure CSS using flexbox/grid.
 */

session_start();

if (!isset($_SESSION['active_admin'])) {
    header('Location: login.php');
    exit;
}

$activeAdmin = $_SESSION['active_admin'];

// ============================================
// HARDCODED DUMMY DATA (All values hardcoded)
// ============================================

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function loadServiceAccount(string $path): ?array
{
    if (!is_file($path)) {
        return null;
    }

    $json = json_decode(file_get_contents($path), true);
    if (!is_array($json) || empty($json['client_email']) || empty($json['private_key']) || empty($json['token_uri']) || empty($json['project_id'])) {
        return null;
    }

    return $json;
}

function fetchAccessToken(array $serviceAccount): ?string
{
    $now = time();
    $header = base64url_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claims = base64url_encode(json_encode([
        'iss' => $serviceAccount['client_email'],
        'scope' => 'https://www.googleapis.com/auth/datastore',
        'aud' => $serviceAccount['token_uri'],
        'iat' => $now,
        'exp' => $now + 3600,
    ]));
    $unsigned = $header . '.' . $claims;

    $signature = '';
    if (!openssl_sign($unsigned, $signature, $serviceAccount['private_key'], 'sha256')) {
        return null;
    }

    $jwt = $unsigned . '.' . base64url_encode($signature);

    $postFields = http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt,
    ]);

    $ch = curl_init($serviceAccount['token_uri']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS => $postFields,
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $data = json_decode($response, true);
    return is_array($data) && !empty($data['access_token']) ? $data['access_token'] : null;
}

function fetchFirestoreUserCount(array $serviceAccount, string $collection): ?int
{
    $token = fetchAccessToken($serviceAccount);
    if (!$token) {
        return null;
    }

    $projectId = $serviceAccount['project_id'];
    $baseUrl = "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/(default)/documents/{$collection}";

    $count = 0;
    $pageToken = null;

    do {
        $url = $baseUrl;
        $query = ['pageSize' => 1000];
        if ($pageToken) {
            $query['pageToken'] = $pageToken;
        }
        $url .= '?' . http_build_query($query);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ["Authorization: Bearer {$token}"],
            CURLOPT_TIMEOUT => 10,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode < 200 || $httpCode >= 300) {
            return null;
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            return null;
        }

        if (!empty($data['documents']) && is_array($data['documents'])) {
            $count += count($data['documents']);
        }

        $pageToken = $data['nextPageToken'] ?? null;
    } while (!empty($pageToken));

    return $count;
}

function fetchFirestoreUserCountLast7Days(array $serviceAccount, string $collection, string $createdAtField = 'createdAt'): ?int
{
    $token = fetchAccessToken($serviceAccount);
    if (!$token) {
        return null;
    }

    $projectId = $serviceAccount['project_id'];
    $url = "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/(default)/documents:runQuery";

    $start = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $start = $start->sub(new DateInterval('P7D'));
    $startTimestamp = $start->format('Y-m-d\TH:i:s\Z');

    $payload = [
        'structuredQuery' => [
            'from' => [
                ['collectionId' => $collection],
            ],
            'where' => [
                'fieldFilter' => [
                    'field' => ['fieldPath' => $createdAtField],
                    'op' => 'GREATER_THAN_OR_EQUAL',
                    'value' => ['timestampValue' => $startTimestamp],
                ],
            ],
        ],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer {$token}",
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        return null;
    }

    $count = 0;
    foreach ($data as $row) {
        if (isset($row['document'])) {
            $count++;
        }
    }

    return $count;
}

function fetchFirestoreDocumentsSince(array $serviceAccount, string $collection, string $timestampField, DateTimeImmutable $since): ?array
{
    $token = fetchAccessToken($serviceAccount);
    if (!$token) {
        return null;
    }

    $projectId = $serviceAccount['project_id'];
    $url = "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/(default)/documents:runQuery";

    $payload = [
        'structuredQuery' => [
            'from' => [
                ['collectionId' => $collection],
            ],
            'where' => [
                'fieldFilter' => [
                    'field' => ['fieldPath' => $timestampField],
                    'op' => 'GREATER_THAN_OR_EQUAL',
                    'value' => ['timestampValue' => $since->format('Y-m-d\TH:i:s\Z')],
                ],
            ],
        ],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer {$token}",
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        return null;
    }

    $documents = [];
    foreach ($data as $row) {
        if (!empty($row['document'])) {
            $documents[] = $row['document'];
        }
    }

    return $documents;
}

function firestoreGetTimestamp(array $fields, string $fieldName): ?DateTimeImmutable
{
    if (empty($fields[$fieldName]) || empty($fields[$fieldName]['timestampValue'])) {
        return null;
    }

    try {
        return new DateTimeImmutable($fields[$fieldName]['timestampValue']);
    } catch (Exception $e) {
        return null;
    }
}

function firestoreGetNumber(array $fields, string $fieldName): ?float
{
    if (empty($fields[$fieldName])) {
        return null;
    }

    $value = $fields[$fieldName];
    if (isset($value['integerValue'])) {
        return (float)$value['integerValue'];
    }
    if (isset($value['doubleValue'])) {
        return (float)$value['doubleValue'];
    }
    if (isset($value['stringValue']) && is_numeric($value['stringValue'])) {
        return (float)$value['stringValue'];
    }

    return null;
}

function buildAssessmentStats(array $documents, DateTimeImmutable $now): array
{
    $utc = new DateTimeZone('UTC');
    $today = $now->setTimezone($utc)->setTime(0, 0);
    $allTimestamps = [];

    $dayBuckets = [];
    $dayLabels = [];
    for ($i = 0; $i < 10; $i++) {
        $date = $today->sub(new DateInterval('P' . (9 - $i) . 'D'));
        $key = $date->format('Y-m-d');
        $dayBuckets[$key] = 0;
        $dayLabels[$key] = 'Day ' . ($i + 1);
    }

    $weekBuckets = [];
    $weekLabels = [];
    $weekStart = (new DateTimeImmutable('monday this week', $utc))->setTime(0, 0)->sub(new DateInterval('P11W'));
    for ($i = 0; $i < 12; $i++) {
        $start = $weekStart->add(new DateInterval('P' . $i . 'W'));
        $key = $start->format('o-\WW');
        $weekBuckets[$key] = 0;
        $weekLabels[$key] = 'W' . ($i + 1);
    }

    $monthBuckets = [];
    $monthScoreTotals = [];
    $monthScoreCounts = [];
    $monthLabels = [];
    $monthStart = (new DateTimeImmutable('first day of this month', $utc))->setTime(0, 0)->sub(new DateInterval('P11M'));
    for ($i = 0; $i < 12; $i++) {
        $start = $monthStart->add(new DateInterval('P' . $i . 'M'));
        $key = $start->format('Y-m');
        $monthBuckets[$key] = 0;
        $monthScoreTotals[$key] = 0.0;
        $monthScoreCounts[$key] = 0;
        $monthLabels[$key] = $start->format('M');
    }

    foreach ($documents as $doc) {
        if (empty($doc['fields']) || !is_array($doc['fields'])) {
            continue;
        }

        $fields = $doc['fields'];
        $timestamp = firestoreGetTimestamp($fields, 'timestamp');
        if (!$timestamp) {
            continue;
        }

        $timestamp = $timestamp->setTimezone($utc);
        $allTimestamps[] = $timestamp;
        $dayKey = $timestamp->format('Y-m-d');
        if (isset($dayBuckets[$dayKey])) {
            $dayBuckets[$dayKey]++;
        }

        $weekKey = $timestamp->modify('monday this week')->setTime(0, 0)->format('o-\WW');
        if (isset($weekBuckets[$weekKey])) {
            $weekBuckets[$weekKey]++;
        }

        $monthKey = $timestamp->format('Y-m');
        if (isset($monthBuckets[$monthKey])) {
            $monthBuckets[$monthKey]++;
            $score = firestoreGetNumber($fields, 'score');
            if ($score !== null) {
                $monthScoreTotals[$monthKey] += $score;
                $monthScoreCounts[$monthKey] += 1;
            }
        }
    }

    if (!empty($allTimestamps)) {
        $latest = null;
        foreach ($allTimestamps as $ts) {
            if ($latest === null || $ts->getTimestamp() > $latest->getTimestamp()) {
                $latest = $ts;
            }
        }

        if ($latest && array_sum($dayBuckets) === 0) {
            $dayBuckets = [];
            $dayLabels = [];
            $anchor = $latest->setTime(0, 0);
            for ($i = 0; $i < 10; $i++) {
                $date = $anchor->sub(new DateInterval('P' . (9 - $i) . 'D'));
                $key = $date->format('Y-m-d');
                $dayBuckets[$key] = 0;
                $dayLabels[$key] = 'Day ' . ($i + 1);
            }
            foreach ($allTimestamps as $ts) {
                $dayKey = $ts->format('Y-m-d');
                if (isset($dayBuckets[$dayKey])) {
                    $dayBuckets[$dayKey]++;
                }
            }
        }

        if ($latest && array_sum($weekBuckets) === 0) {
            $weekBuckets = [];
            $weekLabels = [];
            $weekStart = $latest->modify('monday this week')->setTime(0, 0)->sub(new DateInterval('P11W'));
            for ($i = 0; $i < 12; $i++) {
                $start = $weekStart->add(new DateInterval('P' . $i . 'W'));
                $key = $start->format('o-\\WW');
                $weekBuckets[$key] = 0;
                $weekLabels[$key] = 'W' . ($i + 1);
            }
            foreach ($allTimestamps as $ts) {
                $weekKey = $ts->modify('monday this week')->setTime(0, 0)->format('o-\\WW');
                if (isset($weekBuckets[$weekKey])) {
                    $weekBuckets[$weekKey]++;
                }
            }
        }
    }

    $assessmentsPerDay = [];
    foreach ($dayBuckets as $key => $count) {
        $assessmentsPerDay[$dayLabels[$key]] = $count;
    }

    $assessmentsPerWeek = [];
    foreach ($weekBuckets as $key => $count) {
        $assessmentsPerWeek[$weekLabels[$key]] = $count;
    }

    $assessmentsPerMonth = [];
    $scoresByMonth = [];
    foreach ($monthBuckets as $key => $count) {
        $assessmentsPerMonth[$monthLabels[$key]] = $count;
        $scoresByMonth[$monthLabels[$key]] = $monthScoreCounts[$key] > 0
            ? (int)round($monthScoreTotals[$key] / $monthScoreCounts[$key])
            : 0;
    }

    return [
        'assessmentsPerDay' => $assessmentsPerDay,
        'assessmentsPerWeek' => $assessmentsPerWeek,
        'assessmentsPerMonth' => $assessmentsPerMonth,
        'scoresByMonth' => $scoresByMonth,
    ];
}

function buildUserStats(array $documents, DateTimeImmutable $now): array
{
    $utc = new DateTimeZone('UTC');
    $monthStart = (new DateTimeImmutable('first day of this month', $utc))->setTime(0, 0)->sub(new DateInterval('P11M'));

    $monthBuckets = [];
    $monthLabels = [];
    for ($i = 0; $i < 12; $i++) {
        $start = $monthStart->add(new DateInterval('P' . $i . 'M'));
        $key = $start->format('Y-m');
        $monthBuckets[$key] = 0;
        $monthLabels[$key] = $start->format('M');
    }

    $last7Days = $now->setTimezone($utc)->sub(new DateInterval('P7D'));
    $newUsers7d = 0;

    foreach ($documents as $doc) {
        if (empty($doc['fields']) || !is_array($doc['fields'])) {
            continue;
        }

        $timestamp = firestoreGetTimestamp($doc['fields'], 'createdAt');
        if (!$timestamp) {
            continue;
        }

        $timestamp = $timestamp->setTimezone($utc);
        $monthKey = $timestamp->format('Y-m');
        if (isset($monthBuckets[$monthKey])) {
            $monthBuckets[$monthKey]++;
        }

        if ($timestamp >= $last7Days) {
            $newUsers7d++;
        }
    }

    $newUsersByMonth = [];
    foreach ($monthBuckets as $key => $count) {
        $newUsersByMonth[$monthLabels[$key]] = $count;
    }

    return [
        'newUsersByMonth' => $newUsersByMonth,
        'newUsers7d' => $newUsers7d,
    ];
}

// METRIC 1: Total Registered Users
$serviceAccountPath = __DIR__ . '/Controller/safespace-5fa0d-firebase-adminsdk-fbsvc-bfee4d9a42.json';
$serviceAccount = loadServiceAccount($serviceAccountPath);
$firestoreUsersCount = $serviceAccount ? fetchFirestoreUserCount($serviceAccount, 'users') : null;
$totalUsers = $firestoreUsersCount ?? 0;

$firestoreAssessmentsCount = $serviceAccount ? fetchFirestoreUserCount($serviceAccount, 'assessments') : null;
$totalAssessments = $firestoreAssessmentsCount ?? 0;

// METRIC 2: New User Registrations (Monthly)
$newUsersByMonth = [];
$newUsers7d = 0;

// METRIC 4: Assessments per Day/Week/Month
$assessmentsPerDay = [];
$assessmentsPerWeek = [];
$assessmentsPerMonth = [];

// METRIC 6: Average Score Trend Over Time (Monthly)
$scoresByMonth = [];

$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

if ($serviceAccount) {
    $userDocs = fetchFirestoreDocumentsSince($serviceAccount, 'users', 'createdAt', $now->sub(new DateInterval('P12M')));
    $userStats = is_array($userDocs) ? buildUserStats($userDocs, $now) : buildUserStats([], $now);
    $newUsersByMonth = $userStats['newUsersByMonth'] ?? [];
    $newUsers7d = $userStats['newUsers7d'] ?? 0;

    $assessmentDocs = fetchFirestoreDocumentsSince($serviceAccount, 'assessments', 'timestamp', $now->sub(new DateInterval('P12M')));
    $assessmentStats = is_array($assessmentDocs) ? buildAssessmentStats($assessmentDocs, $now) : buildAssessmentStats([], $now);
    $assessmentsPerDay = $assessmentStats['assessmentsPerDay'] ?? [];
    $assessmentsPerWeek = $assessmentStats['assessmentsPerWeek'] ?? [];
    $assessmentsPerMonth = $assessmentStats['assessmentsPerMonth'] ?? [];
    $scoresByMonth = $assessmentStats['scoresByMonth'] ?? [];
}

// METRIC 5: Average Assessments per User
$avgAssessmentsPerUser = $totalUsers > 0 ? round($totalAssessments / $totalUsers, 1) : 0;

// METRIC 6: Average Score Trend Over Time (Monthly)
$scoresByMonth = $scoresByMonth ?? [];

// METRIC 7: Semester Comparison
$semesterTrend = [
    'Semester 1' => 71,
    'Semester 2' => 68,
];

// METRIC 8: Exam Period vs Non-Exam Period
$examTrend = [
    'Exam Period' => 62,
    'Non-Exam Period' => 75,
];

// METRIC 9: Seasonal Variation
$seasonalTrend = [
    'Spring' => 72,
    'Summer' => 67,
    'Autumn' => 70,
    'Winter' => 74,
];

// Helper values for chart scaling
$maxMonthlyUsers = !empty($newUsersByMonth) ? max($newUsersByMonth) : 1;
$maxDailyAssessments = !empty($assessmentsPerDay) ? max($assessmentsPerDay) : 1;
$maxWeeklyAssessments = !empty($assessmentsPerWeek) ? max($assessmentsPerWeek) : 1;
$maxMonthlyAssessments = !empty($assessmentsPerMonth) ? max($assessmentsPerMonth) : 1;
$maxScore = 100;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Admin Dashboard</title>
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
                <li><a href="dashboard.php" class="active"><img class="nav-icon" src="assets/Images/home.png" alt="Home"><span class="nav-text">Dashboard Home</span></a></li>
                <li><a href="dashboard-overview.php"><img class="nav-icon" src="assets/Images/Overview.png" alt="Overview"><span class="nav-text">Overview</span></a></li>
                
                <span class="sidebar-menu-label">Analytics</span>
                <li><a href="dashboard-growth.php"><img class="nav-icon" src="assets/Images/Registration.png" alt="Registrations"><span class="nav-text">User Growth & Registrations</span></a></li>
                <li><a href="dashboard-engagement.php"><img class="nav-icon" src="assets/Images/Assessment_Engagement.png" alt="Engagement"><span class="nav-text">Assessment Engagement</span></a></li>
                <li><a href="dashboard-trends.php"><img class="nav-icon" src="assets/Images/Analysis.png" alt="Trends"><span class="nav-text">Mental-Health Trends & Analysis</span></a></li>
                
                <span class="sidebar-menu-label">Department Analytics</span>
                <li><a href="dashboard-department-analytics.php"><img class="nav-icon" src="assets/Images/Department.png" alt="Department"><span class="nav-text">Department wise Analytics</span></a></li>
                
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
        
        <!-- SECTION 1: KPI CARDS (Metrics 1, 3, 5, 7) -->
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

        <!-- SECTION 2: USER GROWTH CHART -->
        <section class="growth-section">
            <h2>User Growth & Registrations</h2>
            
            <!-- Metric 2: New User Registrations (Vertical Bar Chart) -->
            <div class="chart-card">
                <h3>New User Registrations (Monthly)</h3>
                <div class="chart vertical-bar-chart">
                    <?php foreach ($newUsersByMonth as $month => $count): ?>
                        <div class="bar-wrapper">
                            <div class="bar-container">
                                <div class="bar" style="height: <?php echo ($count / $maxMonthlyUsers) * 100; ?>%;"></div>
                            </div>
                            <div class="bar-label"><?php echo $month; ?></div>
                            <div class="bar-value"><?php echo $count; ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- SECTION 3: ENGAGEMENT CHARTS -->
        <section class="engagement-section">
            <h2>Assessment Engagement</h2>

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
