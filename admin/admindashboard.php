<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
requireLogin('officer');

$officer_name = sanitize($_SESSION['user_name'] ?? 'Officer');

// KPI stats from DB
$stmt = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM users WHERE role='learner' AND is_active=1) AS total_learners,
        (SELECT COUNT(*) FROM providers WHERE status='pending')            AS pending_approvals,
        (SELECT COUNT(*) FROM providers WHERE status='approved')           AS active_providers,
        (SELECT COALESCE(SUM(amount_paid),0) FROM enrolments
         WHERE MONTH(enrolled_at)=MONTH(NOW()) AND YEAR(enrolled_at)=YEAR(NOW())) AS monthly_revenue
");
$stats = $stmt->fetch();
$total_learners    = number_format((int)$stats['total_learners']);
$pending_approvals = (int)$stats['pending_approvals'];
$active_providers  = (int)$stats['active_providers'];
$monthly_revenue   = 'RM ' . number_format((float)$stats['monthly_revenue'], 2);

// Recent pending providers for table
$pending_stmt = $pdo->query("
    SELECT provider_id, org_name, org_type, contact_name, created_at
    FROM providers WHERE status='pending'
    ORDER BY created_at ASC LIMIT 5
");
$pending_providers = $pending_stmt->fetchAll();

// Provider category breakdown
$cat_stmt = $pdo->query("
    SELECT org_type AS category, COUNT(*) AS cnt
    FROM providers WHERE status='approved'
    GROUP BY org_type ORDER BY cnt DESC LIMIT 5
");
$categories = $cat_stmt->fetchAll();
$cat_colors = ['bg-primary','bg-success','bg-info','bg-warning','bg-danger'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Ministry Officer Dashboard - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css"/>
</head>
<script src="../assets/js/Pramisha_Sandesh.js"></script>
<body>

<!-- Sidebar -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <img src="../assets/images/edulogo.jpg" alt="EMS" class="w-9 h-9 rounded-lg object-cover flex-shrink-0">
    <div>
      <p class="text-white text-sm font-bold mb-0 leading-tight">EduSkill EMS</p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Ministry Portal</p>
    </div>
  </div>
  <nav class="py-3">
    <a href="admindashboard.php"     class="nav-item active"><i class="fas fa-th-large"></i><span>Dashboard</span></a>
    <a href="adminapproval.php"      class="nav-item"><i class="fas fa-user-check"></i><span>Provider Approvals</span>
      <?php if ($pending_approvals > 0): ?><span class="nav-badge"><?= $pending_approvals ?></span><?php endif; ?>
    </a>
    <a href="learnermanagement.php"  class="nav-item"><i class="fas fa-users"></i><span>Learner Management</span></a>
    <a href="analyticsreport.php"    class="nav-item"><i class="fas fa-chart-line"></i><span>Analytics</span></a>
    <a href="../action/settings.php" class="nav-item"><i class="fas fa-cog"></i><span>Settings</span></a>
    <a href="../validation/logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
  </nav>
  <div class="sidebar-user">
    <img src="../assets/images/profile2.png" alt="Officer" style="width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0">
    <div>
      <p class="text-white text-sm font-semibold mb-0"><?= htmlspecialchars($officer_name) ?></p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Senior Officer</p>
    </div>
  </div>
</aside>

<!-- Main Content -->
<main class="main-content">
  <!-- Top Header -->
  <header class="top-header">
    <div class="container-fluid px-4">
      <div class="d-flex justify-content-between align-items-center h-100">
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-light d-lg-none" id="sidebarToggle"><i class="fas fa-bars"></i></button>
          <div>
            <h4 class="mb-0 fw-bold">Ministry Officer Dashboard</h4>
            <small class="text-muted">Welcome back, <?= htmlspecialchars($officer_name) ?> — <?= date('d M Y') ?></small>
          </div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <div class="d-none d-md-block">
            <div class="input-group">
              <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
              <input type="text" class="form-control border-start-0 bg-light" placeholder="Search providers, learners..." style="width:280px"/>
            </div>
          </div>
          <button class="btn btn-light position-relative">
            <i class="far fa-bell"></i>
            <?php if ($pending_approvals > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:8px">
              <?= $pending_approvals ?>
            </span>
            <?php endif; ?>
          </button>
          <img src="../assets/images/profile2.png" alt="Officer" style="width:36px;height:36px;border-radius:50%;object-fit:cover;cursor:pointer">
        </div>
      </div>
    </div>
  </header>

  <!-- Dashboard Content -->
  <div class="p-4">

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
      <div class="col-md-4">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
              <div class="stat-label mb-2">Total Active Learners</div>
              <div class="stat-value"><?= $total_learners ?></div>
            </div>
            <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-users"></i></div>
          </div>
          <a href="learnermanagement.php" class="text-decoration-none text-success fw-semibold small">
            View all learners <i class="fas fa-arrow-right ms-1"></i>
          </a>
        </div>
      </div>

      <div class="col-md-4">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
              <div class="stat-label mb-2">Pending Approvals</div>
              <div class="stat-value"><?= $pending_approvals ?></div>
            </div>
            <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-clock"></i></div>
          </div>
          <?php if ($pending_approvals > 0): ?>
          <div class="alert-badge"><i class="fas fa-exclamation-triangle me-1"></i>Requires immediate attention</div>
          <?php else: ?>
          <span class="text-success fw-semibold small"><i class="fas fa-check-circle me-1"></i>All caught up!</span>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-md-4">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
              <div class="stat-label mb-2">Monthly Revenue</div>
              <div class="stat-value"><?= $monthly_revenue ?></div>
            </div>
            <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-dollar-sign"></i></div>
          </div>
          <span class="text-muted small"><i class="fas fa-calendar me-1"></i>Current month total</span>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
      <div class="col-lg-8">
        <div class="chart-card">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0">New Learner Registrations</h5>
          </div>
          <div style="height:300px;border-radius:8px;overflow:hidden">
            <img src="../assets/images/analutics.png" alt="Chart" style="width:100%;height:100%;object-fit:cover">
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="chart-card">
          <h5 class="fw-bold mb-4">Provider Categories</h5>
          <div style="height:200px;border-radius:8px;overflow:hidden;margin-bottom:1rem">
            <img src="../assets/images/bar.png" alt="Chart" style="width:100%;height:100%;object-fit:cover">
          </div>
          <div class="d-flex flex-column gap-2">
            <?php if (!empty($categories)): ?>
              <?php foreach ($categories as $i => $cat): ?>
              <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                  <span class="category-dot <?= $cat_colors[$i % 5] ?>"></span>
                  <small class="text-muted"><?= htmlspecialchars($cat['category'] ?: 'Other') ?></small>
                </div>
                <small class="fw-semibold"><?= $cat['cnt'] ?></small>
              </div>
              <?php endforeach; ?>
            <?php else: ?>
              <small class="text-muted text-center">No approved providers yet.</small>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Pending Applications Table -->
    <div class="chart-card">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h5 class="fw-bold mb-1">Action Required: Pending Applications</h5>
          <?php if ($pending_approvals > 0): ?>
          <span class="alert-badge"><?= $pending_approvals ?> Pending</span>
          <?php else: ?>
          <span class="badge bg-success">No pending applications</span>
          <?php endif; ?>
        </div>
        <a href="adminapproval.php" class="text-decoration-none fw-semibold" style="color:#0f766e">View All</a>
      </div>

      <div class="table-responsive">
        <table class="table table-custom table-hover mb-0">
          <thead>
            <tr>
              <th>Provider Name</th>
              <th>Applied</th>
              <th>Category</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pending_providers)): ?>
            <tr>
              <td colspan="5" class="text-center py-5 text-muted">
                <i class="fas fa-check-circle text-success me-2"></i>No pending applications right now.
              </td>
            </tr>
            <?php else: ?>
            <?php foreach ($pending_providers as $prov): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-3">
                  <div class="provider-logo" style="background:#0f766e;color:white;width:40px;height:40px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;flex-shrink:0">
                    <?= strtoupper(substr($prov['org_name'], 0, 1)) ?>
                  </div>
                  <div>
                    <h6 class="mb-0 fw-semibold"><?= htmlspecialchars($prov['org_name']) ?></h6>
                    <small class="text-muted"><?= htmlspecialchars($prov['contact_name'] ?? '') ?></small>
                  </div>
                </div>
              </td>
              <td class="text-muted"><?= date('d M Y', strtotime($prov['created_at'])) ?></td>
              <td>
                <span class="badge bg-primary bg-opacity-10 text-primary">
                  <?= htmlspecialchars($prov['org_type'] ?? 'General') ?>
                </span>
              </td>
              <td>
                <span class="status-badge status-pending"><i class="fas fa-clock me-1"></i>Pending Review</span>
              </td>
              <td>
                <a href="reviewprovider.php?id=<?= $prov['provider_id'] ?>" class="btn-review">Review</a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('sidebarToggle')?.addEventListener('click', function () {
    document.querySelector('.sidebar')?.classList.toggle('show');
});
</script>
</body>
</html>