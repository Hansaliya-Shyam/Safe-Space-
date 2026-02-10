<?php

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

function fetchFirestoreDocuments(array $serviceAccount, string $collection): ?array
{
    $token = fetchAccessToken($serviceAccount);
    if (!$token) {
        return null;
    }

    $projectId = $serviceAccount['project_id'];
    $baseUrl = "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/(default)/documents/{$collection}";

    $documents = [];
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

        if (!empty($data['documents']) && is_array($data['documents'])) {
            $documents = array_merge($documents, $data['documents']);
        }

        $pageToken = $data['nextPageToken'] ?? null;
    } while (!empty($pageToken));

    return $documents;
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

function filterDocumentsSince(array $documents, string $timestampField, DateTimeImmutable $since): array
{
    $filtered = [];
    foreach ($documents as $doc) {
        if (empty($doc['fields']) || !is_array($doc['fields'])) {
            continue;
        }

        $timestamp = firestoreGetTimestamp($doc['fields'], $timestampField);
        if ($timestamp && $timestamp >= $since) {
            $filtered[] = $doc;
        }
    }

    return $filtered;
}

function firestoreGetTimestamp(array $fields, string $fieldName): ?DateTimeImmutable
{
    if (empty($fields[$fieldName]) || !is_array($fields[$fieldName])) {
        return null;
    }

    $value = $fields[$fieldName];

    if (!empty($value['timestampValue'])) {
        try {
            return new DateTimeImmutable($value['timestampValue']);
        } catch (Exception $e) {
            return null;
        }
    }

    if (!empty($value['stringValue'])) {
        try {
            return new DateTimeImmutable($value['stringValue']);
        } catch (Exception $e) {
            return null;
        }
    }

    if (isset($value['integerValue']) || isset($value['doubleValue'])) {
        $seconds = isset($value['integerValue']) ? (float)$value['integerValue'] : (float)$value['doubleValue'];
        if ($seconds > 20000000000) {
            $seconds /= 1000;
        }
        try {
            $timestamp = new DateTimeImmutable('@' . (int)round($seconds));
            return $timestamp->setTimezone(new DateTimeZone('UTC'));
        } catch (Exception $e) {
            return null;
        }
    }

    return null;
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

function firestoreGetString(array $fields, string $fieldName): ?string
{
    if (empty($fields[$fieldName]) || !is_array($fields[$fieldName])) {
        return null;
    }

    $value = $fields[$fieldName];
    if (isset($value['stringValue'])) {
        $stringValue = trim((string)$value['stringValue']);
        return $stringValue !== '' ? $stringValue : null;
    }

    return null;
}

function buildDepartmentCounts(array $documents, string $fieldName): array
{
    $counts = [];
    foreach ($documents as $doc) {
        if (empty($doc['fields']) || !is_array($doc['fields'])) {
            continue;
        }

        $department = firestoreGetString($doc['fields'], $fieldName);
        if (!$department) {
            continue;
        }

        if (!isset($counts[$department])) {
            $counts[$department] = 0;
        }
        $counts[$department] += 1;
    }

    return $counts;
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
        $dayLabels[$key] = $date->format('M d');
    }

    $weekBuckets = [];
    $weekLabels = [];
    $weekStart = (new DateTimeImmutable('monday this week', $utc))->setTime(0, 0)->sub(new DateInterval('P11W'));
    for ($i = 0; $i < 12; $i++) {
        $start = $weekStart->add(new DateInterval('P' . $i . 'W'));
        $key = $start->format('o-\\WW');
        $weekBuckets[$key] = 0;
        $weekLabels[$key] = 'Wk ' . $start->format('M d');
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

        $weekKey = $timestamp->modify('monday this week')->setTime(0, 0)->format('o-\\WW');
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
                $dayLabels[$key] = $date->format('M d');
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
                $weekLabels[$key] = 'Wk ' . $start->format('M d');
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

function buildUserSemesterMap(array $userDocs): array
{
    $map = [];

    foreach ($userDocs as $doc) {
        if (empty($doc['fields']) || !is_array($doc['fields'])) {
            continue;
        }

        $fields = $doc['fields'];
        $uid = firestoreGetString($fields, 'uid');
        if (!$uid) {
            continue;
        }

        $semesterNumber = firestoreGetNumber($fields, 'semester');
        if ($semesterNumber === null) {
            $semesterString = firestoreGetString($fields, 'semester');
            if ($semesterString !== null && is_numeric($semesterString)) {
                $semesterNumber = (float)$semesterString;
            }
        }

        if ($semesterNumber === null) {
            continue;
        }

        $semester = (int)round($semesterNumber);
        if ($semester < 1 || $semester > 8) {
            continue;
        }

        $map[$uid] = $semester;
    }

    return $map;
}

function buildSemesterAverageScores(array $assessmentDocs, array $userSemesterMap): array
{
    $semesterScores = [];
    for ($i = 1; $i <= 8; $i++) {
        $semesterScores[$i] = [];
    }

    foreach ($assessmentDocs as $doc) {
        if (empty($doc['fields']) || !is_array($doc['fields'])) {
            continue;
        }

        $fields = $doc['fields'];
        $uid = firestoreGetString($fields, 'uid');
        if (!$uid || !isset($userSemesterMap[$uid])) {
            continue;
        }

        $semester = $userSemesterMap[$uid];
        $score = firestoreGetNumber($fields, 'score');
        if ($score === null) {
            continue;
        }

        $semesterScores[$semester][] = $score;
    }

    $odd = [];
    $even = [];

    for ($i = 1; $i <= 8; $i++) {
        $label = 'Semester ' . $i;
        $scores = $semesterScores[$i];
        $average = !empty($scores) ? (int)round(array_sum($scores) / count($scores)) : 0;

        if ($i % 2 === 1) {
            $odd[$label] = $average;
        } else {
            $even[$label] = $average;
        }
    }

    return [
        'odd' => $odd,
        'even' => $even,
    ];
}

$serviceAccountPath = dirname(__DIR__) . '/Controller/safespace-5fa0d-firebase-adminsdk-fbsvc-bfee4d9a42.json';
$serviceAccount = loadServiceAccount($serviceAccountPath);
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

$firestoreUsersCount = $serviceAccount ? fetchFirestoreUserCount($serviceAccount, 'users') : null;
$totalUsers = $firestoreUsersCount ?? 0;

$firestoreAssessmentsCount = $serviceAccount ? fetchFirestoreUserCount($serviceAccount, 'assessments') : null;
$totalAssessments = $firestoreAssessmentsCount ?? 0;

$defaultUserStats = buildUserStats([], $now);
$defaultAssessmentStats = buildAssessmentStats([], $now);
$newUsersByMonth = $defaultUserStats['newUsersByMonth'] ?? [];
$newUsers7d = $defaultUserStats['newUsers7d'] ?? 0;
$assessmentsPerDay = $defaultAssessmentStats['assessmentsPerDay'] ?? [];
$assessmentsPerWeek = $defaultAssessmentStats['assessmentsPerWeek'] ?? [];
$assessmentsPerMonth = $defaultAssessmentStats['assessmentsPerMonth'] ?? [];
$scoresByMonth = $defaultAssessmentStats['scoresByMonth'] ?? [];
$departmentCounts = [];

$oddSemesterTrend = [
    'Semester 1' => 0,
    'Semester 3' => 0,
    'Semester 5' => 0,
    'Semester 7' => 0,
];

$evenSemesterTrend = [
    'Semester 2' => 0,
    'Semester 4' => 0,
    'Semester 6' => 0,
    'Semester 8' => 0,
];

if ($serviceAccount) {
    $userDocs = fetchFirestoreDocumentsSince($serviceAccount, 'users', 'createdAt', $now->sub(new DateInterval('P12M')));
    if ($userDocs === null || (is_array($userDocs) && empty($userDocs) && $totalUsers > 0)) {
        $userDocs = fetchFirestoreDocuments($serviceAccount, 'users');
        if (is_array($userDocs)) {
            $userDocs = filterDocumentsSince($userDocs, 'createdAt', $now->sub(new DateInterval('P12M')));
        }
    }
    $userStats = is_array($userDocs) ? buildUserStats($userDocs, $now) : buildUserStats([], $now);
    $newUsersByMonth = $userStats['newUsersByMonth'] ?? [];
    $newUsers7d = $userStats['newUsers7d'] ?? 0;
    $departmentCounts = is_array($userDocs) ? buildDepartmentCounts($userDocs, 'department') : [];

    $assessmentDocs = fetchFirestoreDocumentsSince($serviceAccount, 'assessments', 'timestamp', $now->sub(new DateInterval('P12M')));
    if ($assessmentDocs === null || (is_array($assessmentDocs) && empty($assessmentDocs) && $totalAssessments > 0)) {
        $assessmentDocs = fetchFirestoreDocuments($serviceAccount, 'assessments');
        if (is_array($assessmentDocs)) {
            $assessmentDocs = filterDocumentsSince($assessmentDocs, 'timestamp', $now->sub(new DateInterval('P12M')));
        }
    }
    $assessmentStats = is_array($assessmentDocs) ? buildAssessmentStats($assessmentDocs, $now) : buildAssessmentStats([], $now);
    $assessmentsPerDay = $assessmentStats['assessmentsPerDay'] ?? [];
    $assessmentsPerWeek = $assessmentStats['assessmentsPerWeek'] ?? [];
    $assessmentsPerMonth = $assessmentStats['assessmentsPerMonth'] ?? [];
    $scoresByMonth = $assessmentStats['scoresByMonth'] ?? [];
    $departmentCounts = $departmentCounts ?: [];

    if (is_array($userDocs) && is_array($assessmentDocs)) {
        $userSemesterMap = buildUserSemesterMap($userDocs);
        $semesterAverages = buildSemesterAverageScores($assessmentDocs, $userSemesterMap);

        if (!empty($semesterAverages['odd'])) {
            $oddSemesterTrend = array_replace($oddSemesterTrend, $semesterAverages['odd']);
        }
        if (!empty($semesterAverages['even'])) {
            $evenSemesterTrend = array_replace($evenSemesterTrend, $semesterAverages['even']);
        }
    }
}

$avgAssessmentsPerUser = $totalUsers > 0 ? round($totalAssessments / $totalUsers, 1) : 0;

$maxMonthlyUsers = !empty($newUsersByMonth) ? max($newUsersByMonth) : 1;
$maxDailyAssessments = !empty($assessmentsPerDay) ? max($assessmentsPerDay) : 1;
$maxWeeklyAssessments = !empty($assessmentsPerWeek) ? max($assessmentsPerWeek) : 1;
$maxMonthlyAssessments = !empty($assessmentsPerMonth) ? max($assessmentsPerMonth) : 1;
