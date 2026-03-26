<?php
// ============================================================
// PHP TOP BLOCK — paste at top of analyticsReport.php
// Works for both officers (all data) and providers (own data)
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

if (!isLoggedIn()) {
    header('Location: ../validation/login.php');
    exit;
}

$role        = $_SESSION['role']        ?? '';
$provider_id = (int)($_SESSION['provider_id'] ?? 0);

// ── Role-based filter ─────────────────────────────────────────
$provider_filter = '';
$params_kpi      = [];

if ($role === 'provider' && $provider_id > 0) {
    $provider_filter = 'AND c.provider_id = ?';
    $params_kpi[]    = $provider_id;
}

// ── KPI summary cards ─────────────────────────────────────────
if ($role === 'officer') {
    $stmt = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM users   WHERE role='learner' AND is_active=1) AS total_learners,
            (SELECT COUNT(*) FROM providers WHERE status='approved')             AS total_providers,
            (SELECT COUNT(*) FROM enrolments WHERE status='confirmed')           AS total_enrolments,
            (SELECT COALESCE(SUM(amount_paid),0) FROM enrolments WHERE status='confirmed') AS total_revenue,
            (SELECT ROUND(AVG(rating),1) FROM reviews)                           AS avg_rating
    ");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM enrolments e JOIN courses c ON c.course_id=e.course_id
             WHERE c.provider_id=? AND e.status='confirmed')                     AS total_enrolments,
            (SELECT COALESCE(SUM(e.amount_paid),0)
             FROM enrolments e JOIN courses c ON c.course_id=e.course_id
             WHERE c.provider_id=? AND e.status='confirmed')                     AS total_revenue,
            (SELECT COUNT(*) FROM courses WHERE provider_id=? AND status='published') AS active_courses,
            (SELECT ROUND(AVG(r.rating),1) FROM reviews r
             JOIN courses c ON c.course_id=r.course_id WHERE c.provider_id=?)   AS avg_rating
    ");
    $stmt->execute([$provider_id, $provider_id, $provider_id, $provider_id]);
}
$kpi = $stmt->fetch();

