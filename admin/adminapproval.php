<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
requireLogin('officer');

$search = trim($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset   = ($page - 1) * $per_page;

// Flash messages
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Build WHERE
$where  = ["p.status = 'pending'"];
$params = [];
if (!empty($search)) {
    $where[]  = "(p.org_name LIKE ? OR p.reg_number LIKE ? OR p.contact_email LIKE ?)";
    $like     = '%' . $search . '%';
    $params   = [$like, $like, $like];
}
$where_sql = 'WHERE ' . implode(' AND ', $where);

// Count
$cnt = $pdo->prepare("SELECT COUNT(*) FROM providers p $where_sql");
$cnt->execute($params);
$total      = (int)$cnt->fetchColumn();
$total_pages = max(1, (int)ceil($total / $per_page));

// Fetch
$stmt = $pdo->prepare("
    SELECT provider_id, org_name, reg_number, org_type,
           contact_name, contact_email, doc_reg, doc_accred, created_at
    FROM providers p $where_sql
    ORDER BY created_at ASC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$providers = $stmt->fetchAll();

// Badge count
$badge = (int)$pdo->query("SELECT COUNT(*) FROM providers WHERE status='pending'")->fetchColumn();

// Officer name from session
$officer_name = $_SESSION['user_name'] ?? 'Officer';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Provider Approvals - EduSkill EMS</title>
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
    <a href="adminapproval.php"     class="nav-item active"><i class="fas fa-user-check"></i><span>Provider Approvals</span>
      <?php if ($badge > 0): ?><span class="nav-badge"><?= $badge ?></span><?php endif; ?>
    </a>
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

<!-- Mobile toggle -->
<button id="mobileMenuBtn" class="md:hidden fixed bottom-6 right-6 w-14 h-14 bg-teal-700 text-white rounded-full shadow-lg z-50 flex items-center justify-center text-2xl">☰</button>

<main class="main-content">

  <!-- Header -->
  <header class="bg-white shadow-sm sticky top-0 z-20">
    <div class="p-6 md:px-10 pb-4 pt-4">
      <nav class="text-xs font-medium text-slate-400 mb-2">
        <a href="admindashboard.php" class="hover:text-teal-700">🏠 Home</a>
        <span class="mx-2">/</span>
        <span class="text-slate-900">Provider Approvals</span>
      </nav>
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mt-2">
        <div>
          <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">
            Pending Provider Approvals
            <?php if ($badge > 0): ?>
            <span class="ml-2 text-sm font-semibold text-white px-3 py-1 rounded-full align-middle" style="background:#0f766e"><?= $badge ?></span>
            <?php endif; ?>
          </h1>
          <p class="text-sm text-slate-500 mt-1">Review and approve or reject training provider applications.</p>
        </div>
      </div>
    </div>
  </header>

  <section class="p-6 md:px-10 space-y-6 pb-20">

    <!-- Flash message -->
    <?php if ($flash): ?>
    <div class="rounded-xl px-4 py-3 text-sm font-medium flex items-center gap-2 <?= str_contains($flash,'approved') ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200' ?>">
      <i class="fas <?= str_contains($flash,'approved') ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
      <?= htmlspecialchars($flash) ?>
    </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
      <form method="GET" action="adminapproval.php" class="flex gap-3">
        <div class="relative flex-1">
          <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400"><i class="fas fa-search text-sm"></i></span>
          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
            placeholder="Search by company name, registration number or email..."
            class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-teal-500 focus:outline-none"/>
        </div>
        <button type="submit" class="px-5 py-2.5 text-white text-sm font-semibold rounded-lg" style="background:#0f766e">
          Search
        </button>
        <?php if ($search): ?>
        <a href="adminapproval.php" class="px-4 py-2.5 border border-slate-200 text-slate-600 text-sm font-medium rounded-lg hover:bg-slate-50">
          Clear
        </a>
        <?php endif; ?>
      </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-50 text-slate-400 text-[11px] font-bold uppercase tracking-widest border-b border-slate-100">
              <th class="py-4 px-6">#</th>
              <th class="py-4 px-6">Company Name</th>
              <th class="py-4 px-6">Applied</th>
              <th class="py-4 px-6">Type</th>
              <th class="py-4 px-6">Documents</th>
              <th class="py-4 px-6 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-sm">

          <?php if (empty($providers)): ?>
            <tr>
              <td colspan="6" class="py-16 text-center text-slate-400">
                <i class="fas fa-check-circle text-4xl mb-3 block text-green-400"></i>
                <?= $search ? 'No providers match your search.' : 'No pending applications. All caught up! ✅' ?>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($providers as $i => $p): ?>
            <tr class="hover:bg-slate-50 transition-colors">
              <td class="py-4 px-6 text-slate-400 text-xs"><?= $offset + $i + 1 ?></td>
              <td class="py-4 px-6">
                <div class="font-bold text-slate-900"><?= htmlspecialchars($p['org_name']) ?></div>
                <div class="text-xs text-slate-400 mt-0.5">Reg: <?= htmlspecialchars($p['reg_number']) ?></div>
                <div class="text-xs text-slate-400"><?= htmlspecialchars($p['contact_email']) ?></div>
              </td>
              <td class="py-4 px-6 text-slate-600 text-xs">
                <?= date('d M Y', strtotime($p['created_at'])) ?>
              </td>
              <td class="py-4 px-6 text-slate-600 text-xs">
                <?= htmlspecialchars($p['org_type'] ?? '—') ?>
              </td>
              <td class="py-4 px-6">
                <?php if (!empty($p['doc_reg'])): ?>
                  <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1 rounded-full bg-green-50 text-green-700">
                    <i class="fas fa-check-circle"></i> Reg cert
                  </span>
                <?php else: ?>
                  <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1 rounded-full bg-red-50 text-red-600">
                    <i class="fas fa-times-circle"></i> Missing
                  </span>
                <?php endif; ?>
                <?php if (!empty($p['doc_accred'])): ?>
                  <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1 rounded-full bg-blue-50 text-blue-600 ml-1">
                    <i class="fas fa-certificate"></i> Accred
                  </span>
                <?php endif; ?>
              </td>
              <td class="py-4 px-6 text-right">
                <a href="reviewprovider.php?id=<?= $p['provider_id'] ?>"
                   class="inline-block text-white px-5 py-1.5 rounded-lg text-xs font-bold hover:opacity-90 transition"
                   style="background:#0f766e">
                  <i class="fas fa-eye mr-1"></i>Review
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>

          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <?php if ($total_pages > 1): ?>
      <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between">
        <div class="text-sm text-slate-500">
          Showing <?= $offset + 1 ?>–<?= min($offset + $per_page, $total) ?> of <?= $total ?> applications
        </div>
        <div class="flex items-center gap-2">
          <?php for ($p = 1; $p <= $total_pages; $p++): ?>
          <a href="?page=<?= $p ?><?= $search ? '&search='.urlencode($search) : '' ?>"
             class="w-8 h-8 flex items-center justify-center rounded border text-sm font-medium transition
             <?= $p === $page ? 'text-white border-teal-700' : 'border-slate-200 text-slate-600 hover:bg-slate-50' ?>"
             style="<?= $p === $page ? 'background:#0f766e' : '' ?>">
            <?= $p ?>
          </a>
          <?php endfor; ?>
        </div>
      </div>
      <?php endif; ?>

    </div>
  </section>
</main>

<!-- Mobile overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black/50 hidden z-40 md:hidden"></div>
<div id="mobileSidebar" class="fixed top-0 left-0 h-full w-64 bg-white z-50 transform -translate-x-full transition-transform duration-300 md:hidden">
  <div class="flex flex-col h-full">
    <div class="flex items-center justify-between p-4 border-b border-slate-100">
      <h2 class="text-lg font-bold">Menu</h2>
      <button id="closeMobileSidebar" class="text-2xl">&times;</button>
    </div>
    <nav class="flex-1 p-4 space-y-2">
      <a href="admindashboard.php"     class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-50 rounded-lg"><i class="fas fa-th-large w-4"></i> Dashboard</a>
      <a href="adminapproval.php"      class="flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg" style="background:#f0fdfa;color:#0f766e"><i class="fas fa-user-check w-4"></i> Provider Approvals</a>
      <a href="learnermanagement.php"  class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-50 rounded-lg"><i class="fas fa-users w-4"></i> Learner Management</a>
      <a href="analyticsreport.php"    class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-50 rounded-lg"><i class="fas fa-chart-line w-4"></i> Analytics</a>
      <a href="../validation/logout.php" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-50 rounded-lg"><i class="fas fa-sign-out-alt w-4"></i> Logout</a>
    </nav>
  </div>
</div>

</body>
</html>