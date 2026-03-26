<?php
// ============================================================
// analytics_data.php
// AJAX GET endpoint for analyticsReport.php charts.
//
// GET params:
//   filter = 'monthly' | 'yearly' | 'top_courses'
//   year   = 2026 (optional, defaults to current year)
//
// Returns: JSON { success, data }
// Role-aware: providers see only their own data,
//             officers see platform-wide data.
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorised.'], 401);
}

header('Content-Type: application/json');

$filter = $_GET['filter'] ?? 'monthly';
$year   = (int)($_GET['year'] ?? date('Y'));
$role   = $_SESSION['role'] ?? '';

// ── Build role-based provider filter ────────────────────────
// Providers only see their own data; officers see everything.
$provider_filter = '';
$params_extra    = [];

if ($role === 'provider' && isset($_SESSION['provider_id'])) {
    $provider_filter = 'AND c.provider_id = ?';
    $params_extra[]  = (int)$_SESSION['provider_id'];
}

// ── Monthly enrolments ───────────────────────────────────────
if ($filter === 'monthly') {
    $stmt = $pdo->prepare("
        SELECT
            MONTH(e.enrolled_at)                AS month_num,
            DATE_FORMAT(e.enrolled_at, '%b')    AS month_label,
            COUNT(e.enrolment_id)               AS total_enrolments,
            SUM(e.amount_paid)                  AS total_revenue
        FROM enrolments e
        JOIN courses c ON c.course_id = e.course_id
        WHERE YEAR(e.enrolled_at) = ?
          AND e.status = 'confirmed'
          {$provider_filter}
        GROUP BY MONTH(e.enrolled_at)
        ORDER BY MONTH(e.enrolled_at) ASC
    ");
    $stmt->execute(array_merge([$year], $params_extra));
    $rows = $stmt->fetchAll();

    // Pad all 12 months (so chart always shows Jan–Dec)
    $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    $indexed = [];
    foreach ($rows as $r) {
        $indexed[(int)$r['month_num']] = $r;
    }
    $data = [];
    for ($m = 1; $m <= 12; $m++) {
        $data[] = [
            'month'    => $months[$m - 1],
            'enrols'   => $indexed[$m]['total_enrolments'] ?? 0,
            'revenue'  => round((float)($indexed[$m]['total_revenue'] ?? 0), 2),
        ];
    }
    jsonResponse(['success' => true, 'year' => $year, 'data' => $data]);
}

// ── Yearly enrolments (last 5 years) ────────────────────────
if ($filter === 'yearly') {
    $stmt = $pdo->prepare("
        SELECT
            YEAR(e.enrolled_at)   AS year,
            COUNT(e.enrolment_id) AS total_enrolments,
            SUM(e.amount_paid)    AS total_revenue
        FROM enrolments e
        JOIN courses c ON c.course_id = e.course_id
        WHERE YEAR(e.enrolled_at) >= ?
          AND e.status = 'confirmed'
          {$provider_filter}
        GROUP BY YEAR(e.enrolled_at)
        ORDER BY YEAR(e.enrolled_at) ASC
    ");
    $start_year = $year - 4;
    $stmt->execute(array_merge([$start_year], $params_extra));
    $rows = $stmt->fetchAll();

    $indexed = [];
    foreach ($rows as $r) {
        $indexed[(int)$r['year']] = $r;
    }
    $data = [];
    for ($y = $start_year; $y <= $year; $y++) {
        $data[] = [
            'year'    => $y,
            'enrols'  => $indexed[$y]['total_enrolments'] ?? 0,
            'revenue' => round((float)($indexed[$y]['total_revenue'] ?? 0), 2),
        ];
    }
    jsonResponse(['success' => true, 'data' => $data]);
}

// ── Top courses ─────────────────────────────────────────────
if ($filter === 'top_courses') {
    $stmt = $pdo->prepare("
        SELECT
            c.course_id,
            c.title,
            c.category,
            c.price,
            p.org_name                    AS provider,
            COUNT(e.enrolment_id)         AS total_enrolments,
            SUM(e.amount_paid)            AS total_revenue,
            ROUND(AVG(r.rating), 1)       AS avg_rating,
            COUNT(r.review_id)            AS review_count
        FROM courses c
        JOIN providers p ON p.provider_id = c.provider_id
        LEFT JOIN enrolments e ON e.course_id = c.course_id AND e.status = 'confirmed'
        LEFT JOIN reviews r ON r.course_id = c.course_id
        WHERE c.status = 'published'
          {$provider_filter}
        GROUP BY c.course_id
        ORDER BY total_enrolments DESC
        LIMIT 10
    ");
    $stmt->execute($params_extra);
    jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
}

// ── KPI summary cards ────────────────────────────────────────
if ($filter === 'summary') {
    if ($role === 'officer') {
        $stmt = $pdo->prepare("
            SELECT
                (SELECT COUNT(*) FROM users WHERE role = 'learner' AND is_active = 1) AS total_learners,
                (SELECT COUNT(*) FROM providers WHERE status = 'approved')             AS total_providers,
                (SELECT COUNT(*) FROM enrolments WHERE status = 'confirmed')           AS total_enrolments,
                (SELECT COALESCE(SUM(amount_paid),0) FROM enrolments WHERE status = 'confirmed') AS total_revenue
        ");
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare("
            SELECT
                (SELECT COUNT(*) FROM enrolments e JOIN courses c ON c.course_id=e.course_id WHERE c.provider_id=? AND e.status='confirmed') AS total_enrolments,
                (SELECT COALESCE(SUM(e.amount_paid),0) FROM enrolments e JOIN courses c ON c.course_id=e.course_id WHERE c.provider_id=? AND e.status='confirmed') AS total_revenue,
                (SELECT COUNT(*) FROM courses WHERE provider_id=? AND status='published') AS active_courses
        ");
        $pid = (int)$_SESSION['provider_id'];
        $stmt->execute([$pid, $pid, $pid]);
    }
    jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
}

jsonResponse(['success' => false, 'message' => 'Unknown filter type.'], 400);