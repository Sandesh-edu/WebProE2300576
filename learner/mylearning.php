<?php
require_once '../includes/db.php';
require_once '../includes/session.php';
requireLogin('learner');

$user_id   = (int)$_SESSION['user_id'];
$user_name = sanitize($_SESSION['user_name'] ?? '');
$tab       = in_array($_GET['tab'] ?? '', ['all','inprogress','completed']) ? $_GET['tab'] : 'all';

// Build WHERE
$where  = ['e.user_id = ?'];
$params = [$user_id];
if ($tab === 'inprogress') $where[] = "e.status = 'confirmed'";
if ($tab === 'completed')  $where[] = "e.status = 'completed'";
$wsql = 'WHERE ' . implode(' AND ', $where);

// Fetch enrolments
$stmt = $pdo->prepare("
    SELECT e.enrolment_id, e.status AS enrol_status, e.enrolled_at,
           e.amount_paid, e.payment_ref,
           c.course_id, c.title AS course_title, c.category, c.duration_hrs, c.mode,
           p.org_name AS provider_name,
           MAX(CASE WHEN r.user_id = e.user_id THEN 1 ELSE 0 END) AS already_reviewed
    FROM enrolments e
    JOIN courses   c ON c.course_id   = e.course_id
    JOIN providers p ON p.provider_id = c.provider_id
    LEFT JOIN reviews r ON r.course_id = c.course_id AND r.user_id = e.user_id
    $wsql
    GROUP BY e.enrolment_id
    ORDER BY e.enrolled_at DESC
");
$stmt->execute($params);
$enrolments = $stmt->fetchAll();

// Tab counts
$cnt = $pdo->prepare("
    SELECT COUNT(*) AS all_count,
           SUM(status='confirmed') AS inprogress_count,
           SUM(status='completed') AS completed_count
    FROM enrolments WHERE user_id = ?
");
$cnt->execute([$user_id]);
$counts = $cnt->fetch();

// Available courses learner is NOT yet enrolled in (for dropdown)
$avail_stmt = $pdo->prepare("
    SELECT c.course_id, c.title, c.category, c.price, p.org_name
    FROM courses c
    JOIN providers p ON p.provider_id = c.provider_id
    WHERE c.status = 'published'
      AND c.course_id NOT IN (
          SELECT course_id FROM enrolments WHERE user_id = ?
      )
    ORDER BY c.title ASC
    LIMIT 50
");
$avail_stmt->execute([$user_id]);
$available_courses = $avail_stmt->fetchAll();

// Category emojis map
$emoji_map = [
    'Development' => '💻', 'Data Science' => '📊', 'Design' => '🎨',
    'Business' => '💼', 'Marketing' => '📱', 'Finance' => '💰',
    'Language' => '🌐', 'Agriculture' => '🌱', 'Technology' => '🔧',
    'Vocational' => '🛠️',
];
function courseEmoji($cat, $map) {
    foreach ($map as $k => $v) {
        if (stripos($cat ?? '', $k) !== false) return $v;
    }
    return '📚';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Learning - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <style>
    .dropdown-menu-custom {
      display: none; position: absolute; right: 0; top: calc(100% + 8px);
      width: 340px; background: white; border-radius: 16px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.15); border: 1px solid #e2e8f0;
      z-index: 999; max-height: 420px; overflow-y: auto;
    }
    .dropdown-menu-custom.open { display: block; }
    .course-option:hover { background: #f0fdfa; }
  </style>
</head>
<body style="background:#f8fafc;font-family:Inter,sans-serif">

<!-- Navbar -->
<nav class="bg-white border-b sticky top-0 z-50" style="height:64px;border-color:#e2e8f0">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-full flex items-center justify-between">
    <a href="../index.php" class="flex items-center gap-2">
      <img src="../assets/images/edulogo.jpg" alt="EduSkill EMS" class="h-9 w-9 rounded-lg object-cover shadow-sm">
      <span class="font-bold text-xl" style="color:#134e4a">EduSkill <span style="color:#64748b;font-weight:400">EMS</span></span>
    </a>
    <div class="hidden md:flex items-center gap-6">
      <a href="browsecourse.php" class="text-sm font-medium" style="color:#64748b">Browse Courses</a>
      <a href="mylearning.php"   class="text-sm font-semibold" style="color:#0f766e;border-bottom:2px solid #0f766e;padding-bottom:2px">My Learning</a>
    </div>
    <div class="flex items-center gap-3">
      <button class="relative p-2" style="color:#64748b">
        <i class="far fa-bell text-lg"></i>
      </button>
      <img src="../assets/images/profile.png" alt="User" class="w-8 h-8 rounded-full object-cover">
      <a href="../validation/logout.php" class="text-sm font-medium flex items-center gap-1" style="color:#ef4444">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </div>
  </div>
</nav>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

  <!-- Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
    <div>
      <h1 class="text-3xl font-bold" style="color:#134e4a">My Learning</h1>
      <p style="color:#64748b" class="mt-1">Track your enrolled courses and progress</p>
    </div>

    <!-- Enrol Dropdown -->
    <div class="relative" id="enrolDropdownWrapper">
      <button onclick="toggleEnrolDropdown()"
        class="flex items-center gap-2 text-sm font-semibold text-white px-5 py-2.5 rounded-xl shadow-lg"
        style="background:#f59e0b">
        <i class="fas fa-plus"></i> Enrol in New Course
        <i class="fas fa-chevron-down text-xs ml-1" id="enrolChevron"></i>
      </button>

      <div class="dropdown-menu-custom" id="enrolDropdown">
        <!-- Search inside dropdown -->
        <div class="p-3 border-b" style="border-color:#f1f5f9">
          <div class="relative">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" id="courseSearchInput" placeholder="Search courses..."
              oninput="filterDropdownCourses(this.value)"
              class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50 focus:outline-none focus:ring-2">
          </div>
        </div>

        <div id="courseOptionsList">
          <?php if (empty($available_courses)): ?>
          <div class="p-5 text-center text-sm" style="color:#94a3b8">
            <i class="fas fa-check-circle text-green-400 mb-2 block text-2xl"></i>
            You are enrolled in all available courses!
          </div>
          <?php else: ?>
          <?php foreach ($available_courses as $ac): ?>
          <a href="enrolment.php?course_id=<?= $ac['course_id'] ?>"
             class="course-option flex items-start gap-3 px-4 py-3 border-b transition"
             style="border-color:#f8fafc;text-decoration:none"
             data-title="<?= htmlspecialchars(strtolower($ac['title'])) ?>"
             data-category="<?= htmlspecialchars(strtolower($ac['category'] ?? '')) ?>">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 text-lg" style="background:#f0fdfa">
              <?= courseEmoji($ac['category'], $emoji_map) ?>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-semibold leading-snug" style="color:#134e4a">
                <?= htmlspecialchars($ac['title']) ?>
              </p>
              <p class="text-xs mt-0.5" style="color:#94a3b8"><?= htmlspecialchars($ac['org_name']) ?></p>
              <div class="flex items-center gap-2 mt-1">
                <?php if (!empty($ac['category'])): ?>
                <span class="text-xs px-2 py-0.5 rounded-full" style="background:#f0fdfa;color:#0f766e">
                  <?= htmlspecialchars($ac['category']) ?>
                </span>
                <?php endif; ?>
                <span class="text-xs font-semibold" style="color:#0f766e">
                  <?= $ac['price'] > 0 ? 'RM '.number_format($ac['price'],2) : 'Free' ?>
                </span>
              </div>
            </div>
            <i class="fas fa-arrow-right text-xs mt-1 flex-shrink-0" style="color:#94a3b8"></i>
          </a>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div class="p-3 border-t" style="border-color:#f1f5f9">
          <a href="browsecourse.php" class="block text-center text-sm font-semibold py-2 rounded-lg" style="color:#0f766e;background:#f0fdfa">
            <i class="fas fa-search mr-1"></i>Browse All Courses
          </a>
        </div>
      </div>
    </div><!-- /dropdown wrapper -->
  </div>

  <!-- Tabs -->
  <div class="flex gap-1 border-b mb-6" style="border-color:#e2e8f0">
    <?php
    $tabs = [
        'all'         => 'All Courses ('        . ($counts['all_count']        ?? 0) . ')',
        'inprogress'  => 'In Progress ('        . ($counts['inprogress_count'] ?? 0) . ')',
        'completed'   => 'Completed ('          . ($counts['completed_count']  ?? 0) . ')',
    ];
    foreach ($tabs as $key => $label):
        $active = $tab === $key;
    ?>
    <a href="mylearning.php?tab=<?= $key ?>"
       class="px-4 py-2.5 text-sm font-medium border-b-2 transition <?= $active ? 'border-teal-700 text-teal-700 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
      <?= $label ?>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Course Grid -->
  <?php if (empty($enrolments)): ?>
  <div class="text-center py-20">
    <div class="w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4" style="background:#f0fdfa">
      <i class="fas fa-book-open text-3xl" style="color:#0f766e"></i>
    </div>
    <h3 class="text-xl font-bold mb-2" style="color:#134e4a">No courses here yet</h3>
    <p class="text-sm mb-6" style="color:#64748b">Start your learning journey today</p>
    <a href="browsecourse.php" class="text-white px-6 py-3 rounded-xl font-semibold" style="background:#0f766e">Browse Courses</a>
  </div>

  <?php else: ?>
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach ($enrolments as $row):
      $is_completed  = $row['enrol_status'] === 'completed';
      $is_inprogress = $row['enrol_status'] === 'confirmed';
      $is_cancelled  = $row['enrol_status'] === 'cancelled';
      $progress      = $is_completed ? 100 : ($is_cancelled ? 0 : rand(10, 85));
      $prog_color    = $is_completed ? '#16a34a' : '#0f766e';
      $emoji         = courseEmoji($row['category'], $emoji_map);
    ?>
    <div class="bg-white rounded-2xl p-5 border hover:shadow-md transition" style="border-color:#e2e8f0">

      <!-- Course header -->
      <div class="flex gap-3 mb-4">
        <div class="w-14 h-14 rounded-xl flex items-center justify-center text-2xl flex-shrink-0" style="background:#f0fdfa">
          <?= $emoji ?>
        </div>
        <div class="flex-1 min-w-0">
          <p class="font-semibold text-sm leading-snug" style="color:#134e4a">
            <?= htmlspecialchars($row['course_title']) ?>
          </p>
          <p class="text-xs mt-0.5" style="color:#64748b">
            <?= htmlspecialchars($row['provider_name']) ?>
          </p>
          <?php if (!empty($row['category'])): ?>
          <span class="inline-block text-xs px-2 py-0.5 rounded-full mt-1" style="background:#f1f5f9;color:#64748b">
            <?= htmlspecialchars($row['category']) ?>
          </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Progress bar -->
      <div class="mb-4">
        <div class="flex justify-between text-xs mb-1.5" style="color:#64748b">
          <span>Progress</span>
          <span style="color:<?= $prog_color ?>;font-weight:600"><?= $progress ?>%</span>
        </div>
        <div class="w-full rounded-full h-2" style="background:#e2e8f0">
          <div class="h-2 rounded-full transition-all" style="width:<?= $progress ?>%;background:<?= $prog_color ?>"></div>
        </div>
      </div>

      <!-- Action buttons -->
      <div class="flex items-center justify-between gap-2">

        <?php if ($is_completed): ?>
          <!-- Status badge -->
          <span class="text-xs px-3 py-1 rounded-full font-semibold" style="background:#dcfce7;color:#16a34a">
            ✅ Completed
          </span>
          <!-- Two buttons for completed -->
          <div class="flex gap-2">
            <a href="receipt.php?ref=<?= urlencode($row['payment_ref']) ?>"
               class="text-xs px-3 py-1.5 rounded-lg border font-semibold transition hover:bg-gray-50"
               style="border-color:#e2e8f0;color:#64748b">
              <i class="fas fa-receipt mr-1"></i>Receipt
            </a>
            <?php if (!$row['already_reviewed']): ?>
            <a href="reviewcourse.php?cid=<?= $row['course_id'] ?>"
               class="text-xs px-3 py-1.5 rounded-lg font-semibold text-white transition"
               style="background:#f59e0b">
              <i class="fas fa-star mr-1"></i>Rate
            </a>
            <?php else: ?>
            <span class="text-xs px-3 py-1.5 rounded-lg font-semibold" style="background:#f0fdfa;color:#0f766e">
              <i class="fas fa-check mr-1"></i>Rated
            </span>
            <?php endif; ?>
          </div>

        <?php elseif ($is_inprogress): ?>
          <span class="text-xs px-3 py-1 rounded-full font-semibold" style="background:#dbeafe;color:#1d4ed8">
            In Progress
          </span>
          <a href="coursedetail.php?id=<?= $row['course_id'] ?>"
             class="text-xs px-4 py-1.5 rounded-lg font-semibold text-white transition hover:opacity-90"
             style="background:#0f766e">
            Continue
          </a>

        <?php else: ?>
          <span class="text-xs px-3 py-1 rounded-full font-semibold" style="background:#fee2e2;color:#dc2626">
            Cancelled
          </span>
          <a href="browsecourse.php"
             class="text-xs px-4 py-1.5 rounded-lg font-semibold text-white transition"
             style="background:#64748b">
            Browse More
          </a>
        <?php endif; ?>

      </div>

      <!-- Enrolled date -->
      <p class="text-xs mt-3 pt-3 border-t" style="border-color:#f1f5f9;color:#94a3b8">
        <i class="fas fa-calendar-alt mr-1"></i>
        Enrolled <?= date('d M Y', strtotime($row['enrolled_at'])) ?>
        <?php if ($row['amount_paid'] > 0): ?>
        · <i class="fas fa-tag mr-1"></i>RM <?= number_format($row['amount_paid'], 2) ?>
        <?php else: ?>
        · <span style="color:#16a34a">Free</span>
        <?php endif; ?>
      </p>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</main>

<script>
// ── Enrol dropdown toggle ─────────────────────────────────────
function toggleEnrolDropdown() {
  var dd       = document.getElementById('enrolDropdown');
  var chevron  = document.getElementById('enrolChevron');
  var isOpen   = dd.classList.contains('open');
  dd.classList.toggle('open', !isOpen);
  chevron.style.transform = isOpen ? '' : 'rotate(180deg)';
}

// Close when clicking outside
document.addEventListener('click', function(e) {
  var wrapper = document.getElementById('enrolDropdownWrapper');
  if (wrapper && !wrapper.contains(e.target)) {
    document.getElementById('enrolDropdown')?.classList.remove('open');
    var ch = document.getElementById('enrolChevron');
    if (ch) ch.style.transform = '';
  }
});

// ── Search inside dropdown ────────────────────────────────────
function filterDropdownCourses(q) {
  var q_lower = q.toLowerCase().trim();
  document.querySelectorAll('#courseOptionsList .course-option').forEach(function(el) {
    var title    = el.dataset.title    || '';
    var category = el.dataset.category || '';
    el.style.display = (!q_lower || title.includes(q_lower) || category.includes(q_lower)) ? '' : 'none';
  });
}
</script>
</body>
</html>