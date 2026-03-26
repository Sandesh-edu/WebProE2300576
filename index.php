<?php
require_once 'includes/db.php';
require_once 'includes/session.php';

// Check session state for navbar
$loggedIn  = isLoggedIn();
$userRole  = $_SESSION['role']          ?? '';
$userName  = $_SESSION['user_name']     ?? $_SESSION['provider_name'] ?? '';

// Determine dashboard URL based on role
$dashUrl = '#';
if ($userRole === 'learner')   $dashUrl = 'learner/browsecourse.php';
if ($userRole === 'provider')  $dashUrl = 'provider/providerdashboard.php';
if ($userRole === 'officer')   $dashUrl = 'admin/admindashboard.php';

// Fetch featured courses from DB (published, up to 4)
$featured = $pdo->query("
    SELECT c.course_id, c.title, c.category, c.price, c.duration_hrs, c.mode,
           p.org_name AS provider,
           COALESCE(ROUND(AVG(r.rating),1), 0) AS avg_rating,
           COUNT(DISTINCT r.review_id) AS review_count,
           COUNT(DISTINCT e.enrolment_id) AS enrolments
    FROM courses c
    JOIN providers p ON p.provider_id = c.provider_id
    LEFT JOIN reviews r ON r.course_id = c.course_id
    LEFT JOIN enrolments e ON e.course_id = c.course_id
    WHERE c.status = 'published'
    GROUP BY c.course_id
    ORDER BY enrolments DESC, avg_rating DESC
    LIMIT 4
")->fetchAll();

// Platform stats
$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM users WHERE role='learner') AS learners,
        (SELECT COUNT(*) FROM providers WHERE status='approved') AS providers,
        (SELECT COUNT(*) FROM courses WHERE status='published') AS courses,
        (SELECT COUNT(*) FROM enrolments) AS enrolments
")->fetch();

