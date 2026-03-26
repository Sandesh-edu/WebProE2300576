<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
requireLogin('provider');

$provider_id   = (int)$_SESSION['provider_id'];
$provider_name = $_SESSION['provider_name'] ?? 'Provider';

// ── KPI stats from DB ─────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT
        COUNT(DISTINCT e.enrolment_id)                                      AS total_enrolments,
        COUNT(DISTINCT e.user_id)                                           AS total_learners,
        COALESCE(SUM(CASE WHEN e.status='confirmed' THEN e.amount_paid END),0) AS total_revenue,
        COUNT(DISTINCT CASE WHEN c.status='published' THEN c.course_id END) AS active_courses
    FROM courses c
    LEFT JOIN enrolments e ON e.course_id = c.course_id
    WHERE c.provider_id = ?
");
$stmt->execute([$provider_id]);
$stats = $stmt->fetch();

$total_enrolments = (int)$stats['total_enrolments'];
$total_learners   = (int)$stats['total_learners'];
$total_revenue    = 'RM ' . number_format((float)$stats['total_revenue'], 2);
$active_courses   = (int)$stats['active_courses'];

// ── Recent enrolments from DB (last 10) ───────────────────────
$stmt = $pdo->prepare("
    SELECT e.enrolment_id, e.full_name, e.enrolled_at,
           e.status AS enrol_status, e.amount_paid,
           c.title AS course_title, c.course_id
    FROM enrolments e
    JOIN courses c ON c.course_id = e.course_id
    WHERE c.provider_id = ?
    ORDER BY e.enrolled_at DESC
    LIMIT 10
");
$stmt->execute([$provider_id]);
$recent = $stmt->fetchAll();

// ── Handle Create/Edit Course modal POST ──────────────────────
$modal_error   = '';
$modal_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_action'])) {
    $action      = $_POST['course_action'];
    $course_id   = (int)($_POST['course_id'] ?? 0);
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $category    = trim($_POST['category']    ?? '');
    $duration    = (int)($_POST['duration_hrs'] ?? 0);
    $price       = (float)($_POST['price']    ?? 0);
    $mode        = $_POST['mode']             ?? 'online';
    $status      = $_POST['status']           ?? 'draft';

    if (empty($title)) {
        $modal_error = 'Course title is required.';
    } else {
        if ($action === 'create') {
            $stmt = $pdo->prepare("
                INSERT INTO courses (provider_id, title, description, category, duration_hrs, price, mode, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$provider_id, $title, $description, $category, $duration, $price, $mode, $status]);
            $modal_success = "Course \"$title\" created successfully!";
        } elseif ($action === 'edit' && $course_id > 0) {
            $stmt = $pdo->prepare("
                UPDATE courses SET title=?, description=?, category=?, duration_hrs=?, price=?, mode=?, status=?
                WHERE course_id=? AND provider_id=?
            ");
            $stmt->execute([$title, $description, $category, $duration, $price, $mode, $status, $course_id, $provider_id]);
            $modal_success = "Course \"$title\" updated successfully!";
        } elseif ($action === 'delete' && $course_id > 0) {
            $stmt = $pdo->prepare("DELETE FROM courses WHERE course_id=? AND provider_id=?");
            $stmt->execute([$course_id, $provider_id]);
            $modal_success = 'Course deleted successfully.';
        }
        // Refresh stats after change
        header('Location: providerdashboard.php?msg=' . urlencode($modal_success));
        exit;
    }
}

$flash = $_GET['msg'] ?? $modal_success;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
  <style>
    body { font-family: 'Inter', sans-serif; }
    .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; }
    .modal-overlay.open { display:flex; }
    .modal-box { background:white; border-radius:20px; padding:32px; width:100%; max-width:560px; max-height:90vh; overflow-y:auto; box-shadow:0 25px 60px rgba(0,0,0,0.2); }
  </style>
</head>
<body style="background:#f8fafc">

<!-- ══ SIDEBAR ══════════════════════════════════════════════ -->
<aside class="sidebar" id="mainSidebar">
  <div class="sidebar-brand">
    <img src="../assets/images/edulogo.jpg" alt="EMS" class="w-9 h-9 rounded-lg object-cover flex-shrink-0">
    <div>
      <p class="text-white text-sm font-bold mb-0 leading-tight">EduSkill EMS</p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Provider Portal</p>
    </div>
  </div>
  <nav class="py-3 flex-1">
    <a href="providerdashboard.php"   class="nav-item active"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
    <a href="managecourses.php"       class="nav-item"><i class="fas fa-book-open"></i><span>Manage Courses</span></a>
    <a href="../admin/analyticsreport.php" class="nav-item"><i class="fas fa-chart-bar"></i><span>Reports</span></a>
    <a href="../action/settings.php"  class="nav-item"><i class="fas fa-cog"></i><span>Settings</span></a>
    <a href="../validation/logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
  </nav>
  <div class="sidebar-user">
    <img src="../assets/images/profile1.png" alt="Provider" style="width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0">
    <div>
      <p class="text-white text-sm font-semibold mb-0"><?= htmlspecialchars($provider_name) ?></p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Training Provider</p>
    </div>
  </div>