// ── Revenue by category (donut chart seed) ────────────────────
$stmt = $pdo->prepare("
    SELECT c.category,
           COUNT(e.enrolment_id)    AS enrol_count,
           SUM(e.amount_paid)       AS revenue
    FROM enrolments e
    JOIN courses c ON c.course_id = e.course_id
    WHERE e.status = 'confirmed'
    {$provider_filter}
    GROUP BY c.category
    ORDER BY enrol_count DESC
    LIMIT 6
");
$stmt->execute($params_kpi);
$by_category = $stmt->fetchAll();

// ── Top 5 courses ─────────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT c.title, c.category,
           p.org_name               AS provider,
           COUNT(e.enrolment_id)    AS total_enrolments,
           SUM(e.amount_paid)       AS total_revenue,
           ROUND(AVG(r.rating),1)   AS avg_rating
    FROM courses c
    JOIN providers p  ON p.provider_id = c.provider_id
    LEFT JOIN enrolments e ON e.course_id = c.course_id AND e.status='confirmed'
    LEFT JOIN reviews r    ON r.course_id = c.course_id
    WHERE c.status = 'published'
    {$provider_filter}
    GROUP BY c.course_id
    ORDER BY total_enrolments DESC
    LIMIT 5
");
$stmt->execute($params_kpi);
$top_courses = $stmt->fetchAll();

// Use in HTML:
// $kpi['total_enrolments'], $kpi['total_revenue'],
// $kpi['total_providers'] (officer), $kpi['active_courses'] (provider),
// $kpi['avg_rating']
// $by_category  → JSON encode for Chart.js labels + data
// $top_courses  → foreach for table rows
// Pass $by_category to JS like:
//   const catData = <?= json_encode($by_category) ?>;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Analytics & Reports - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="../assets/js/Pramisha_Sandesh.js" defer></script>
</head>
<body style="font-family:Inter,sans-serif">

<!-- SIDEBAR (same as adminDashboard / providerDashboard — role determined by PHP session) -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <img src="../assets/images/edulogo.jpg" alt="EMS" class="w-9 h-9 rounded-lg object-cover flex-shrink-0">
    <div>
      <h5 class="fw-bold mb-0 text-white text-sm">EduSkill EMS</h5>
      <small style="color:rgba(255,255,255,0.45);font-size:11px">Ministry Portal</small>
    </div>
  </div>
  <nav class="py-3">
    <a href="adminDashboard.php" class="nav-item"><i class="fas fa-th-large"></i><span>Dashboard</span></a>
    <a href="adminApproval.php"  class="nav-item"><i class="fas fa-user-check"></i><span>Provider Approvals</span><span class="nav-badge">8</span></a>
    <a href="learnerManagement.php" class="nav-item"><i class="fas fa-users"></i><span>Learner Management</span></a>
    <a href="analyticsReport.php"   class="nav-item active"><i class="fas fa-chart-line"></i><span>Analytics & Reports</span></a>
    <a href="../action/settings.php" class="nav-item"><i class="fas fa-cog"></i><span>Settings</span></a>
  </nav>
  <div class="sidebar-user mt-auto">
    <img src="../assets/images/profile2.png" alt="Officer" class="w-9 h-9 rounded-full object-cover flex-shrink-0">
    <div>
      <p class="text-white text-sm font-semibold mb-0">Alex Morgan</p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Senior Officer</p>
    </div>
  </div>
</aside>

<main class="main-content">
  <!-- Top Header -->
  <header class="top-header">
    <div class="container-fluid px-4">
      <div class="d-flex justify-content-between align-items-center h-100">
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-light d-lg-none" id="sidebarToggle"><i class="fas fa-bars"></i></button>
          <div>
            <div class="d-flex align-items-center gap-2"><img src="../assets/images/analutics.png" alt="" style="width:32px;height:32px;border-radius:6px;object-fit:cover"><h4 class="mb-0 fw-bold" style="color:#134e4a">Analytics & Reports</h4></div>
            <small style="color:#64748b">Platform-wide statistics</small>
          </div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <!-- Period selector -->
          <select id="periodSelect" class="form-select form-select-sm" style="width:auto" onchange="loadPeriod(this.value)">
            <option value="monthly">Monthly</option>
            <option value="yearly">Yearly</option>
          </select>
          <a href="../validation/logout.php" class="btn btn-outline-danger btn-sm"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
        </div>
      </div>
    </div>
  </header>

  <div class="p-4">

    <!-- KPI Cards -->
    <div class="row g-4 mb-4">
      <div class="col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div><div class="stat-label mb-2">Total Enrolments</div><div class="stat-value">3,842</div></div>
            <div class="stat-icon" style="background:#f0fdfa;color:#0f766e"><i class="fas fa-user-graduate"></i></div>
          </div>
          <span style="color:#16a34a;font-weight:600"><i class="fas fa-arrow-up"></i> 14%</span>
          <span class="text-muted small"> from last period</span>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div><div class="stat-label mb-2">Total Revenue</div><div class="stat-value">RM 284K</div></div>
            <div class="stat-icon" style="background:#fef3c7;color:#d97706"><i class="fas fa-coins"></i></div>
          </div>
          <span style="color:#16a34a;font-weight:600"><i class="fas fa-arrow-up"></i> 22%</span>
          <span class="text-muted small"> from last period</span>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div><div class="stat-label mb-2">Active Providers</div><div class="stat-value">124</div></div>
            <div class="stat-icon" style="background:#f0fdfa;color:#0f766e"><i class="fas fa-building"></i></div>
          </div>
          <span style="color:#16a34a;font-weight:600"><i class="fas fa-arrow-up"></i> 8%</span>
          <span class="text-muted small"> from last period</span>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div><div class="stat-label mb-2">Avg. Rating</div><div class="stat-value">4.6 ⭐</div></div>
            <div class="stat-icon" style="background:#fef3c7;color:#d97706"><i class="fas fa-star"></i></div>
          </div>
          <span style="color:#0f766e;font-weight:600">Excellent</span>
          <span class="text-muted small"> across all courses</span>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
      <div class="col-lg-8">
        <div class="chart-card">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0" style="color:#134e4a">Monthly Enrolments</h5>
          </div>
          <div style="position:relative;height:280px">
            <canvas id="enrolChart"></canvas>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="chart-card">
          <h5 class="fw-bold mb-4" style="color:#134e4a">Revenue by Category</h5>
          <div style="position:relative;height:240px">
            <canvas id="catChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- Top Courses Table -->
    <div class="chart-card">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0" style="color:#134e4a">Top Performing Courses</h5>
        <span style="color:#64748b;font-size:13px">Ranked by enrolments</span>
      </div>
      <div class="table-responsive">
        <table class="table table-custom table-hover mb-0">
          <thead>
            <tr>
              <th>#</th><th>Course Title</th><th>Provider</th><th>Enrolments</th><th>Revenue</th><th>Avg Rating</th>
            </tr>
          </thead>
          <tbody>
            <tr><td class="fw-bold" style="color:#0f766e">1</td><td><h6 class="mb-0 fw-semibold">Advanced Web Development</h6><small style="color:#64748b">Technology</small></td><td>TechSkills Academy</td><td>312</td><td>RM 93,288</td><td><i class="fas fa-star" style="color:#f59e0b"></i> 4.8</td></tr>
            <tr><td class="fw-bold" style="color:#0f766e">2</td><td><h6 class="mb-0 fw-semibold">Digital Marketing 101</h6><small style="color:#64748b">Marketing</small></td><td>MarketingHub</td><td>287</td><td>Free</td><td><i class="fas fa-star" style="color:#f59e0b"></i> 4.7</td></tr>
            <tr><td class="fw-bold" style="color:#0f766e">3</td><td><h6 class="mb-0 fw-semibold">Data Science Fundamentals</h6><small style="color:#64748b">Technology</small></td><td>DataPro Academy</td><td>241</td><td>RM 48,200</td><td><i class="fas fa-star" style="color:#f59e0b"></i> 4.6</td></tr>
            <tr><td class="fw-bold" style="color:#0f766e">4</td><td><h6 class="mb-0 fw-semibold">Project Management Pro</h6><small style="color:#64748b">Business</small></td><td>BizSkills Centre</td><td>198</td><td>RM 17,622</td><td><i class="fas fa-star" style="color:#f59e0b"></i> 4.5</td></tr>
            <tr><td class="fw-bold" style="color:#0f766e">5</td><td><h6 class="mb-0 fw-semibold">Graphic Design Basics</h6><small style="color:#64748b">Design</small></td><td>Creative Studio Pro</td><td>176</td><td>RM 14,080</td><td><i class="fas fa-star" style="color:#f59e0b"></i> 4.4</td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<script>
// Enrolment line chart
const ctx1 = document.getElementById('enrolChart').getContext('2d');
new Chart(ctx1, {
  type: 'line',
  data: {
    labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
    datasets: [{
      label: 'Enrolments',
      data: [210,285,320,290,380,420,395,450,510,480,540,600],
      borderColor: '#0f766e',
      backgroundColor: 'rgba(15,118,110,0.08)',
      borderWidth: 2.5,
      tension: 0.4,
      fill: true,
      pointBackgroundColor: '#0f766e',
      pointRadius: 4,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: '#f1f5f9' } },
      y: { grid: { color: '#f1f5f9' }, beginAtZero: true }
    }
  }
});

// Category donut chart
const ctx2 = document.getElementById('catChart').getContext('2d');
new Chart(ctx2, {
  type: 'doughnut',
  data: {
    labels: ['Technology','Business','Design','Marketing','Others'],
    datasets: [{
      data: [38, 24, 16, 14, 8],
      backgroundColor: ['#0f766e','#f59e0b','#0d9488','#14b8a6','#94a3b8'],
      borderWidth: 0,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 12, font: { size: 11 } } } },
    cutout: '65%'
  }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>