<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
requireLogin('officer');

$officer_name = sanitize($_SESSION['user_name'] ?? 'Officer');
$search   = trim($_GET['search'] ?? '');
$status   = trim($_GET['status'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset   = ($page - 1) * $per_page;

// Build WHERE
$where  = ["u.role = 'learner'"];
$params = [];
if (!empty($search)) {
    $where[]  = "(u.full_name LIKE ? OR u.email LIKE ?)";
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($status === 'active')   { $where[] = "u.is_active = 1"; }
if ($status === 'inactive') { $where[] = "u.is_active = 0"; }
$wsql = 'WHERE ' . implode(' AND ', $where);

// Count
$cnt = $pdo->prepare("SELECT COUNT(*) FROM users u $wsql");
$cnt->execute($params);
$total       = (int)$cnt->fetchColumn();
$total_pages = max(1, (int)ceil($total / $per_page));

// Fetch learners
$stmt = $pdo->prepare("
    SELECT u.user_id, u.full_name, u.email, u.phone, u.is_active, u.created_at,
           COUNT(DISTINCT e.enrolment_id) AS enrolled,
           COUNT(DISTINCT CASE WHEN e.status='completed' THEN e.enrolment_id END) AS completed
    FROM users u
    LEFT JOIN enrolments e ON e.user_id = u.user_id
    $wsql
    GROUP BY u.user_id
    ORDER BY u.created_at DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$learners = $stmt->fetchAll();

// KPIs
$kpi = $pdo->query("
    SELECT COUNT(*) AS total,
           SUM(is_active) AS active_count,
           (SELECT COUNT(*) FROM enrolments) AS total_enrolments,
           (SELECT COUNT(*) FROM reviews)    AS total_reviews
    FROM users WHERE role='learner'
")->fetch();

$pending_badge = (int)$pdo->query("SELECT COUNT(*) FROM providers WHERE status='pending'")->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Learner Management - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css"/>
</head>
<body style="font-family:Inter,sans-serif">

<!-- Sidebar -->
<aside class="sidebar" id="mainSidebar">
  <div class="sidebar-brand">
    <img src="../assets/images/edulogo.jpg" alt="EMS" class="w-9 h-9 rounded-lg object-cover flex-shrink-0">
    <div>
      <p class="text-white text-sm font-bold mb-0 leading-tight">EduSkill EMS</p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Ministry Portal</p>
    </div>
  </div>
  <nav class="py-3 flex-1">
    <a href="admindashboard.php"     class="nav-item"><i class="fas fa-th-large"></i><span>Dashboard</span></a>
    <a href="adminapproval.php"      class="nav-item"><i class="fas fa-user-check"></i><span>Provider Approvals</span>
      <?php if ($pending_badge > 0): ?><span class="nav-badge"><?= $pending_badge ?></span><?php endif; ?>
    </a>
    <a href="learnermanagement.php"  class="nav-item active"><i class="fas fa-users"></i><span>Learner Management</span></a>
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

<main class="main-content">
  <!-- Header -->
  <header class="top-header">
    <div class="container-fluid px-4">
      <div class="d-flex justify-content-between align-items-center h-100">
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-light d-lg-none" id="sidebarToggle"><i class="fas fa-bars"></i></button>
          <div>
            <h4 class="mb-0 fw-bold" style="color:#134e4a">Learner Management</h4>
            <small style="color:#64748b"><?= number_format($kpi['total']) ?> registered learners</small>
          </div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <form method="GET" class="d-none d-md-flex input-group input-group-sm" style="width:280px">
            <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
              class="form-control border-start-0 bg-light" placeholder="Search name or email..."/>
          </form>
          <a href="../validation/logout.php" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-sign-out-alt me-1"></i>Logout
          </a>
        </div>
      </div>
    </div>
  </header>

  <div class="p-4">

    <!-- KPI Cards -->
    <div class="row g-4 mb-4">
      <div class="col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div><div class="stat-label mb-1">Total Learners</div>
            <div class="stat-value"><?= number_format($kpi['total']) ?></div></div>
            <div class="stat-icon" style="background:#f0fdfa;color:#0f766e"><i class="fas fa-user-graduate"></i></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div><div class="stat-label mb-1">Active Learners</div>
            <div class="stat-value"><?= number_format($kpi['active_count']) ?></div></div>
            <div class="stat-icon" style="background:#dcfce7;color:#16a34a"><i class="fas fa-signal"></i></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div><div class="stat-label mb-1">Total Enrolments</div>
            <div class="stat-value"><?= number_format($kpi['total_enrolments']) ?></div></div>
            <div class="stat-icon" style="background:#fef3c7;color:#d97706"><i class="fas fa-graduation-cap"></i></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div><div class="stat-label mb-1">Reviews Submitted</div>
            <div class="stat-value"><?= number_format($kpi['total_reviews']) ?></div></div>
            <div class="stat-icon" style="background:#fef3c7;color:#d97706"><i class="fas fa-star"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filter + Table -->
    <div class="chart-card">
      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h5 class="fw-bold mb-0" style="color:#134e4a">All Learners</h5>
        <form method="GET" class="d-flex gap-2 align-items-center">
          <?php if (!empty($search)): ?>
          <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
          <?php endif; ?>
          <select name="status" class="form-select form-select-sm" style="width:130px" onchange="this.form.submit()">
            <option value=""     <?= $status===''         ? 'selected':'' ?>>All Status</option>
            <option value="active"   <?= $status==='active'   ? 'selected':'' ?>>Active</option>
            <option value="inactive" <?= $status==='inactive' ? 'selected':'' ?>>Inactive</option>
          </select>
          <?php if (!empty($search) || !empty($status)): ?>
          <a href="learnermanagement.php" class="btn btn-sm btn-outline-secondary">Clear</a>
          <?php endif; ?>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-custom table-hover mb-0">
          <thead>
            <tr>
              <th>#</th><th>Learner</th><th>Email</th>
              <th>Enrolled</th><th>Completed</th><th>Status</th><th>Joined</th><th>Action</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($learners)): ?>
            <tr><td colspan="8" class="text-center py-5 text-muted">
              <i class="fas fa-users me-2"></i>
              <?= $search ? 'No learners match your search.' : 'No learners registered yet.' ?>
            </td></tr>
          <?php else: ?>
          <?php foreach ($learners as $i => $l): ?>
            <tr style="cursor:pointer" onclick="window.location='learnerdetail.php?id=<?= $l['user_id'] ?>'">
              <td class="text-muted small"><?= $offset + $i + 1 ?></td>
              <td>
                <div class="d-flex align-items-center gap-3">
                  <img src="../assets/images/<?= ($i % 2 === 0) ? 'profile.png' : 'user-image.png' ?>"
                       alt="L" style="width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0">
                  <div>
                    <h6 class="mb-0 fw-semibold"><?= htmlspecialchars($l['full_name']) ?></h6>
                    <small style="color:#64748b">Learner</small>
                  </div>
                </div>
              </td>
              <td style="color:#64748b"><?= htmlspecialchars($l['email']) ?></td>
              <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= $l['enrolled'] ?></span></td>
              <td><span class="badge bg-success bg-opacity-10 text-success"><?= $l['completed'] ?></span></td>
              <td>
                <?php if ($l['is_active']): ?>
                <span class="status-badge status-completed">Active</span>
                <?php else: ?>
                <span class="status-badge status-pending">Inactive</span>
                <?php endif; ?>
              </td>
              <td style="color:#64748b"><?= date('M Y', strtotime($l['created_at'])) ?></td>
              <td>
                <a href="learnerdetail.php?id=<?= $l['user_id'] ?>"
                   class="btn btn-sm text-white" style="background:#0f766e;border-radius:8px"
                   onclick="event.stopPropagation()">
                  <i class="fas fa-eye me-1"></i>View
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="d-flex justify-content-between align-items-center p-3 border-top flex-wrap gap-2">
        <small class="text-muted">Showing <?= $offset+1 ?>–<?= min($offset+$per_page,$total) ?> of <?= number_format($total) ?> learners</small>
        <?php if ($total_pages > 1): ?>
        <nav>
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $page<=1?'disabled':'' ?>">
              <a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">Previous</a>
            </li>
            <?php for ($p=max(1,$page-2); $p<=min($total_pages,$page+2); $p++): ?>
            <li class="page-item <?= $p===$page?'active':'' ?>">
              <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>"
                 <?= $p===$page ? 'style="background:#0f766e;border-color:#0f766e"' : '' ?>>
                <?= $p ?>
              </a>
            </li>
            <?php endfor; ?>
            <li class="page-item <?= $page>=$total_pages?'disabled':'' ?>">
              <a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">Next</a>
            </li>
          </ul>
        </nav>
        <?php endif; ?>
      </div>
    </div>

  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('sidebarToggle')?.addEventListener('click',()=>document.getElementById('mainSidebar')?.classList.toggle('show'));
</script>
</body>
</html>