</aside>

<!-- ══ MAIN CONTENT ═════════════════════════════════════════ -->
<main class="main-content">

  <!-- Top bar -->
  <header style="background:white;border-bottom:1px solid #e2e8f0;height:64px;display:flex;align-items:center;padding:0 2rem;position:sticky;top:0;z-index:100">
    <button onclick="document.getElementById('mainSidebar').classList.toggle('show')"
      class="lg:hidden mr-4 p-2 rounded-lg text-gray-500 hover:bg-gray-100">
      <i class="fas fa-bars"></i>
    </button>
    <div>
      <h4 class="font-bold mb-0" style="color:#134e4a;font-size:18px">Provider Dashboard</h4>
      <p class="text-xs text-gray-400 mb-0"><?= date('l, d F Y') ?></p>
    </div>
    <div class="ml-auto flex items-center gap-3">
      <img src="../assets/images/profile1.png" alt="P" style="width:36px;height:36px;border-radius:50%;object-fit:cover">
    </div>
  </header>

  <div class="p-6 lg:p-8">

    <!-- Flash message -->
    <?php if ($flash): ?>
    <div class="mb-6 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2"
         style="background:#f0fdfa;border:1px solid #99f6e4;color:#0f766e">
      <i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash) ?>
    </div>
    <?php endif; ?>

    <?php if ($modal_error): ?>
    <div class="mb-6 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2"
         style="background:#fef2f2;border:1px solid #fecaca;color:#dc2626">
      <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($modal_error) ?>
    </div>
    <?php endif; ?>

    <!-- Header row -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
      <div>
        <h1 class="text-3xl font-bold mb-1" style="color:#134e4a">Dashboard</h1>
        <p class="text-gray-500">Welcome back, <?= htmlspecialchars($provider_name) ?></p>
      </div>
      <button onclick="openCreateModal()"
        class="flex items-center gap-2 text-white font-semibold px-6 py-3 rounded-xl shadow-lg hover:opacity-90 transition"
        style="background:#0f766e">
        <i class="fas fa-plus"></i> Create Course
      </button>
    </div>

    <!-- ── KPI CARDS (real DB data) ─────────────────────── -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
      <?php
      $cards = [
        ['Total Enrollments', $total_enrolments, 'fa-clipboard-list', '#dbeafe', '#1d4ed8'],
        ['Total Learners',    $total_learners,   'fa-users',          '#dcfce7', '#16a34a'],
        ['Total Revenue',     $total_revenue,    'fa-dollar-sign',    '#fef3c7', '#d97706'],
        ['Active Courses',    $active_courses,   'fa-book-open',      '#f3e8ff', '#7c3aed'],
      ];
      foreach ($cards as [$label, $value, $icon, $bg, $color]):
      ?>
      <div class="bg-white p-6 rounded-2xl border shadow-sm hover:shadow-md transition" style="border-color:#f1f5f9">
        <div class="flex items-start justify-between mb-3">
          <div>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1"><?= $label ?></p>
            <p class="text-2xl font-bold" style="color:#134e4a"><?= $value ?></p>
          </div>
          <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background:<?= $bg ?>">
            <i class="fas <?= $icon ?> text-lg" style="color:<?= $color ?>"></i>
          </div>
        </div>
        <p class="text-xs text-gray-400">Live data from your courses</p>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- ── RECENT ENROLMENTS (real DB data) ─────────────── -->
    <div class="bg-white rounded-2xl border shadow-sm overflow-hidden" style="border-color:#f1f5f9">
      <div class="px-6 py-5 border-b flex items-center justify-between" style="border-color:#f1f5f9">
        <h2 class="text-lg font-bold flex items-center gap-2" style="color:#134e4a">
          <i class="fas fa-clock text-teal-600"></i> Recent Enrolments
        </h2>
        <a href="managecourses.php" class="text-sm font-semibold hover:underline" style="color:#0f766e">
          Manage Courses →
        </a>
      </div>

      <?php if (empty($recent)): ?>
      <div class="py-16 text-center">
        <i class="fas fa-users text-4xl mb-3 block" style="color:#e2e8f0"></i>
        <p class="font-semibold text-gray-500">No enrolments yet</p>
        <p class="text-sm text-gray-400 mt-1">Publish a course to start receiving enrolments</p>
        <button onclick="openCreateModal()" class="mt-4 px-5 py-2.5 rounded-xl text-white text-sm font-semibold" style="background:#0f766e">
          Create Your First Course
        </button>
      </div>
      <?php else: ?>
      <div class="overflow-x-auto">
        <table class="min-w-full">
          <thead style="background:#f8fafc">
            <tr>
              <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Student</th>
              <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Course</th>
              <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
              <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
              <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent as $i => $e):
              $initials = strtoupper(implode('', array_map(fn($w)=>$w[0], explode(' ', trim($e['full_name'])))));
              $initials = substr($initials, 0, 2);
              $colors   = ['#dbeafe|#1d4ed8','#dcfce7|#16a34a','#f3e8ff|#7c3aed','#fef3c7|#d97706','#fce7f3|#be185d'];
              [$bg,$fg] = explode('|', $colors[$i % 5]);
              $sc = ['confirmed'=>['#dbeafe','#1d4ed8','Confirmed'],'completed'=>['#dcfce7','#16a34a','Completed'],'cancelled'=>['#fee2e2','#dc2626','Cancelled']];
              [$sbg,$sfg,$slbl] = $sc[$e['enrol_status']] ?? ['#f1f5f9','#64748b',ucfirst($e['enrol_status'])];
            ?>
            <tr class="border-t hover:bg-gray-50 transition" style="border-color:#f1f5f9">
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0"
                       style="background:<?= $bg ?>;color:<?= $fg ?>">
                    <?= htmlspecialchars($initials) ?>
                  </div>
                  <span class="text-sm font-medium" style="color:#134e4a"><?= htmlspecialchars($e['full_name']) ?></span>
                </div>
              </td>
              <td class="px-6 py-4 text-sm text-gray-600 max-w-xs">
                <span class="line-clamp-1"><?= htmlspecialchars($e['course_title']) ?></span>
              </td>
              <td class="px-6 py-4 text-sm text-gray-500"><?= date('d M Y', strtotime($e['enrolled_at'])) ?></td>
              <td class="px-6 py-4 text-sm font-semibold" style="color:#134e4a">
                <?= $e['amount_paid'] > 0 ? 'RM '.number_format($e['amount_paid'],2) : 'Free' ?>
              </td>
              <td class="px-6 py-4">
                <span class="px-3 py-1 rounded-full text-xs font-semibold" style="background:<?= $sbg ?>;color:<?= $sfg ?>">
                  <?= $slbl ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="px-6 py-3 border-t text-xs text-gray-400" style="border-color:#f1f5f9">
        Showing <?= count($recent) ?> most recent enrolments across all your courses
      </div>
      <?php endif; ?>
    </div>

  </div><!-- /p-6 -->