// Category icons
$cat_icons = [
    'Development'=>'💻','Data Science'=>'📊','Design'=>'🎨','Business'=>'💼',
    'Marketing'=>'📣','Finance'=>'💰','Language'=>'🌐','Agriculture'=>'🌱',
    'Technology'=>'⚙️','Vocational'=>'🛠️','Healthcare'=>'🏥',
];
function catIcon($cat, $map) {
    foreach ($map as $k=>$v) if (stripos($cat??'',$k)!==false) return $v;
    return '📚';
}
function stars($rating) {
    $out = '';
    for ($i=1;$i<=5;$i++) {
        if ($rating >= $i) $out .= '<i class="fas fa-star"></i>';
        elseif ($rating >= $i-0.5) $out .= '<i class="fas fa-star-half-alt"></i>';
        else $out .= '<i class="far fa-star"></i>';
    }
    return $out;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>EduSkill EMS — Unlock Your Future</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    body { font-family: 'Inter', sans-serif; }
    /* Responsive navbar — no Bootstrap/Tailwind conflict */
    @media (max-width: 767px) {
      .desktop-nav-links { display: none !important; }
      .desktop-auth-btns { display: none !important; }
      .mobile-hamburger  { display: flex !important; align-items: center; }
    }
    @media (min-width: 768px) {
      .mobile-hamburger  { display: none !important; }
      #mobileMenu        { display: none !important; }
    }
    .hero-gradient { background: linear-gradient(135deg, #f0fdfa 0%, #ccfbf1 40%, #ffffff 100%); }
    .card-hover { transition: transform 0.2s, box-shadow 0.2s; }
    .card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
    .stat-number { font-size: 2.5rem; font-weight: 800; color: #134e4a; line-height: 1; }
    .mission-card { transition: all 0.3s; border: 2px solid transparent; }
    .mission-card:hover { border-color: #0f766e; transform: translateY(-4px); }
    .course-card-img { background: linear-gradient(135deg, #f0fdfa, #ccfbf1); }
    .badge-free { background: #dcfce7; color: #16a34a; }
    .badge-paid { background: #f0fdfa; color: #0f766e; }
    .nav-shadow { box-shadow: 0 1px 20px rgba(0,0,0,0.08); }
    @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-10px)} }
    .float-anim { animation: float 4s ease-in-out infinite; }
  </style>
</head>
<body style="background:#f8fafc">

<!-- ══ NAVBAR ════════════════════════════════════════════════ -->
<nav class="bg-white sticky top-0 z-50 nav-shadow">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between h-16 items-center">
      <a href="index.php" class="flex items-center gap-2.5">
        <img src="assets/images/edulogo.jpg" alt="EduSkill EMS" class="h-9 w-9 rounded-xl object-cover shadow-sm">
        <span class="font-bold text-xl" style="color:#134e4a">EduSkill <span style="color:#94a3b8;font-weight:400">EMS</span></span>
      </a>

      <div class="desktop-nav-links" style="display:flex;align-items:center;gap:2rem">
        <a href="learner/browsecourse.php" class="text-sm font-medium text-gray-600 hover:text-teal-700 transition">Browse Courses</a>
        <a href="validation/register.php?type=provider" class="text-sm font-medium text-gray-600 hover:text-teal-700 transition">For Providers</a>
        <a href="#mission" class="text-sm font-medium text-gray-600 hover:text-teal-700 transition">Our Mission</a>
        <a href="#stats" class="text-sm font-medium text-gray-600 hover:text-teal-700 transition">About</a>
      </div>

      <div class="desktop-auth-btns" style="display:flex;align-items:center;gap:0.75rem">
        <?php if ($loggedIn): ?>
          <span class="text-sm text-gray-500">Hi, <?= htmlspecialchars($userName) ?></span>
          <a href="<?= $dashUrl ?>" class="text-sm font-semibold px-4 py-2 rounded-lg border border-gray-200 hover:bg-gray-50 transition" style="color:#134e4a">
            Dashboard
          </a>
          <a href="validation/logout.php" class="text-sm font-semibold px-5 py-2 rounded-lg text-white transition" style="background:#ef4444">
            Logout
          </a>
        <?php else: ?>
          <a href="validation/login.php" class="text-sm font-semibold px-4 py-2 rounded-lg border border-gray-200 hover:bg-gray-50 transition" style="color:#134e4a">
            Log In
          </a>
          <a href="validation/register.php" class="text-sm font-semibold px-5 py-2 rounded-lg text-white transition shadow-md hover:opacity-90" style="background:#0f766e">
            Sign Up Free
          </a>
        <?php endif; ?>
      </div>

      <!-- Mobile hamburger -->
      <button onclick="toggleMobileMenu()" class="mobile-hamburger p-2 rounded-lg text-gray-500" style="background:none;border:none;cursor:pointer">
        <i class="fas fa-bars text-xl" id="hamburgerIcon"></i>
      </button>
    </div>
  </div>

  <!-- Mobile menu -->
  <div id="mobileMenu" class="hidden border-t border-gray-100 bg-white px-4 py-4 space-y-3">
    <a href="learner/browsecourse.php" class="block text-sm font-medium text-gray-700 py-2">Browse Courses</a>
    <a href="validation/register.php?type=provider" class="block text-sm font-medium text-gray-700 py-2">For Providers</a>
    <a href="#mission" class="block text-sm font-medium text-gray-700 py-2">Our Mission</a>
    <div class="flex gap-3 pt-2">
      <?php if ($loggedIn): ?>
        <a href="<?= $dashUrl ?>" class="flex-1 text-center py-2.5 rounded-lg border border-gray-200 text-sm font-semibold" style="color:#134e4a">Dashboard</a>
        <a href="validation/logout.php" class="flex-1 text-center py-2.5 rounded-lg text-white text-sm font-semibold" style="background:#ef4444">Logout</a>
      <?php else: ?>
        <a href="validation/login.php" class="flex-1 text-center py-2.5 rounded-lg border border-gray-200 text-sm font-semibold" style="color:#134e4a">Log In</a>
        <a href="validation/register.php" class="flex-1 text-center py-2.5 rounded-lg text-white text-sm font-semibold" style="background:#0f766e">Sign Up</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- ══ HERO ══════════════════════════════════════════════════ -->
<section class="hero-gradient overflow-hidden">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
    <div class="flex flex-col lg:flex-row items-center gap-12">

      <!-- Left text -->
      <div class="flex-1 text-center lg:text-left">
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold mb-6" style="background:#ccfbf1;color:#0f766e">
          <i class="fas fa-certificate text-xs"></i>
          Ministry of Human Resources — Official Platform
        </div>
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight mb-6" style="color:#134e4a">
          Unlock Your Future<br>
          <span style="color:#0f766e;background:linear-gradient(90deg,#0f766e,#14b8a6);-webkit-background-clip:text;-webkit-text-fill-color:transparent">
            with EduSkill EMS
          </span>
        </h1>
        <p class="text-lg text-gray-500 mb-8 max-w-xl mx-auto lg:mx-0">
          Malaysia's official marketplace connecting learners, certified training providers,
          and government initiatives to build tomorrow's workforce.
        </p>

        <!-- Search -->
        <div class="flex max-w-lg mx-auto lg:mx-0 mb-8">
          <div class="relative flex-1">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
            <input type="text" id="heroSearch" placeholder="What do you want to learn?"
              class="w-full pl-11 pr-4 py-4 rounded-l-2xl border border-gray-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"
              onkeydown="if(event.key==='Enter') heroSearchGo()">
          </div>
          <button onclick="heroSearchGo()"
            class="px-6 py-4 rounded-r-2xl text-white font-semibold text-sm hover:opacity-90 transition flex-shrink-0"
            style="background:#0f766e">
            Search
          </button>
        </div>

        <!-- CTA buttons -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
          <?php if ($loggedIn): ?>
          <a href="<?= $dashUrl ?>"
             class="px-8 py-3.5 rounded-2xl text-white font-bold text-sm hover:opacity-90 transition shadow-lg flex items-center justify-center gap-2"
             style="background:#0f766e">
            <i class="fas fa-tachometer-alt"></i> Go to Dashboard
          </a>
          <a href="learner/browsecourse.php"
             class="px-8 py-3.5 rounded-2xl font-bold text-sm hover:bg-teal-50 transition flex items-center justify-center gap-2"
             style="border:2px solid #0f766e;color:#0f766e">
            <i class="fas fa-search"></i> Browse Courses
          </a>
          <?php else: ?>
          <a href="validation/register.php"
             class="px-8 py-3.5 rounded-2xl text-white font-bold text-sm hover:opacity-90 transition shadow-lg flex items-center justify-center gap-2"
             style="background:#0f766e">
            <i class="fas fa-rocket"></i> Get Started Free
          </a>
          <a href="learner/browsecourse.php"
             class="px-8 py-3.5 rounded-2xl font-bold text-sm hover:bg-teal-50 transition flex items-center justify-center gap-2"
             style="border:2px solid #0f766e;color:#0f766e">
            <i class="fas fa-search"></i> Browse Courses
          </a>
          <?php endif; ?>
        </div>

        <!-- Trust badges -->
        <div class="flex flex-wrap gap-6 mt-8 justify-center lg:justify-start text-sm text-gray-500">
          <div class="flex items-center gap-2">
            <i class="fas fa-shield-alt text-teal-600"></i> Ministry Certified
          </div>
          <div class="flex items-center gap-2">
            <i class="fas fa-certificate text-teal-600"></i> Accredited Providers
          </div>
          <div class="flex items-center gap-2">
            <i class="fas fa-wallet text-teal-600"></i> Govt. Scholarships Available
          </div>
        </div>
      </div>

      <!-- Right image -->
      <div class="flex-1 flex justify-center">
        <div class="relative">
          <img src="assets/images/index-main.png" alt="Students learning"
               class="w-full max-w-lg rounded-3xl shadow-2xl float-anim object-cover"
               style="max-height:420px">
          <!-- Floating stat cards -->
          <div class="absolute -left-6 top-1/4 bg-white rounded-2xl p-3 shadow-xl flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-xl" style="background:#f0fdfa">🎓</div>
            <div>
              <p class="text-xs text-gray-500">Active Learners</p>
              <p class="font-bold text-sm" style="color:#134e4a"><?= number_format($stats['learners']) ?>+</p>
            </div>
          </div>
          <div class="absolute -right-4 bottom-1/4 bg-white rounded-2xl p-3 shadow-xl flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-xl" style="background:#f0fdfa">📚</div>
            <div>
              <p class="text-xs text-gray-500">Live Courses</p>
              <p class="font-bold text-sm" style="color:#134e4a"><?= number_format($stats['courses']) ?>+</p>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ══ STATS BAR ═════════════════════════════════════════════ -->
<section id="stats" class="py-12 bg-white border-y border-gray-100">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
      <div>
        <div class="stat-number"><?= number_format($stats['learners']) ?>+</div>
        <p class="text-sm text-gray-500 mt-1 font-medium">Registered Learners</p>
      </div>
      <div>
        <div class="stat-number"><?= number_format($stats['providers']) ?>+</div>
        <p class="text-sm text-gray-500 mt-1 font-medium">Approved Providers</p>
      </div>
      <div>
        <div class="stat-number"><?= number_format($stats['courses']) ?>+</div>
        <p class="text-sm text-gray-500 mt-1 font-medium">Published Courses</p>
      </div>
      <div>
        <div class="stat-number"><?= number_format($stats['enrolments']) ?>+</div>
        <p class="text-sm text-gray-500 mt-1 font-medium">Total Enrolments</p>
      </div>
    </div>
  </div>
</section>

<!-- ══ MISSION SECTION ═══════════════════════════════════════ -->
<section id="mission" class="py-20" style="background:#f8fafc">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-14">
      <span class="text-sm font-bold uppercase tracking-widest" style="color:#0f766e">Our Mission</span>
      <h2 class="text-4xl font-extrabold mt-3 mb-4" style="color:#134e4a">A Unified Ecosystem for Education</h2>
      <p class="text-lg text-gray-500 max-w-2xl mx-auto">
        Bridging the gap between education and employment through technology, government support, and verified providers.
      </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">

      <!-- Learner card -->
      <a href="<?= $loggedIn && $userRole==='learner' ? 'learner/mylearning.php' : 'validation/register.php' ?>" class="mission-card bg-white rounded-3xl p-8 block shadow-sm hover:shadow-xl" style="text-decoration:none">
        <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-3xl mb-6" style="background:#f0fdfa">🎓</div>
        <h3 class="text-xl font-bold mb-3" style="color:#134e4a">For Learners</h3>
        <p class="text-gray-500 text-sm leading-relaxed mb-4">
          Access hundreds of accredited courses, apply for government scholarships,
          and earn certificates recognised by Malaysia's Ministry of Human Resources.
        </p>
        <ul class="space-y-2 text-sm text-gray-500 mb-6">
          <li class="flex items-center gap-2"><i class="fas fa-check-circle text-teal-500"></i> Browse free & paid courses</li>
          <li class="flex items-center gap-2"><i class="fas fa-check-circle text-teal-500"></i> Track your progress</li>
          <li class="flex items-center gap-2"><i class="fas fa-check-circle text-teal-500"></i> Get certified</li>
        </ul>
        <span class="inline-flex items-center gap-2 text-sm font-semibold" style="color:#0f766e">
          <?= $loggedIn && $userRole==='learner' ? 'Go to My Learning' : 'Register as Learner' ?> <i class="fas fa-arrow-right text-xs"></i>
        </span>
      </a>

      <!-- Provider card -->
      <a href="<?= $loggedIn && $userRole==='provider' ? 'provider/providerdashboard.php' : 'validation/register.php?type=provider' ?>" class="mission-card bg-white rounded-3xl p-8 block shadow-sm hover:shadow-xl" style="text-decoration:none">
        <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-3xl mb-6" style="background:#f0fdf4">🏫</div>
        <h3 class="text-xl font-bold mb-3" style="color:#134e4a">For Providers</h3>
        <p class="text-gray-500 text-sm leading-relaxed mb-4">
          List your courses, manage enrolments, and reach thousands of motivated
          learners backed by government initiatives and scholarship programmes.
        </p>
        <ul class="space-y-2 text-sm text-gray-500 mb-6">
          <li class="flex items-center gap-2"><i class="fas fa-check-circle text-green-500"></i> Publish unlimited courses</li>
          <li class="flex items-center gap-2"><i class="fas fa-check-circle text-green-500"></i> Manage enrolments</li>
          <li class="flex items-center gap-2"><i class="fas fa-check-circle text-green-500"></i> View analytics</li>
        </ul>
        <span class="inline-flex items-center gap-2 text-sm font-semibold" style="color:#0f766e">
          Register Organisation <i class="fas fa-arrow-right text-xs"></i>
        </span>
      </a>

      <!-- Ministry card -->
      <a href="<?= $loggedIn && $userRole==='officer' ? 'admin/admindashboard.php' : 'validation/login.php' ?>" class="mission-card bg-white rounded-3xl p-8 block shadow-sm hover:shadow-xl" style="text-decoration:none">
        <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-3xl mb-6" style="background:#faf5ff">🏛️</div>
        <h3 class="text-xl font-bold mb-3" style="color:#134e4a">For Ministry</h3>
        <p class="text-gray-500 text-sm leading-relaxed mb-4">
          Oversee all registered training providers, approve applications, distribute
          scholarships, and monitor national skill development in real time.
        </p>
        <ul class="space-y-2 text-sm text-gray-500 mb-6">
          <li class="flex items-center gap-2"><i class="fas fa-check-circle text-purple-500"></i> Approve providers</li>
          <li class="flex items-center gap-2"><i class="fas fa-check-circle text-purple-500"></i> Monitor learners</li>
          <li class="flex items-center gap-2"><i class="fas fa-check-circle text-purple-500"></i> View system analytics</li>
        </ul>
        <span class="inline-flex items-center gap-2 text-sm font-semibold" style="color:#0f766e">
          Officer Login <i class="fas fa-arrow-right text-xs"></i>
        </span>
      </a>

    </div>
  </div>
</section>

<!-- ══ FEATURED COURSES ══════════════════════════════════════ -->
<section class="py-20 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-end mb-10">
      <div>
        <span class="text-sm font-bold uppercase tracking-widest" style="color:#0f766e">Learn Something New</span>
        <h2 class="text-4xl font-extrabold mt-2" style="color:#134e4a">Featured Courses</h2>
        <p class="text-gray-500 mt-2">Top-rated programmes from certified providers.</p>
      </div>
      <a href="learner/browsecourse.php"
         class="hidden sm:inline-flex items-center gap-2 text-sm font-semibold px-5 py-2.5 rounded-xl border-2 transition hover:bg-teal-50"
         style="color:#0f766e;border-color:#0f766e">
        View All <i class="fas fa-arrow-right text-xs"></i>
      </a>
    </div>

    <?php if (empty($featured)): ?>
    <!-- Empty state — no courses in DB yet -->
    <div class="text-center py-16 bg-gray-50 rounded-3xl">
      <div class="text-5xl mb-4">📚</div>
      <h3 class="text-xl font-bold mb-2" style="color:#134e4a">Courses Coming Soon</h3>
      <p class="text-gray-500 mb-6">Training providers are adding courses. Check back soon!</p>
      <a href="validation/register.php?type=provider"
         class="inline-flex items-center gap-2 text-white px-6 py-3 rounded-xl font-semibold" style="background:#0f766e">
        Register as Provider
      </a>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
      <?php foreach ($featured as $c): ?>
      <a href="learner/coursedetail.php?id=<?= $c['course_id'] ?>"
         class="card-hover bg-white rounded-2xl overflow-hidden border border-gray-100 shadow-sm flex flex-col"
         style="text-decoration:none">
        <!-- Course image / icon -->
        <div class="h-40 course-card-img flex items-center justify-center text-6xl">
          <?= catIcon($c['category'], $cat_icons) ?>
        </div>
        <div class="p-5 flex flex-col flex-grow">
          <!-- Category + rating -->
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-semibold px-2 py-1 rounded-full" style="background:#f0fdfa;color:#0f766e">
              <?= htmlspecialchars($c['category'] ?: 'General') ?>
            </span>
            <?php if ($c['avg_rating'] > 0): ?>
            <div class="flex items-center gap-1 text-yellow-400 text-xs">
              <i class="fas fa-star"></i>
              <span class="font-bold" style="color:#64748b"><?= $c['avg_rating'] ?></span>
            </div>
            <?php endif; ?>
          </div>
          <!-- Title -->
          <h3 class="font-bold text-sm leading-snug mb-1 line-clamp-2" style="color:#134e4a">
            <?= htmlspecialchars($c['title']) ?>
          </h3>
          <!-- Provider -->
          <p class="text-xs text-gray-400 mb-3"><?= htmlspecialchars($c['provider']) ?></p>
          <!-- Meta -->
          <div class="flex items-center gap-3 text-xs text-gray-400 mb-4">
            <?php if ($c['duration_hrs']): ?>
            <span><i class="fas fa-clock mr-1"></i><?= $c['duration_hrs'] ?>h</span>
            <?php endif; ?>
            <?php if ($c['enrolments']): ?>
            <span><i class="fas fa-users mr-1"></i><?= $c['enrolments'] ?></span>
            <?php endif; ?>
          </div>
          <!-- Price -->
          <div class="mt-auto flex items-center justify-between">
            <?php if ($c['price'] <= 0): ?>
            <span class="font-bold text-sm badge-free px-3 py-1 rounded-full">Free</span>
            <?php else: ?>
            <span class="font-bold text-sm" style="color:#134e4a">RM <?= number_format($c['price'],2) ?></span>
            <?php endif; ?>
            <span class="text-xs font-semibold px-3 py-1.5 rounded-lg text-white" style="background:#0f766e">
              View Details
            </span>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="text-center mt-8 sm:hidden">
      <a href="learner/browsecourse.php" class="inline-flex items-center gap-2 font-semibold" style="color:#0f766e">
        View All Courses <i class="fas fa-arrow-right text-xs"></i>
      </a>
    </div>
  </div>
</section>

<!-- ══ HOW IT WORKS ══════════════════════════════════════════ -->
<section class="py-20" style="background:#f0fdfa">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-14">
      <span class="text-sm font-bold uppercase tracking-widest" style="color:#0f766e">Simple Process</span>
      <h2 class="text-4xl font-extrabold mt-3 mb-4" style="color:#134e4a">How It Works</h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
      <?php
      $steps = [
        ['🔍','Browse','Explore hundreds of certified courses from approved Ministry providers.'],
        ['📝','Enrol','Sign up and enrol with just a few clicks — free or paid courses available.'],
        ['📖','Learn','Follow the course at your own pace and track your progress.'],
        ['🏆','Certify','Complete the course and receive a Ministry-recognised certificate.'],
      ];
      foreach ($steps as $i => $step):
      ?>
      <div class="text-center">
        <div class="w-20 h-20 rounded-full flex items-center justify-center text-4xl mx-auto mb-4 shadow-md" style="background:white">
          <?= $step[0] ?>
        </div>
        <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-sm font-bold mx-auto -mt-2 mb-4" style="background:#0f766e">
          <?= $i+1 ?>
        </div>
        <h4 class="font-bold text-lg mb-2" style="color:#134e4a"><?= $step[1] ?></h4>
        <p class="text-sm text-gray-500"><?= $step[2] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-12">
      <?php if ($loggedIn): ?>
      <a href="<?= $dashUrl ?>"
         class="inline-flex items-center gap-2 text-white px-8 py-4 rounded-2xl font-bold text-base hover:opacity-90 transition shadow-lg"
         style="background:#0f766e">
        <i class="fas fa-tachometer-alt"></i> Go to Your Dashboard
      </a>
      <?php else: ?>
      <a href="validation/register.php"
         class="inline-flex items-center gap-2 text-white px-8 py-4 rounded-2xl font-bold text-base hover:opacity-90 transition shadow-lg"
         style="background:#0f766e">
        <i class="fas fa-rocket"></i> Start Learning Today — It's Free
      </a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ══ FOOTER ════════════════════════════════════════════════ -->
<footer style="background:#134e4a;color:white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 mb-12">

      <!-- Brand -->
      <div>
        <div class="flex items-center gap-2.5 mb-4">
          <img src="assets/images/edulogo.jpg" alt="EduSkill" class="h-9 w-9 rounded-xl object-cover">
          <span class="font-bold text-xl text-white">EduSkill EMS</span>
        </div>
        <p class="text-sm leading-relaxed mb-5" style="color:rgba(255,255,255,0.6)">
          Official e-learning marketplace by Malaysia's Ministry of Human Resources.
          Empowering the workforce through quality education.
        </p>
        <div class="flex gap-3">
          <?php foreach (['facebook-f','twitter','linkedin-in','instagram'] as $s): ?>
          <a href="#" class="w-9 h-9 rounded-full flex items-center justify-center transition hover:opacity-80"
             style="background:rgba(255,255,255,0.1)">
            <i class="fab fa-<?= $s ?> text-sm text-white"></i>
          </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Platform -->
      <div>
        <h4 class="font-bold text-white mb-4">Platform</h4>
        <ul class="space-y-3 text-sm" style="color:rgba(255,255,255,0.6)">
          <li><a href="learner/browsecourse.php" class="hover:text-white transition">Browse Courses</a></li>
          <li><a href="validation/register.php?type=provider" class="hover:text-white transition">Become a Provider</a></li>
          <li><a href="validation/register.php" class="hover:text-white transition">Register as Learner</a></li>
          <li><a href="validation/login.php" class="hover:text-white transition">Officer Login</a></li>
        </ul>
      </div>

      <!-- Support -->
      <div>
        <h4 class="font-bold text-white mb-4">Support</h4>
        <ul class="space-y-3 text-sm" style="color:rgba(255,255,255,0.6)">
          <li><a href="#" class="hover:text-white transition">Help Centre</a></li>
          <li><a href="#" class="hover:text-white transition">Terms of Service</a></li>
          <li><a href="#" class="hover:text-white transition">Privacy Policy</a></li>
          <li><a href="#" class="hover:text-white transition">Contact Us</a></li>
        </ul>
      </div>

      <!-- Newsletter -->
      <div>
        <h4 class="font-bold text-white mb-4">Stay Updated</h4>
        <p class="text-sm mb-4" style="color:rgba(255,255,255,0.6)">
          Get the latest courses and scholarship news delivered to your inbox.
        </p>
        <div class="flex">
          <input type="email" placeholder="your@email.com"
            class="flex-1 min-w-0 px-4 py-2.5 rounded-l-xl text-sm text-gray-800 bg-white focus:outline-none border-0"/>
          <button class="px-4 py-2.5 rounded-r-xl text-white text-sm font-semibold" style="background:#0f766e">
            Join
          </button>
        </div>
      </div>
    </div>

    <div class="border-t pt-8 flex flex-col md:flex-row justify-between items-center gap-4" style="border-color:rgba(255,255,255,0.1)">
      <p class="text-sm" style="color:rgba(255,255,255,0.5)">&copy; <?= date('Y') ?> EduSkill Marketplace — Ministry of Human Resources Malaysia. All rights reserved.</p>
      <div class="flex gap-6 text-sm" style="color:rgba(255,255,255,0.5)">
        <a href="#" class="hover:text-white transition">Privacy</a>
        <a href="#" class="hover:text-white transition">Terms</a>
        <a href="#" class="hover:text-white transition">Sitemap</a>
      </div>
    </div>
  </div>
</footer>

<script>
function toggleMobileMenu() {
  var menu = document.getElementById('mobileMenu');
  var icon = document.getElementById('hamburgerIcon');
  var open = !menu.classList.contains('hidden');
  menu.classList.toggle('hidden', open);
  icon.className = open ? 'fas fa-bars text-xl' : 'fas fa-times text-xl';
}

function heroSearchGo() {
  var q = document.getElementById('heroSearch').value.trim();
  if (q) window.location.href = 'learner/browsecourse.php?search=' + encodeURIComponent(q);
  else   window.location.href = 'learner/browsecourse.php';
}

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(function(a) {
  a.addEventListener('click', function(e) {
    var id = this.getAttribute('href').slice(1);
    var el = document.getElementById(id);
    if (el) { e.preventDefault(); el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  });
});
</script>
</body>
</html>