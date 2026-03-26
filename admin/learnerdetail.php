<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
requireLogin('officer');

$user_id      = (int)($_GET['id'] ?? 0);
$officer_name = sanitize($_SESSION['user_name'] ?? 'Officer');

if ($user_id <= 0) {
    header('Location: learnermanagement.php');
    exit;
}

// Fetch learner details
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'learner' LIMIT 1");
$stmt->execute([$user_id]);
$learner = $stmt->fetch();

if (!$learner) {
    header('Location: learnermanagement.php?error=not_found');
    exit;
}

// Fetch enrolments with course info
$stmt = $pdo->prepare("
    SELECT e.enrolment_id, e.status AS enrol_status, e.amount_paid,
           e.payment_ref, e.payment_method, e.enrolled_at,
           c.course_id, c.title AS course_title, c.category, c.duration_hrs,
           c.price, c.mode,
           p.org_name AS provider_name,
           r.rating, r.review_text, r.created_at AS reviewed_at
    FROM enrolments e
    JOIN courses  c ON c.course_id  = e.course_id
    JOIN providers p ON p.provider_id = c.provider_id
    LEFT JOIN reviews r ON r.enrolment_id = e.enrolment_id
    WHERE e.user_id = ?
    ORDER BY e.enrolled_at DESC
");
$stmt->execute([$user_id]);
$enrolments = $stmt->fetchAll();

// Counts
$total_enrolled   = count($enrolments);
$total_completed  = count(array_filter($enrolments, fn($e) => $e['enrol_status'] === 'completed'));
$total_reviews    = count(array_filter($enrolments, fn($e) => !empty($e['rating'])));
$total_spent      = array_sum(array_column($enrolments, 'amount_paid'));

$pending_badge = (int)$pdo->query("SELECT COUNT(*) FROM providers WHERE status='pending'")->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= htmlspecialchars($learner['full_name']) ?> - EduSkill EMS</title>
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
    <div class="container-fluid px-4 h-100 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light d-lg-none" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <nav style="font-size:13px;color:#94a3b8">
          <a href="admindashboard.php" class="text-decoration-none" style="color:#94a3b8">Home</a>
          <span class="mx-2">/</span>
          <a href="learnermanagement.php" class="text-decoration-none" style="color:#94a3b8">Learner Management</a>
          <span class="mx-2">/</span>
          <span style="color:#134e4a;font-weight:600"><?= htmlspecialchars($learner['full_name']) ?></span>
        </nav>
      </div>
      <a href="learnermanagement.php" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i>Back
      </a>
    </div>
  </header>

  <div class="p-4">
    <div class="row g-4">

      <!-- LEFT: Profile Card -->
      <div class="col-lg-3">
        <div class="chart-card text-center mb-4">
          <img src="../assets/images/<?= ($user_id % 2 === 0) ? 'user-image.png' : 'profile.png' ?>"
               alt="Learner" style="width:80px;height:80px;border-radius:50%;object-fit:cover;margin-bottom:12px">
          <h5 class="fw-bold mb-1" style="color:#134e4a"><?= htmlspecialchars($learner['full_name']) ?></h5>
          <span class="badge mb-3 <?= $learner['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
            <?= $learner['is_active'] ? 'Active' : 'Inactive' ?>
          </span>

          <hr>
          <div class="text-start" style="font-size:13px">
            <div class="mb-2">
              <i class="fas fa-envelope me-2" style="color:#0f766e;width:16px"></i>
              <span style="color:#64748b"><?= htmlspecialchars($learner['email']) ?></span>
            </div>
            <?php if (!empty($learner['phone'])): ?>
            <div class="mb-2">
              <i class="fas fa-phone me-2" style="color:#0f766e;width:16px"></i>
              <span style="color:#64748b"><?= htmlspecialchars($learner['phone']) ?></span>
            </div>
            <?php endif; ?>
            <div class="mb-2">
              <i class="fas fa-calendar-alt me-2" style="color:#0f766e;width:16px"></i>
              <span style="color:#64748b">Joined <?= date('d M Y', strtotime($learner['created_at'])) ?></span>
            </div>
            <div>
              <i class="fas fa-id-badge me-2" style="color:#0f766e;width:16px"></i>
              <span style="color:#64748b">ID #<?= str_pad($learner['user_id'], 5, '0', STR_PAD_LEFT) ?></span>
            </div>
          </div>
        </div>

        <!-- Stats mini cards -->
        <div class="chart-card mb-3 text-center">
          <div style="font-size:28px;font-weight:700;color:#0f766e"><?= $total_enrolled ?></div>
          <div style="font-size:12px;color:#64748b">Courses Enrolled</div>
        </div>
        <div class="chart-card mb-3 text-center">
          <div style="font-size:28px;font-weight:700;color:#16a34a"><?= $total_completed ?></div>
          <div style="font-size:12px;color:#64748b">Courses Completed</div>
        </div>
        <div class="chart-card mb-3 text-center">
          <div style="font-size:28px;font-weight:700;color:#d97706"><?= $total_reviews ?></div>
          <div style="font-size:12px;color:#64748b">Reviews Written</div>
        </div>
        <div class="chart-card text-center">
          <div style="font-size:24px;font-weight:700;color:#134e4a">RM <?= number_format($total_spent, 2) ?></div>
          <div style="font-size:12px;color:#64748b">Total Spent</div>
        </div>
      </div>

      <!-- RIGHT: Enrolments + Reviews -->
      <div class="col-lg-9">
        <div class="chart-card">
          <h5 class="fw-bold mb-4" style="color:#134e4a">
            <i class="fas fa-book-open me-2" style="color:#0f766e"></i>
            Course Enrolments (<?= $total_enrolled ?>)
          </h5>

          <?php if (empty($enrolments)): ?>
          <div class="text-center py-5 text-muted">
            <i class="fas fa-graduation-cap fa-3x mb-3 d-block" style="color:#e2e8f0"></i>
            This learner has not enrolled in any courses yet.
          </div>
          <?php else: ?>

          <div class="table-responsive">
            <table class="table table-custom mb-0">
              <thead>
                <tr>
                  <th>Course</th>
                  <th>Provider</th>
                  <th>Enrolled</th>
                  <th>Amount</th>
                  <th>Status</th>
                  <th>Review</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($enrolments as $e): ?>
              <tr>
                <td>
                  <div class="fw-semibold" style="font-size:13px"><?= htmlspecialchars($e['course_title']) ?></div>
                  <small style="color:#64748b">
                    <?= htmlspecialchars($e['category'] ?? '') ?>
                    <?php if ($e['duration_hrs']): ?> · <?= $e['duration_hrs'] ?>h<?php endif; ?>
                    · <?= ucfirst($e['mode'] ?? '') ?>
                  </small>
                </td>
                <td style="font-size:13px;color:#64748b"><?= htmlspecialchars($e['provider_name']) ?></td>
                <td style="font-size:13px;color:#64748b"><?= date('d M Y', strtotime($e['enrolled_at'])) ?></td>
                <td style="font-size:13px;font-weight:600;color:#134e4a">
                  <?= $e['amount_paid'] > 0 ? 'RM '.number_format($e['amount_paid'],2) : 'Free' ?>
                </td>
                <td>
                  <?php
                  $sc = ['confirmed'=>'bg-primary','completed'=>'bg-success','cancelled'=>'bg-danger'];
                  $cls = $sc[$e['enrol_status']] ?? 'bg-secondary';
                  ?>
                  <span class="badge <?= $cls ?> bg-opacity-10 text-<?= str_replace('bg-','',$cls) ?>">
                    <?= ucfirst($e['enrol_status']) ?>
                  </span>
                </td>
                <td>
                  <?php if (!empty($e['rating'])): ?>
                    <div class="d-flex align-items-center gap-1">
                      <?php for ($s=1;$s<=5;$s++): ?>
                      <i class="fas fa-star" style="font-size:11px;color:<?= $s<=$e['rating']?'#f59e0b':'#e2e8f0' ?>"></i>
                      <?php endfor; ?>
                      <span style="font-size:12px;color:#64748b;margin-left:4px"><?= $e['rating'] ?>/5</span>
                    </div>
                    <?php if (!empty($e['review_text'])): ?>
                    <small style="color:#64748b;font-style:italic">
                      "<?= htmlspecialchars(substr($e['review_text'], 0, 60)) ?><?= strlen($e['review_text'])>60?'...':'' ?>"
                    </small>
                    <?php endif; ?>
                  <?php else: ?>
                    <span style="color:#94a3b8;font-size:12px">No review</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <?php endif; ?>
        </div>
      </div>

    </div><!-- /row -->
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('sidebarToggle')?.addEventListener('click',()=>document.getElementById('mainSidebar')?.classList.toggle('show'));
</script>
</body>
</html>