</main>

<!-- ══ CREATE COURSE MODAL ══════════════════════════════════ -->
<div class="modal-overlay" id="createModal" onclick="if(event.target===this)closeCreateModal()">
  <div class="modal-box">
    <div class="flex items-center justify-between mb-6">
      <div>
        <h3 class="text-xl font-bold" style="color:#134e4a">Create New Course</h3>
        <p class="text-sm text-gray-400 mt-0.5">Fill in the details below to publish a new course</p>
      </div>
      <button onclick="closeCreateModal()" class="w-9 h-9 rounded-full flex items-center justify-center hover:bg-gray-100 text-gray-400">
        <i class="fas fa-times"></i>
      </button>
    </div>

    <form method="POST" action="providerdashboard.php">
      <input type="hidden" name="course_action" value="create">

      <div class="mb-4">
  <label class="block text-sm font-semibold text-gray-700 mb-1.5">Course Title <span class="text-red-500">*</span></label>
  <input type="text" name="title" required placeholder="e.g. Introduction to Python Programming" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2 **focus:ring-[#0f766e]**">
</div>

      <div class="mb-4">
        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Description</label>
        <textarea name="description" rows="3" placeholder="Briefly describe what learners will gain from this course..."
          class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2 resize-none"></textarea>
      </div>

      <div class="grid grid-cols-2 gap-4 mb-4">
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-1.5">Category</label>
          <select name="category" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none">
            <option value="">-- Select Category --</option>
            <?php foreach (['Development','Data Science','Design','Business','Marketing','Finance','Language','Agriculture','Technology','Vocational','Healthcare'] as $cat): ?>
            <option value="<?= $cat ?>"><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-1.5">Mode</label>
          <select name="mode" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none">
            <option value="online">Online</option>
            <option value="physical">Physical</option>
            <option value="hybrid">Hybrid</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-4 mb-4">
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-1.5">Duration (hours)</label>
          <input type="number" name="duration_hrs" min="1" max="999" placeholder="e.g. 20"
            class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none">
        </div>
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-1.5">Price (RM)</label>
          <input type="number" name="price" min="0" step="0.01" placeholder="0.00 for free"
            class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none">
        </div>
      </div>

      <div class="mb-6">
        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Status</label>
        <select name="status" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none">
          <option value="draft">Draft — save but don't publish yet</option>
          <option value="published">Published — make it live immediately</option>
        </select>
      </div>

      <div class="flex gap-3">
        <button type="button" onclick="closeCreateModal()"
          class="flex-1 py-3 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50 transition">
          Cancel
        </button>
        <button type="submit"
          class="flex-1 py-3 rounded-xl text-white text-sm font-semibold hover:opacity-90 transition"
          style="background:#0f766e">
          <i class="fas fa-plus mr-2"></i> Create Course
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function openCreateModal()  { document.getElementById('createModal').classList.add('open');    document.body.style.overflow='hidden'; }
function closeCreateModal() { document.getElementById('createModal').classList.remove('open'); document.body.style.overflow=''; }
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeCreateModal(); });
</script>
</body>
</html>