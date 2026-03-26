<?php
require_once '../includes/db.php';
require_once '../includes/session.php';

// Public page — no login required
$loggedIn  = isLoggedIn();
$userName  = $_SESSION['user_name'] ?? '';
$userRole  = $_SESSION['role']      ?? '';

// GET params
$search    = trim($_GET['search']    ?? '');
$category  = trim($_GET['category']  ?? '');
$sort      = trim($_GET['sort']      ?? 'popular');
$price_type= trim($_GET['price_type']?? '');  // free | paid | ''
$min_price = (float)($_GET['min_price'] ?? 0);
$max_price = (float)($_GET['max_price'] ?? 9999);
$page      = max(1,(int)($_GET['page'] ?? 1));
$per_page  = 9;
$offset    = ($page-1)*$per_page;

// WHERE
$where  = ["c.status='published'"];
$params = [];

if (!empty($search)) {
    $where[]  = "(c.title LIKE ? OR c.description LIKE ? OR p.org_name LIKE ?)";
    $like     = '%'.$search.'%';
    $params   = array_merge($params,[$like,$like,$like]);
}
if (!empty($category)) {
    $where[]  = "c.category = ?";
    $params[] = $category;
}
if ($price_type === 'free')  { $where[] = "c.price = 0"; }
if ($price_type === 'paid')  { $where[] = "c.price > 0"; }
if ($min_price > 0)          { $where[] = "c.price >= ?"; $params[] = $min_price; }
if ($max_price < 9999)       { $where[] = "c.price <= ?"; $params[] = $max_price; }

$wsql = 'WHERE '.implode(' AND ',$where);

// ORDER
$order_map = [
    'popular'    => 'enrolment_count DESC',
    'newest'     => 'c.created_at DESC',
    'price_asc'  => 'c.price ASC',
    'price_desc' => 'c.price DESC',
    'rating'     => 'avg_rating DESC',
];
$osql = $order_map[$sort] ?? 'enrolment_count DESC';

// Count
$cnt = $pdo->prepare("SELECT COUNT(DISTINCT c.course_id) FROM courses c JOIN providers p ON p.provider_id=c.provider_id $wsql");
$cnt->execute($params);
$total      = (int)$cnt->fetchColumn();
$total_pages= max(1,(int)ceil($total/$per_page));

