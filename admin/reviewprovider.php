<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
requireLogin('officer');

$provider_id = (int)($_GET['id'] ?? 0);
if ($provider_id <= 0) {
    header('Location: adminapproval.php');
    exit;
}

// Fetch provider
$stmt = $pdo->prepare("
    SELECT p.*, u.full_name AS reviewed_by_name
    FROM providers p
    LEFT JOIN users u ON u.user_id = p.approved_by
    WHERE p.provider_id = ?
    LIMIT 1
");
$stmt->execute([$provider_id]);
$p = $stmt->fetch();

if (!$p) {
    header('Location: adminapproval.php?error=not_found');
    exit;
}

$officer_name = $_SESSION['user_name'] ?? 'Officer';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Review: <?= htmlspecialchars($p['org_name']) ?> - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
</head>
<script src="../assets/js/Pramisha_Sandesh.js"></script>
<body class="text-slate-700">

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
    <a href="admindashboard.php"    class="nav-item"><i class="fas fa-th-large"></i><span>Dashboard</span></a>
    <a href="adminapproval.php"     class="nav-item active"><i class="fas fa-user-check"></i><span>Provider Approvals</span></a>
    <a href="learnermanagement.php" class="nav-item"><i class="fas fa-users"></i><span>Learner Management</span></a>
    <a href="analyticsreport.php"   class="nav-item"><i class="fas fa-chart-line"></i><span>Analytics</span></a>
    <a href="../action/settings.php" class="nav-item"><i class="fas fa-cog"></i><span>Settings</span></a>
    <a href="../validation/logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
  </nav>
  <div class="sidebar-user">
    <img src="../assets/images/profile2.png" alt="Officer" class="rounded-full object-cover flex-shrink-0" style="width:36px;height:36px">
    <div>
      <p class="text-white text-sm font-semibold mb-0"><?= htmlspecialchars($officer_name) ?></p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Senior Officer</p>
    </div>
  </div>
</aside>

<main class="main-content">

  <!-- Header -->
  <header class="bg-white shadow-sm sticky top-0 z-20 px-6 md:px-10 py-4">
    <nav class="text-xs font-medium text-slate-400 mb-2">
      <a href="admindashboard.php"  class="hover:text-teal-700">🏠 Home</a>
      <span class="mx-2">/</span>
      <a href="adminapproval.php"   class="hover:text-teal-700">Provider Approvals</a>
      <span class="mx-2">/</span>
      <span class="text-slate-900"><?= htmlspecialchars($p['org_name']) ?></span>
    </nav>
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-extrabold text-slate-900">Review Application</h1>
      <a href="adminapproval.php" class="text-sm text-slate-500 hover:text-teal-700 flex items-center gap-1">
        <i class="fas fa-arrow-left text-xs"></i> Back to list
      </a>
    </div>
  </header>

  <section class="p-6 md:px-10 pb-20 space-y-6">

    <!-- Status banner -->
    <?php if ($p['status'] === 'approved'): ?>
    <div class="rounded-xl px-5 py-4 bg-green-50 border border-green-200 flex items-center gap-3">
      <i class="fas fa-check-circle text-green-600 text-xl"></i>
      <div>
        <p class="font-semibold text-green-800">Application Approved</p>
        <p class="text-xs text-green-600 mt-0.5">Approved by <?= htmlspecialchars($p['reviewed_by_name'] ?? 'Officer') ?> on <?= $p['approved_at'] ? date('d M Y', strtotime($p['approved_at'])) : '—' ?></p>
      </div>
    </div>
    <?php elseif ($p['status'] === 'rejected'): ?>
    <div class="rounded-xl px-5 py-4 bg-red-50 border border-red-200 flex items-center gap-3">
      <i class="fas fa-times-circle text-red-600 text-xl"></i>
      <div>
        <p class="font-semibold text-red-800">Application Rejected</p>
        <p class="text-xs text-red-600 mt-0.5">Reviewed by <?= htmlspecialchars($p['reviewed_by_name'] ?? 'Officer') ?> on <?= $p['approved_at'] ? date('d M Y', strtotime($p['approved_at'])) : '—' ?></p>
      </div>
    </div>
    <?php else: ?>
    <div class="rounded-xl px-5 py-4 bg-amber-50 border border-amber-200 flex items-center gap-3">
      <i class="fas fa-clock text-amber-500 text-xl"></i>
      <div>
        <p class="font-semibold text-amber-800">Pending Review</p>
        <p class="text-xs text-amber-600 mt-0.5">Applied on <?= date('d M Y, h:i A', strtotime($p['created_at'])) ?></p>
      </div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

      <!-- Left: Provider Details -->
      <div class="lg:col-span-2 space-y-6">

        <!-- Organisation Info -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
          <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-4">Organisation Information</h3>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <p class="text-xs text-slate-400 mb-0.5">Organisation Name</p>
              <p class="font-semibold text-slate-900"><?= htmlspecialchars($p['org_name']) ?></p>
            </div>
            <div>
              <p class="text-xs text-slate-400 mb-0.5">Registration Number</p>
              <p class="font-semibold text-slate-900"><?= htmlspecialchars($p['reg_number']) ?></p>
            </div>
            <div>
              <p class="text-xs text-slate-400 mb-0.5">Organisation Type</p>
              <p class="font-semibold text-slate-900"><?= htmlspecialchars($p['org_type'] ?? '—') ?></p>
            </div>
            <div>
              <p class="text-xs text-slate-400 mb-0.5">Application Date</p>
              <p class="font-semibold text-slate-900"><?= date('d M Y', strtotime($p['created_at'])) ?></p>
            </div>
            <div class="md:col-span-2">
              <p class="text-xs text-slate-400 mb-0.5">Organisation Profile</p>
              <p class="text-slate-700 text-sm leading-relaxed"><?= nl2br(htmlspecialchars($p['org_profile'] ?? '—')) ?></p>
            </div>
            <div class="md:col-span-2">
              <p class="text-xs text-slate-400 mb-0.5">Business Address</p>
              <p class="text-slate-700 text-sm"><?= nl2br(htmlspecialchars($p['address'] ?? '—')) ?></p>
            </div>
          </div>
        </div>

        <!-- Contact Info -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
          <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-4">Contact Person</h3>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <p class="text-xs text-slate-400 mb-0.5">Full Name</p>
              <p class="font-semibold text-slate-900"><?= htmlspecialchars($p['contact_name'] ?? '—') ?></p>
            </div>
            <div>
              <p class="text-xs text-slate-400 mb-0.5">Phone Number</p>
              <p class="font-semibold text-slate-900"><?= htmlspecialchars($p['phone'] ?? '—') ?></p>
            </div>
            <div>
              <p class="text-xs text-slate-400 mb-0.5">Contact Email</p>
              <p class="font-semibold text-slate-900"><?= htmlspecialchars($p['contact_email'] ?? '—') ?></p>
            </div>
            <div>
              <p class="text-xs text-slate-400 mb-0.5">Login Email</p>
              <p class="font-semibold text-slate-900"><?= htmlspecialchars($p['login_email'] ?? '—') ?></p>
            </div>
          </div>
        </div>

        <!-- Documents -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
          <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-4">Submitted Documents</h3>
          <div class="space-y-3">

            <!-- Registration Certificate -->
            <div class="flex items-center justify-between p-4 rounded-xl border <?= !empty($p['doc_reg']) ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' ?>">
              <div class="flex items-center gap-3">
                <i class="fas <?= !empty($p['doc_reg']) ? 'fa-file-check text-green-600' : 'fa-file-times text-red-500' ?> text-xl"></i>
                <div>
                  <p class="text-sm font-semibold <?= !empty($p['doc_reg']) ? 'text-green-800' : 'text-red-800' ?>">
                    Company Registration Certificate
                  </p>
                  <p class="text-xs <?= !empty($p['doc_reg']) ? 'text-green-600' : 'text-red-500' ?>">
                    <?= !empty($p['doc_reg']) ? 'Uploaded' : 'Not uploaded — Required' ?>
                  </p>
                </div>
              </div>
              <?php if (!empty($p['doc_reg'])): ?>
              <a href="../uploads/documents/<?= urlencode($p['doc_reg']) ?>" target="_blank"
                 class="text-xs font-semibold text-white px-4 py-2 rounded-lg flex items-center gap-1"
                 style="background:#0f766e">
                <i class="fas fa-eye"></i> View
              </a>
              <?php endif; ?>
            </div>

            <!-- Accreditation Certificate -->
            <div class="flex items-center justify-between p-4 rounded-xl border <?= !empty($p['doc_accred']) ? 'bg-blue-50 border-blue-200' : 'bg-slate-50 border-slate-200' ?>">
              <div class="flex items-center gap-3">
                <i class="fas <?= !empty($p['doc_accred']) ? 'fa-certificate text-blue-600' : 'fa-certificate text-slate-400' ?> text-xl"></i>
                <div>
                  <p class="text-sm font-semibold <?= !empty($p['doc_accred']) ? 'text-blue-800' : 'text-slate-500' ?>">
                    Accreditation Certificate
                  </p>
                  <p class="text-xs <?= !empty($p['doc_accred']) ? 'text-blue-600' : 'text-slate-400' ?>">
                    <?= !empty($p['doc_accred']) ? 'Uploaded' : 'Not uploaded (optional)' ?>
                  </p>
                </div>
              </div>
              <?php if (!empty($p['doc_accred'])): ?>
              <a href="../uploads/documents/<?= urlencode($p['doc_accred']) ?>" target="_blank"
                 class="text-xs font-semibold text-white px-4 py-2 rounded-lg flex items-center gap-1"
                 style="background:#0f766e">
                <i class="fas fa-eye"></i> View
              </a>
              <?php endif; ?>
            </div>

          </div>
        </div>

      </div><!-- /left -->

      <!-- Right: Decision Panel -->
      <div class="space-y-4">

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 sticky top-24">
          <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-4">Decision</h3>

          <?php if ($p['status'] === 'pending'): ?>

          <!-- Approve -->
          <form method="POST" action="approveProcess.php"
                onsubmit="return confirm('Approve <?= addslashes(htmlspecialchars($p['org_name'])) ?>? They will be notified by email.')">
            <input type="hidden" name="provider_id" value="<?= $p['provider_id'] ?>">
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="redirect" value="reviewprovider.php?id=<?= $p['provider_id'] ?>">
            <button type="submit"
              class="w-full text-white font-bold py-3 px-4 rounded-xl mb-3 flex items-center justify-center gap-2 hover:opacity-90 transition"
              style="background:#16a34a">
              <i class="fas fa-check-circle text-lg"></i> Approve Provider
            </button>
          </form>

          <!-- Reject -->
          <form method="POST" action="approveProcess.php"
                onsubmit="return confirm('Reject <?= addslashes(htmlspecialchars($p['org_name'])) ?>? This cannot be undone easily.')">
            <input type="hidden" name="provider_id" value="<?= $p['provider_id'] ?>">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="redirect" value="reviewprovider.php?id=<?= $p['provider_id'] ?>">
            <button type="submit"
              class="w-full font-bold py-3 px-4 rounded-xl flex items-center justify-center gap-2 hover:bg-red-50 transition"
              style="border:2px solid #dc2626;color:#dc2626;background:white">
              <i class="fas fa-times-circle text-lg"></i> Reject Application
            </button>
          </form>

          <p class="text-xs text-slate-400 text-center mt-4">
            The provider will receive an email notification of your decision.
          </p>

          <?php else: ?>
          <div class="text-center py-4">
            <span class="inline-block px-4 py-2 rounded-full text-sm font-semibold
              <?= $p['status'] === 'approved' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
              <?= ucfirst($p['status']) ?>
            </span>
            <p class="text-xs text-slate-400 mt-3">This application has already been processed.</p>
          </div>
          <?php endif; ?>

        </div>

        <!-- Quick info card -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
          <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">Checklist</h3>
          <ul class="space-y-2 text-sm">
            <li class="flex items-center gap-2 <?= !empty($p['org_name']) ? 'text-green-600' : 'text-red-500' ?>">
              <i class="fas <?= !empty($p['org_name']) ? 'fa-check' : 'fa-times' ?> text-xs w-4"></i>
              Organisation name provided
            </li>
            <li class="flex items-center gap-2 <?= !empty($p['reg_number']) ? 'text-green-600' : 'text-red-500' ?>">
              <i class="fas <?= !empty($p['reg_number']) ? 'fa-check' : 'fa-times' ?> text-xs w-4"></i>
              Registration number provided
            </li>
            <li class="flex items-center gap-2 <?= !empty($p['contact_email']) ? 'text-green-600' : 'text-red-500' ?>">
              <i class="fas <?= !empty($p['contact_email']) ? 'fa-check' : 'fa-times' ?> text-xs w-4"></i>
              Contact email provided
            </li>
            <li class="flex items-center gap-2 <?= !empty($p['doc_reg']) ? 'text-green-600' : 'text-red-500' ?>">
              <i class="fas <?= !empty($p['doc_reg']) ? 'fa-check' : 'fa-times' ?> text-xs w-4"></i>
              Registration certificate uploaded
            </li>
            <li class="flex items-center gap-2 <?= !empty($p['doc_accred']) ? 'text-green-600' : 'text-slate-400' ?>">
              <i class="fas <?= !empty($p['doc_accred']) ? 'fa-check' : 'fa-minus' ?> text-xs w-4"></i>
              Accreditation certificate <?= !empty($p['doc_accred']) ? 'uploaded' : '(optional)' ?>
            </li>
          </ul>
        </div>

      </div><!-- /right -->
    </div><!-- /grid -->

  </section>
</main>

</body>
</html>