// Fetch
$stmt = $pdo->prepare("
    SELECT c.course_id,c.title,c.category,c.price,c.duration_hrs,c.mode,c.created_at,
           p.org_name AS provider_name,
           COUNT(DISTINCT e.enrolment_id) AS enrolment_count,
           ROUND(AVG(r.rating),1)         AS avg_rating,
           COUNT(DISTINCT r.review_id)    AS review_count
    FROM courses c
    JOIN providers p ON p.provider_id=c.provider_id
    LEFT JOIN enrolments e ON e.course_id=c.course_id AND e.status='confirmed'
    LEFT JOIN reviews r    ON r.course_id=c.course_id
    $wsql
    GROUP BY c.course_id
    ORDER BY $osql
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$courses = $stmt->fetchAll();

// Categories for sidebar
$cats = $pdo->query("
    SELECT category, COUNT(*) AS cnt FROM courses
    WHERE status='published' AND category!=''
    GROUP BY category ORDER BY cnt DESC
")->fetchAll();

// Helpers
$cat_icons = [
    'Development'=>'💻','Data Science'=>'📊','Design'=>'🎨','Business'=>'💼',
    'Marketing'=>'📣','Finance'=>'💰','Language'=>'🌐','Agriculture'=>'🌱',
    'Technology'=>'⚙️','Vocational'=>'🛠️','Healthcare'=>'🏥',
];
function catIcon($c,$m){ foreach($m as $k=>$v) if(stripos($c??'',$k)!==false) return $v; return '📚'; }

function buildUrl($overrides=[]) {
    $params = array_merge([
        'search'    => $_GET['search']    ?? '',
        'category'  => $_GET['category']  ?? '',
        'sort'      => $_GET['sort']      ?? 'popular',
        'price_type'=> $_GET['price_type']?? '',
        'min_price' => $_GET['min_price'] ?? '',
        'max_price' => $_GET['max_price'] ?? '',
        'page'      => $_GET['page']      ?? 1,
    ], $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== 0 && $v !== '0');
    return 'browsecourse.php?' . http_build_query($params);
}

// Days since created
function daysAgo($date) {
    $diff = (int)((time()-strtotime($date))/86400);
    if ($diff===0) return 'Today';
    if ($diff===1) return 'Yesterday';
    if ($diff<7)  return "$diff days ago";
    return date('d M Y',strtotime($date));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= !empty($search) ? "\"$search\" — " : (!empty($category) ? "$category — " : '') ?>Browse Courses - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    body { font-family:'Inter',sans-serif; }
    .card-hover { transition:transform 0.2s,box-shadow 0.2s; }
    .card-hover:hover { transform:translateY(-3px); box-shadow:0 16px 40px rgba(0,0,0,0.1); }
    .filter-chip { transition:all 0.15s; cursor:pointer; }
    .filter-chip:hover { background:#f0fdfa; color:#0f766e; }
    .filter-chip.active { background:#0f766e; color:white; border-color:#0f766e; }
    .sidebar-sticky { position:sticky; top:80px; max-height:calc(100vh - 100px); overflow-y:auto; }
    .course-banner { background:linear-gradient(135deg,#134e4a 0%,#0f766e 50%,#14b8a6 100%); }
  </style>
</head>
<body style="background:#f8fafc">

<!-- ══ NAVBAR ════════════════════════════════════════════════ -->
<nav class="bg-white border-b sticky top-0 z-50" style="border-color:#e2e8f0;box-shadow:0 1px 20px rgba(0,0,0,0.06)">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between h-16 items-center">
      <div class="flex items-center gap-8">
        <a href="../index.php" class="flex items-center gap-2 flex-shrink-0">
          <img src="../assets/images/edulogo.jpg" alt="EduSkill" class="h-9 w-9 rounded-xl object-cover shadow-sm">
          <span class="font-bold text-xl" style="color:#134e4a">EduSkill <span style="color:#94a3b8;font-weight:400">EMS</span></span>
        </a>
        <!-- Search bar desktop -->
        <form method="GET" action="browsecourse.php" class="hidden md:flex">
          <div class="relative">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
              placeholder="Search courses, skills, providers..."
              class="pl-10 pr-4 py-2 w-72 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:bg-white">
          </div>
        </form>
      </div>

      <div class="flex items-center gap-4">
        <?php if ($loggedIn && $userRole === 'learner'): ?>
          <a href="mylearning.php" class="hidden sm:block text-sm font-medium text-gray-600 hover:text-teal-700">My Learning</a>
          <img src="../assets/images/profile.png" alt="User" class="w-8 h-8 rounded-full object-cover">
          <a href="../validation/logout.php" class="text-sm font-medium text-red-500 hover:text-red-600 flex items-center gap-1">
            <i class="fas fa-sign-out-alt"></i> Logout
          </a>
        <?php elseif ($loggedIn && $userRole === 'provider'): ?>
          <a href="../provider/providerdashboard.php" class="text-sm font-medium text-gray-600 hover:text-teal-700">Dashboard</a>
          <a href="../validation/logout.php" class="text-sm font-medium text-red-500">Logout</a>
        <?php else: ?>
          <a href="../validation/login.php" class="text-sm font-semibold px-4 py-2 rounded-xl border border-gray-200 hover:bg-gray-50 transition" style="color:#134e4a">Log In</a>
          <a href="../validation/register.php" class="text-sm font-semibold px-5 py-2 rounded-xl text-white hover:opacity-90 transition" style="background:#0f766e">Sign Up</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- ══ HERO BANNER ═══════════════════════════════════════════ -->
<div class="course-banner py-10">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
      <div>
        <nav class="text-xs mb-2" style="color:rgba(255,255,255,0.6)">
          <a href="../index.php" class="hover:text-white transition">Home</a>
          <span class="mx-2">/</span>
          <span class="text-white font-medium">Browse Courses</span>
          <?php if (!empty($category)): ?>
          <span class="mx-2">/</span>
          <span class="text-white font-medium"><?= htmlspecialchars($category) ?></span>
          <?php endif; ?>
        </nav>
        <h1 class="text-3xl font-extrabold text-white mb-1">
          <?php if (!empty($search)): ?>
            Results for "<span style="color:#5eead4"><?= htmlspecialchars($search) ?></span>"
          <?php elseif (!empty($category)): ?>
            <?= htmlspecialchars($category) ?> Courses
          <?php else: ?>
            Browse All Courses
          <?php endif; ?>
        </h1>
        <p style="color:rgba(255,255,255,0.7)" class="text-sm">
          <?= number_format($total) ?> course<?= $total!=1?'s':'' ?> available
          <?= !empty($search)||!empty($category)||!empty($price_type) ? '— <a href="browsecourse.php" style="color:#5eead4;text-decoration:underline">Clear filters</a>' : '' ?>
        </p>
      </div>
      <!-- Quick search on banner for mobile -->
      <form method="GET" action="browsecourse.php" class="md:hidden">
        <div class="relative">
          <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
            placeholder="Search courses..."
            class="pl-10 pr-4 py-3 w-full rounded-xl text-sm bg-white focus:outline-none">
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ══ CATEGORY PILLS ════════════════════════════════════════ -->
<div class="bg-white border-b py-3 overflow-x-auto" style="border-color:#f1f5f9">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-2 flex-nowrap">
    <a href="browsecourse.php" class="filter-chip flex-shrink-0 px-4 py-1.5 rounded-full border text-sm font-medium <?= empty($category)?'active':'border-gray-200 text-gray-600' ?>">
      All
    </a>
    <?php foreach ($cats as $cat): ?>
    <a href="<?= htmlspecialchars(buildUrl(['category'=>$cat['category'],'page'=>1])) ?>"
       class="filter-chip flex-shrink-0 px-4 py-1.5 rounded-full border text-sm font-medium <?= $category===$cat['category']?'active':'border-gray-200 text-gray-600' ?>">
      <?= catIcon($cat['category'],$cat_icons) ?> <?= htmlspecialchars($cat['category']) ?>
      <span class="ml-1 text-xs opacity-60">(<?= $cat['cnt'] ?>)</span>
    </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- ══ MAIN CONTENT ══════════════════════════════════════════ -->
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <div class="flex flex-col lg:flex-row gap-8">

    <!-- ── SIDEBAR FILTERS ──────────────────────────────────── -->
    <aside class="w-full lg:w-64 flex-shrink-0">
      <form method="GET" action="browsecourse.php" id="filterForm">
        <?php if (!empty($search)): ?>
        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
        <?php endif; ?>
        <?php if (!empty($category)): ?>
        <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
        <?php endif; ?>

        <div class="bg-white rounded-2xl border p-5 sidebar-sticky" style="border-color:#e2e8f0">
          <div class="flex justify-between items-center mb-5">
            <h3 class="font-bold text-gray-900 flex items-center gap-2">
              <i class="fas fa-sliders-h text-teal-700 text-sm"></i> Filters
            </h3>
            <a href="browsecourse.php<?= !empty($search)?'?search='.urlencode($search):'' ?>"
               class="text-xs font-semibold text-red-400 hover:text-red-600 transition">
              Clear All
            </a>
          </div>

          <!-- Sort -->
          <div class="mb-5">
            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Sort By</h4>
            <select name="sort" onchange="document.getElementById('filterForm').submit()"
              class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2 appearance-none">
              <option value="popular"    <?= $sort==='popular'   ?'selected':'' ?>>Most Popular</option>
              <option value="newest"     <?= $sort==='newest'    ?'selected':'' ?>>Newest First</option>
              <option value="rating"     <?= $sort==='rating'    ?'selected':'' ?>>Highest Rated</option>
              <option value="price_asc"  <?= $sort==='price_asc' ?'selected':'' ?>>Price: Low to High</option>
              <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High to Low</option>
            </select>
          </div>

          <hr class="border-gray-100 my-4">

          <!-- Price Type -->
          <div class="mb-5">
            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Price</h4>
            <div class="space-y-2">
              <?php foreach ([''=> 'All Prices','free'=>'Free Only','paid'=>'Paid Only'] as $val=>$label): ?>
              <label class="flex items-center gap-3 cursor-pointer group">
                <input type="radio" name="price_type" value="<?= $val ?>"
                  <?= $price_type===$val?'checked':'' ?> onchange="this.form.submit()"
                  class="h-4 w-4 text-teal-700 border-gray-300">
                <span class="text-sm text-gray-600 group-hover:text-gray-900"><?= $label ?></span>
                <?php if ($val==='free'): ?>
                <span class="ml-auto text-xs px-2 py-0.5 rounded-full font-semibold" style="background:#dcfce7;color:#16a34a">FREE</span>
                <?php endif; ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>

          <hr class="border-gray-100 my-4">

          <!-- Price Range -->
          <div class="mb-5">
            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Price Range (RM)</h4>
            <div class="flex items-center gap-2">
              <input type="number" name="min_price" placeholder="Min"
                value="<?= $min_price > 0 ? $min_price : '' ?>"
                min="0" step="1"
                class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2">
              <span class="text-gray-400 font-medium">–</span>
              <input type="number" name="max_price" placeholder="Max"
                value="<?= $max_price < 9999 ? $max_price : '' ?>"
                min="0" step="1"
                class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2">
            </div>
            <button type="submit" class="w-full mt-3 py-2 rounded-xl text-sm font-semibold text-white hover:opacity-90 transition" style="background:#0f766e">
              Apply Range
            </button>
          </div>

          <hr class="border-gray-100 my-4">

          <!-- Category (sidebar) -->
          <?php if (!empty($cats)): ?>
          <div>
            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Category</h4>
            <div class="space-y-1.5 max-h-52 overflow-y-auto pr-1">
              <a href="<?= htmlspecialchars(buildUrl(['category'=>'','page'=>1])) ?>"
                 class="flex items-center justify-between px-3 py-2 rounded-xl text-sm transition hover:bg-gray-50 <?= empty($category)?'font-semibold':'text-gray-600' ?>"
                 style="<?= empty($category)?'color:#0f766e;background:#f0fdfa':'' ?>">
                <span>All Categories</span>
                <span class="text-xs text-gray-400"><?= $total_pages > 0 ? number_format($total) : 0 ?></span>
              </a>
              <?php foreach ($cats as $cat): ?>
              <a href="<?= htmlspecialchars(buildUrl(['category'=>$cat['category'],'page'=>1])) ?>"
                 class="flex items-center justify-between px-3 py-2 rounded-xl text-sm transition hover:bg-gray-50 <?= $category===$cat['category']?'font-semibold':'text-gray-600' ?>"
                 style="<?= $category===$cat['category']?'color:#0f766e;background:#f0fdfa':'' ?>">
                <span><?= catIcon($cat['category'],$cat_icons) ?> <?= htmlspecialchars($cat['category']) ?></span>
                <span class="text-xs text-gray-400"><?= $cat['cnt'] ?></span>
              </a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

        </div>
      </form>
    </aside>

    <!-- ── COURSE GRID ──────────────────────────────────────── -->
    <div class="flex-grow">

      <!-- Results header -->
      <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
        <p class="text-sm text-gray-500">
          Showing <span class="font-semibold text-gray-900"><?= $offset+1 ?>–<?= min($offset+$per_page,$total) ?></span>
          of <span class="font-semibold text-gray-900"><?= number_format($total) ?></span> courses
          <?php if (!empty($search)): ?>
          for "<span class="font-semibold" style="color:#0f766e"><?= htmlspecialchars($search) ?></span>"
          <?php endif; ?>
        </p>
        <!-- Active filters display -->
        <div class="flex flex-wrap gap-2">
          <?php if (!empty($category)): ?>
          <span class="flex items-center gap-1 text-xs px-3 py-1 rounded-full font-medium" style="background:#f0fdfa;color:#0f766e">
            <?= htmlspecialchars($category) ?>
            <a href="<?= htmlspecialchars(buildUrl(['category'=>'','page'=>1])) ?>" class="ml-1 hover:text-red-500">✕</a>
          </span>
          <?php endif; ?>
          <?php if (!empty($price_type)): ?>
          <span class="flex items-center gap-1 text-xs px-3 py-1 rounded-full font-medium" style="background:#f0fdfa;color:#0f766e">
            <?= ucfirst($price_type) ?>
            <a href="<?= htmlspecialchars(buildUrl(['price_type'=>'','page'=>1])) ?>" class="ml-1 hover:text-red-500">✕</a>
          </span>
          <?php endif; ?>
        </div>
      </div>

      <?php if (empty($courses)): ?>
      <!-- Empty state -->
      <div class="text-center py-20 bg-white rounded-2xl border" style="border-color:#e2e8f0">
        <div class="text-6xl mb-4">🔍</div>
        <h3 class="text-xl font-bold mb-2" style="color:#134e4a">No courses found</h3>
        <p class="text-gray-500 mb-6 max-w-sm mx-auto">
          <?php if (!empty($search)): ?>
            No results for "<?= htmlspecialchars($search) ?>". Try a different search term.
          <?php else: ?>
            No courses match your current filters. Try clearing them.
          <?php endif; ?>
        </p>
        <a href="browsecourse.php" class="inline-flex items-center gap-2 text-white px-6 py-3 rounded-xl font-semibold" style="background:#0f766e">
          <i class="fas fa-times-circle"></i> Clear Filters
        </a>
      </div>

      <?php else: ?>
      <!-- Course cards grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        <?php foreach ($courses as $c):
          $isFree = $c['price'] <= 0;
          $isNew  = (time()-strtotime($c['created_at'])) < (14*86400); // < 2 weeks
          $isTop  = $c['enrolment_count'] >= 5;
          $emoji  = catIcon($c['category'],$cat_icons);
        ?>
        <a href="coursedetail.php?id=<?= $c['course_id'] ?>"
           class="card-hover bg-white rounded-2xl border overflow-hidden flex flex-col"
           style="border-color:#e2e8f0;text-decoration:none">

          <!-- Card image  -->
          <div class="h-36 flex items-center justify-center text-5xl relative"
               style="background:linear-gradient(135deg,#f0fdfa,#ccfbf1)">
            <?= $emoji ?>
            <!-- Badge -->
            <?php if ($isTop): ?>
            <span class="absolute top-3 right-3 text-xs font-bold px-2.5 py-1 rounded-full" style="background:#fef3c7;color:#92400e">
               Popular
            </span>
            <?php elseif ($isNew): ?>
            <span class="absolute top-3 right-3 text-xs font-bold px-2.5 py-1 rounded-full" style="background:#dcfce7;color:#166534">
               New
            </span>
            <?php elseif ($isFree): ?>
            <span class="absolute top-3 right-3 text-xs font-bold px-2.5 py-1 rounded-full" style="background:#dcfce7;color:#166534">
              FREE
            </span>
            <?php endif; ?>
          </div>

          <div class="p-5 flex flex-col flex-grow">
            <!-- Category + rating -->
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold px-2.5 py-1 rounded-full" style="background:#f0fdfa;color:#0f766e">
                <?= htmlspecialchars($c['category'] ?: 'General') ?>
              </span>
              <?php if ($c['avg_rating'] > 0): ?>
              <div class="flex items-center gap-1 text-xs">
                <i class="fas fa-star text-yellow-400"></i>
                <span class="font-bold text-gray-700"><?= $c['avg_rating'] ?></span>
                <span class="text-gray-400">(<?= $c['review_count'] ?>)</span>
              </div>
              <?php endif; ?>
            </div>

            <!-- Title -->
            <h3 class="font-bold text-sm leading-snug mb-1 line-clamp-2" style="color:#134e4a">
              <?= htmlspecialchars($c['title']) ?>
            </h3>

            <!-- Provider -->
            <p class="text-xs text-gray-400 mb-3 flex items-center gap-1">
              <i class="fas fa-building text-xs"></i>
              <?= htmlspecialchars($c['provider_name']) ?>
            </p>

            <!-- Meta row -->
            <div class="flex items-center gap-3 text-xs text-gray-400 mb-4">
              <?php if ($c['duration_hrs']): ?>
              <span class="flex items-center gap-1">
                <i class="fas fa-clock"></i><?= $c['duration_hrs'] ?>h
              </span>
              <?php endif; ?>
              <?php if ($c['mode']): ?>
              <span class="flex items-center gap-1">
                <i class="fas fa-<?= $c['mode']==='online'?'wifi':($c['mode']==='physical'?'map-marker-alt':'layer-group') ?>"></i>
                <?= ucfirst($c['mode']) ?>
              </span>
              <?php endif; ?>
              <?php if ($c['enrolment_count'] > 0): ?>
              <span class="flex items-center gap-1">
                <i class="fas fa-users"></i><?= $c['enrolment_count'] ?>
              </span>
              <?php endif; ?>
            </div>

            <!-- Price + CTA -->
            <div class="mt-auto flex items-center justify-between pt-4 border-t" style="border-color:#f1f5f9">
              <?php if ($isFree): ?>
                <span class="font-bold text-base" style="color:#16a34a">Free</span>
              <?php else: ?>
                <span class="font-bold text-base" style="color:#134e4a">RM <?= number_format($c['price'],2) ?></span>
              <?php endif; ?>
              <span class="text-xs font-semibold text-white px-4 py-2 rounded-xl hover:opacity-90 transition" style="background:#0f766e">
                View Course
              </span>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($total_pages > 1): ?>
      <div class="mt-10 flex justify-center">
        <nav class="flex items-center gap-2">
          <!-- Prev -->
          <?php if ($page > 1): ?>
          <a href="<?= htmlspecialchars(buildUrl(['page'=>$page-1])) ?>"
             class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 transition">
            <i class="fas fa-chevron-left text-sm"></i>
          </a>
          <?php endif; ?>

          <!-- Pages -->
          <?php
          $start = max(1, $page-2);
          $end   = min($total_pages, $page+2);
          if ($start > 1): ?>
            <a href="<?= htmlspecialchars(buildUrl(['page'=>1])) ?>" class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 text-sm">1</a>
            <?php if ($start > 2): ?><span class="text-gray-400 px-1">…</span><?php endif; ?>
          <?php endif; ?>

          <?php for ($p=$start; $p<=$end; $p++): ?>
          <a href="<?= htmlspecialchars(buildUrl(['page'=>$p])) ?>"
             class="w-10 h-10 flex items-center justify-center rounded-xl text-sm font-medium transition
             <?= $p===$page ? 'text-white' : 'border border-gray-200 bg-white text-gray-600 hover:bg-gray-50' ?>"
             style="<?= $p===$page ? 'background:#0f766e' : '' ?>">
            <?= $p ?>
          </a>
          <?php endfor; ?>

          <?php if ($end < $total_pages): ?>
            <?php if ($end < $total_pages-1): ?><span class="text-gray-400 px-1">…</span><?php endif; ?>
            <a href="<?= htmlspecialchars(buildUrl(['page'=>$total_pages])) ?>" class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 text-sm"><?= $total_pages ?></a>
          <?php endif; ?>

          <!-- Next -->
          <?php if ($page < $total_pages): ?>
          <a href="<?= htmlspecialchars(buildUrl(['page'=>$page+1])) ?>"
             class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 transition">
            <i class="fas fa-chevron-right text-sm"></i>
          </a>
          <?php endif; ?>
        </nav>
      </div>
      <?php endif; ?>
      <?php endif; ?>

    </div><!-- /course grid -->
  </div><!-- /flex layout -->
</main>

<!-- ══ FOOTER ════════════════════════════════════════════════ -->
<footer style="background:#134e4a;color:white;margin-top:4rem">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
      <div>
        <div class="flex items-center gap-2 mb-4">
          <img src="../assets/images/edulogo.jpg" alt="EduSkill" class="h-8 w-8 rounded-xl object-cover">
          <span class="font-bold text-lg text-white">EduSkill EMS</span>
        </div>
        <p class="text-sm" style="color:rgba(255,255,255,0.55)">
          Official e-learning marketplace by Malaysia's Ministry of Human Resources.
        </p>
      </div>
      <div>
        <h4 class="font-bold text-white mb-4">Platform</h4>
        <ul class="space-y-2 text-sm" style="color:rgba(255,255,255,0.6)">
          <li><a href="browsecourse.php" class="hover:text-white transition">Browse Courses</a></li>
          <li><a href="../validation/register.php?type=provider" class="hover:text-white transition">Become a Provider</a></li>
          <li><a href="../validation/register.php" class="hover:text-white transition">Register as Learner</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-bold text-white mb-4">Support</h4>
        <ul class="space-y-2 text-sm" style="color:rgba(255,255,255,0.6)">
          <li><a href="#" class="hover:text-white transition">Help Centre</a></li>
          <li><a href="#" class="hover:text-white transition">Terms of Service</a></li>
          <li><a href="#" class="hover:text-white transition">Privacy Policy</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-bold text-white mb-4">Stay Updated</h4>
        <div class="flex">
          <input type="email" placeholder="your@email.com"
            class="flex-1 min-w-0 px-4 py-2.5 rounded-l-xl text-sm text-gray-800 bg-white focus:outline-none border-0"/>
          <button class="px-4 py-2.5 rounded-r-xl text-white text-sm font-semibold flex-shrink-0" style="background:#0f766e">Join</button>
        </div>
      </div>
    </div>
    <div class="border-t pt-6 flex flex-col md:flex-row justify-between items-center gap-3" style="border-color:rgba(255,255,255,0.1)">
      <p class="text-sm" style="color:rgba(255,255,255,0.4)">&copy; <?= date('Y') ?> EduSkill EMS — All rights reserved.</p>
      <div class="flex gap-6 text-sm" style="color:rgba(255,255,255,0.4)">
        <a href="#" class="hover:text-white">Privacy</a>
        <a href="#" class="hover:text-white">Terms</a>
        <a href="#" class="hover:text-white">Sitemap</a>
      </div>
    </div>
  </div>
</footer>

</body>
</html>