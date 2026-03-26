<?php
// ============================================================
// courseDetail.php  —  learner/courseDetail.php
// ============================================================
require_once '../includes/db.php';
require_once '../includes/session.php';

// ── Get course_id from URL  e.g. courseDetail.php?id=3 ───────
$course_id = (int)($_GET['id'] ?? 0);
if ($course_id <= 0) {
    header('Location: browseCourse.php');
    exit;
}

// ── Fetch course + provider info + aggregate stats ───────────
$stmt = $pdo->prepare("
    SELECT
        c.*,
        p.org_name                          AS provider_name,
        p.org_type                          AS provider_type,
        p.org_profile                       AS provider_bio,
        p.contact_name                      AS provider_contact,
        COUNT(DISTINCT e.enrolment_id)      AS total_students,
        ROUND(AVG(r.rating), 1)             AS avg_rating,
        COUNT(DISTINCT r.review_id)         AS review_count
    FROM courses c
    JOIN providers p  ON p.provider_id = c.provider_id
    LEFT JOIN enrolments e ON e.course_id = c.course_id
                          AND e.status IN ('confirmed','completed')
    LEFT JOIN reviews r    ON r.course_id = c.course_id
    WHERE c.course_id = ?
      AND c.status    = 'published'
    GROUP BY c.course_id
    LIMIT 1
");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: browseCourse.php?error=not_found');
    exit;
}

// ── Fetch reviews for this course ────────────────────────────
$rev_stmt = $pdo->prepare("
    SELECT r.rating, r.review_text, r.aspects,
           r.is_anonymous, r.created_at,
           u.full_name
    FROM reviews r
    JOIN users u ON u.user_id = r.user_id
    WHERE r.course_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
");
$rev_stmt->execute([$course_id]);
$reviews = $rev_stmt->fetchAll();

// ── Check if logged-in learner is already enrolled ───────────
$already_enrolled = false;
if (isLoggedIn() && currentUser()['role'] === 'learner') {
    $chk = $pdo->prepare("
        SELECT enrolment_id FROM enrolments
        WHERE user_id = ? AND course_id = ?
        LIMIT 1
    ");
    $chk->execute([$_SESSION['user_id'], $course_id]);
    $already_enrolled = (bool)$chk->fetch();
}

// ── Helper: star rating HTML ─────────────────────────────────
function starHtml(float $rating): string {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i)           $html .= '<i class="fas fa-star"></i>';
        elseif ($rating >= $i - 0.5) $html .= '<i class="fas fa-star-half-alt"></i>';
        else                         $html .= '<i class="far fa-star"></i>';
    }
    return $html;
}

// ── Derived display values ───────────────────────────────────
$avg      = $course['avg_rating'] ?? 0;
$students = number_format($course['total_students'] ?? 0);
$reviews_count = number_format($course['review_count'] ?? 0);
$price    = (float)$course['price'];
$mode_label = ['online'=>'Online, Self-paced','physical'=>'Physical Class','hybrid'=>'Hybrid'][($course['mode'] ?? 'online')] ?? 'Online';
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($course['title']) ?> - EduSkill EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <script>
      tailwind.config = {
        theme: { extend: { colors: {
          brand: { 500:"#14b8a6", 600:"#0d9488", dark:"#134e4a" },
          green: { light:"#ccfbf1", dark:"#0f766e" }
        }}}
      };
    </script>
  </head>
  <script src="../assets/js/Pramisha_Sandesh.js"></script>
  <body class="bg-white text-gray-900 font-sans leading-normal">

    <!-- ══ NAVBAR ═══════════════════════════════════════════════ -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
      <div class="max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
          <a href="../index.php" class="flex items-center gap-2 flex-shrink-0">
            <img src="../assets/images/edulogo.jpg" alt="EduSkill EMS"
                 class="h-9 w-9 rounded-lg object-cover shadow-sm">
            <span class="font-bold text-xl tracking-tight" style="color:#134e4a">
              EduSkill <span style="color:#64748b;font-weight:400">EMS</span>
            </span>
          </a>
          <div class="hidden md:flex items-center gap-6">
            <a href="../index.php"              class="text-sm font-medium text-gray-600 hover:text-teal-700 transition">Home</a>
            <a href="browseCourse.php"          class="text-sm font-medium text-gray-600 hover:text-teal-700 transition">Browse Courses</a>
            <a href="myLearning.php"            class="text-sm font-medium text-gray-600 hover:text-teal-700 transition">My Learning</a>
            <a href="../provider/providerDashboard.php" class="text-sm font-medium text-gray-600 hover:text-teal-700 transition">Teach on EduSkill</a>
          </div>
          <div class="flex items-center gap-3">
            <button class="p-2 text-gray-400 hover:text-gray-500 relative">
              <i class="far fa-bell text-lg"></i>
              <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"></span>
            </button>
            <?php if (isLoggedIn()): ?>
              <a href="myLearning.php"
                 class="text-sm font-semibold text-white px-4 py-2 rounded-lg transition"
                 style="background:#0f766e">My Learning</a>
            <?php else: ?>
              <a href="../validation/login.php"
                 class="text-sm font-semibold text-white px-4 py-2 rounded-lg transition"
                 style="background:#0f766e">Sign In</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </nav>

    <!-- ══ BREADCRUMB + HEADER ═══════════════════════════════════ -->
    <div class="max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8 py-4">
      <nav class="text-sm text-gray-500 mb-4">
        <ol class="flex items-center space-x-2 flex-wrap">
          <li><a href="../index.php"     class="hover:underline" style="color:#0f766e">Home</a></li>
          <li><i class="fas fa-angle-right text-xs"></i></li>
          <li><a href="browseCourse.php" class="hover:underline" style="color:#0f766e">Courses</a></li>
          <li><i class="fas fa-angle-right text-xs"></i></li>
          <li class="text-gray-800 font-medium truncate max-w-xs">
            <?= htmlspecialchars(mb_strimwidth($course['title'], 0, 50, '...')) ?>
          </li>
        </ol>
      </nav>

      <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 mb-4 leading-tight">
        <?= htmlspecialchars($course['title']) ?>
      </h1>

      <div class="flex flex-wrap items-center gap-2 sm:gap-6 text-sm mb-6">
        <!-- Star rating -->
        <div class="flex items-center">
          <div class="flex text-yellow-400 mr-2 text-base">
            <?= starHtml((float)$avg) ?>
          </div>
          <span class="font-bold text-gray-800"><?= $avg ?: 'New' ?></span>
          <?php if ($course['review_count'] > 0): ?>
            <span class="mx-1 text-gray-400">•</span>
            <span class="text-gray-500">(<?= $reviews_count ?> ratings)</span>
          <?php endif; ?>
        </div>
        <!-- Students -->
        <div class="flex items-center">
          <i class="fas fa-user-graduate mr-2 text-gray-500"></i>
          <span class="text-gray-700"><?= $students ?> students enrolled</span>
        </div>
        <!-- Category badge -->
        <span class="text-xs font-semibold px-2 py-1 rounded"
              style="background:#f0fdfa;color:#0f766e">
          <?= htmlspecialchars($course['category'] ?? 'General') ?>
        </span>
        <!-- Mode -->
        <div class="flex items-center">
          <i class="fas fa-laptop mr-2 text-gray-500"></i>
          <span class="text-gray-700"><?= htmlspecialchars($mode_label) ?></span>
        </div>
      </div>

      <!-- Provider/Instructor row -->
      <div class="flex items-center mb-8 pb-8 border-b border-gray-100">
        <div class="w-10 h-10 rounded-full overflow-hidden mr-3 flex-shrink-0">
          <img src="../assets/images/profile1.png" alt="Provider"
               class="w-full h-full object-cover">
        </div>
        <div>
          <span class="font-bold text-gray-900">
            <?= htmlspecialchars($course['provider_name']) ?>
          </span>
          <span class="mx-2 text-gray-400">•</span>
          <span class="text-gray-500 text-sm">
            <?= htmlspecialchars($course['provider_type'] ?? 'Training Provider') ?>
          </span>
        </div>
      </div>
    </div>

    <!-- ══ MAIN CONTENT GRID ═════════════════════════════════════ -->
    <div class="max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex flex-col lg:flex-row gap-8">

        <!-- ── LEFT COLUMN ──────────────────────────────────────── -->
        <div class="flex-1 min-w-0">

          <!-- Course Preview Image -->
          <div class="mb-6">
            <div class="relative aspect-video bg-black rounded-lg shadow-lg overflow-hidden group cursor-pointer">
              <img src="../assets/images/react.png" alt="Course Preview"
                   class="absolute inset-0 w-full h-full object-cover">
              <div class="absolute inset-0 flex items-center justify-center bg-black/30 group-hover:bg-black/50 transition">
                <div class="w-16 h-16 rounded-full border-4 border-white flex items-center justify-center bg-white/20 backdrop-blur-sm transform scale-90 group-hover:scale-100 transition duration-300">
                  <i class="fas fa-play text-white text-2xl ml-1"></i>
                </div>
              </div>
              <div class="absolute bottom-3 right-3 bg-black/70 text-white text-xs px-2 py-1 rounded font-bold">
                Preview this course
              </div>
            </div>
          </div>

          <!-- Description -->
          <section class="mb-8 border-b border-gray-200 pb-8">
            <h3 class="text-xl font-bold text-gray-900 mb-4 border-l-4 pl-3"
                style="border-color:#ccfbf1">Description</h3>
            <div class="text-gray-700 text-sm space-y-4 leading-relaxed">
              <?php if ($course['description']): ?>
                <?php foreach (explode("\n", htmlspecialchars($course['description'])) as $para): ?>
                  <?php if (trim($para)): ?>
                    <p><?= $para ?></p>
                  <?php endif; ?>
                <?php endforeach; ?>
              <?php else: ?>
                <p class="text-gray-400 italic">No description provided.</p>
              <?php endif; ?>
            </div>
          </section>

          <!-- Course Details -->
          <section class="mb-8 border-b border-gray-200 pb-8">
            <h3 class="text-xl font-bold text-gray-900 mb-4 border-l-4 pl-3"
                style="border-color:#ccfbf1">Course Details</h3>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
              <div class="bg-gray-50 rounded-xl p-4">
                <div class="text-xs text-gray-400 mb-1">Duration</div>
                <div class="font-semibold text-gray-800">
                  <?= htmlspecialchars($course['duration_hrs'] ?? '0') ?> hours
                </div>
              </div>
              <div class="bg-gray-50 rounded-xl p-4">
                <div class="text-xs text-gray-400 mb-1">Mode</div>
                <div class="font-semibold text-gray-800"><?= htmlspecialchars($mode_label) ?></div>
              </div>
              <div class="bg-gray-50 rounded-xl p-4">
                <div class="text-xs text-gray-400 mb-1">Category</div>
                <div class="font-semibold text-gray-800">
                  <?= htmlspecialchars($course['category'] ?? 'General') ?>
                </div>
              </div>
              <div class="bg-gray-50 rounded-xl p-4">
                <div class="text-xs text-gray-400 mb-1">Students Enrolled</div>
                <div class="font-semibold text-gray-800"><?= $students ?></div>
              </div>
              <div class="bg-gray-50 rounded-xl p-4">
                <div class="text-xs text-gray-400 mb-1">Average Rating</div>
                <div class="font-semibold text-gray-800"><?= $avg ?: 'Not rated yet' ?></div>
              </div>
              <div class="bg-gray-50 rounded-xl p-4">
                <div class="text-xs text-gray-400 mb-1">Language</div>
                <div class="font-semibold text-gray-800">Bahasa Malaysia / English</div>
              </div>
            </div>
          </section>

          <!-- About the Provider -->
          <section class="mb-8 pb-8 border-b border-gray-200">
            <h3 class="text-xl font-bold text-gray-900 mb-4 border-l-4 pl-3"
                style="border-color:#ccfbf1">About the Provider</h3>
            <div class="flex gap-4 items-start">
              <img src="../assets/images/profile1.png" alt="Provider"
                   class="w-20 h-20 rounded-xl object-cover flex-shrink-0">
              <div>
                <h4 class="text-lg font-bold text-gray-900 mb-1">
                  <?= htmlspecialchars($course['provider_name']) ?>
                </h4>
                <p class="text-gray-500 text-sm mb-2">
                  <?= htmlspecialchars($course['provider_type'] ?? 'Training Provider') ?>
                </p>
                <?php if ($course['provider_bio']): ?>
                  <p class="text-gray-600 text-sm line-clamp-4">
                    <?= htmlspecialchars($course['provider_bio']) ?>
                  </p>
                <?php endif; ?>
              </div>
            </div>
          </section>

          <!-- Student Reviews -->
          <section class="pb-8">
            <h3 class="text-xl font-bold text-gray-900 mb-6 border-l-4 pl-3"
                style="border-color:#ccfbf1">Student Reviews</h3>

            <?php if ($course['review_count'] > 0): ?>
              <!-- Rating summary -->
              <div class="flex items-center gap-6 mb-6 p-4 bg-gray-50 rounded-xl">
                <div class="text-center">
                  <div class="text-5xl font-extrabold text-gray-900"><?= $avg ?></div>
                  <div class="flex text-yellow-400 text-sm justify-center mt-1">
                    <?= starHtml((float)$avg) ?>
                  </div>
                  <div class="text-xs text-gray-500 mt-1">Course Rating</div>
                </div>
                <div class="flex-1 space-y-1 text-xs text-gray-500">
                  <div><?= $reviews_count ?> total ratings</div>
                  <div><?= $students ?> students enrolled</div>
                </div>
              </div>

              <!-- Individual reviews -->
              <div class="space-y-6">
                <?php foreach ($reviews as $rev): ?>
                  <div class="flex gap-4">
                    <div class="w-10 h-10 rounded-full flex-shrink-0 overflow-hidden">
                      <img src="../assets/images/<?= $rev['is_anonymous'] ? 'profile.png' : 'user-image.png' ?>"
                           alt="Reviewer" class="w-full h-full object-cover">
                    </div>
                    <div class="flex-1">
                      <div class="flex items-center gap-2 mb-1">
                        <span class="font-semibold text-sm text-gray-900">
                          <?= $rev['is_anonymous'] ? 'Anonymous' : htmlspecialchars($rev['full_name']) ?>
                        </span>
                        <div class="flex text-yellow-400 text-xs">
                          <?= starHtml((float)$rev['rating']) ?>
                        </div>
                      </div>
                      <p class="text-sm text-gray-600 leading-relaxed">
                        <?= htmlspecialchars($rev['review_text']) ?>
                      </p>
                      <p class="text-xs text-gray-400 mt-1">
                        <?= date('d M Y', strtotime($rev['created_at'])) ?>
                      </p>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>

            <?php else: ?>
              <div class="text-center py-10 bg-gray-50 rounded-xl">
                <i class="fas fa-star text-gray-300 text-4xl mb-3"></i>
                <p class="text-gray-500 font-medium">No reviews yet.</p>
                <p class="text-gray-400 text-sm">Be the first to review this course!</p>
              </div>
            <?php endif; ?>
          </section>

        </div><!-- /left column -->

        <!-- ── RIGHT COLUMN (Sticky Sidebar) ──────────────────── -->
        <aside class="w-full lg:w-[320px] flex-shrink-0">
          <div class="bg-white border border-gray-200 rounded-xl shadow-md overflow-hidden sticky top-20">

            <!-- Price -->
            <div class="p-5 border-b border-gray-100">
              <?php if ($price > 0): ?>
                <div class="flex items-baseline gap-2 mb-1">
                  <div class="text-3xl font-extrabold text-gray-900">
                    RM <?= number_format($price, 2) ?>
                  </div>
                </div>
                <div class="text-sm text-gray-500 mb-4">One-time payment, lifetime access</div>
              <?php else: ?>
                <div class="text-3xl font-extrabold mb-1" style="color:#0f766e">FREE</div>
                <div class="text-sm text-gray-500 mb-4">Enrol at no cost</div>
              <?php endif; ?>

              <?php if ($already_enrolled): ?>
                <a href="myLearning.php"
                   class="block w-full text-center text-white font-bold py-3 px-4 rounded-lg mb-2"
                   style="background:#0f766e">
                  <i class="fas fa-play-circle mr-2"></i>Continue Learning
                </a>
              <?php else: ?>
                <a href="Enrolment.php?course_id=<?= $course_id ?>"
                   class="block w-full text-center text-white font-bold py-3 px-4 rounded-lg shadow transition mb-2"
                   style="background:#0f766e">
                  <?= $price > 0 ? 'Enrol Now' : 'Enrol for Free' ?>
                </a>
                <?php if (!isLoggedIn()): ?>
                  <p class="text-xs text-center text-gray-400 mb-2">
                    <a href="../login.php" style="color:#0f766e">Sign in</a> to enrol
                  </p>
                <?php endif; ?>
              <?php endif; ?>

              <div class="text-xs text-center text-gray-400 mt-2">
                <i class="fas fa-shield-alt mr-1"></i>30-Day Money-Back Guarantee
              </div>
            </div>

            <!-- Course includes -->
            <div class="p-5 border-b border-gray-100">
              <div class="font-bold text-gray-900 mb-3 text-sm">This course includes:</div>
              <ul class="space-y-2 text-sm text-gray-600">
                <li class="flex items-center gap-2">
                  <i class="fas fa-clock text-teal-600 w-4"></i>
                  <?= htmlspecialchars($course['duration_hrs'] ?? '0') ?> hours of content
                </li>
                <li class="flex items-center gap-2">
                  <i class="fas fa-laptop text-teal-600 w-4"></i>
                  <?= htmlspecialchars($mode_label) ?>
                </li>
                <li class="flex items-center gap-2">
                  <i class="fas fa-mobile-alt text-teal-600 w-4"></i>
                  Access on mobile and desktop
                </li>
                <li class="flex items-center gap-2">
                  <i class="fas fa-certificate text-teal-600 w-4"></i>
                  Certificate of completion
                </li>
                <li class="flex items-center gap-2">
                  <i class="fas fa-infinity text-teal-600 w-4"></i>
                  Lifetime access
                </li>
              </ul>
            </div>

            <!-- Course meta -->
            <div class="p-5 space-y-2 text-sm">
              <div class="flex justify-between">
                <span class="text-gray-500">Category</span>
                <span class="font-medium text-gray-800">
                  <?= htmlspecialchars($course['category'] ?? 'General') ?>
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-500">Mode</span>
                <span class="font-medium text-gray-800"><?= htmlspecialchars($mode_label) ?></span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-500">Duration</span>
                <span class="font-medium text-gray-800">
                  <?= htmlspecialchars($course['duration_hrs'] ?? '0') ?> hours
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-500">Provider</span>
                <span class="font-medium text-gray-800 text-right max-w-[180px] truncate">
                  <?= htmlspecialchars($course['provider_name']) ?>
                </span>
              </div>
            </div>

          </div>
        </aside>

      </div>
    </div>

    <!-- ══ FOOTER ════════════════════════════════════════════════ -->
    <footer class="bg-white border-t border-gray-200 pt-16 pb-8 mt-20">
      <div class="max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-12">
          <div>
            <div class="flex items-center gap-2 mb-4">
              <img src="../assets/images/edulogo.jpg" alt="EMS" class="w-6 h-6 rounded object-cover">
              <span class="font-bold text-lg" style="color:#134e4a">EduSkill EMS</span>
            </div>
            <p class="text-gray-500 text-sm leading-relaxed mb-4">
              Empowering the next generation of professionals through
              accessible, high-quality education and government partnerships.
            </p>
            <div class="flex space-x-4">
              <a href="#" class="text-gray-400 hover:text-teal-700"><i class="fab fa-facebook-f"></i></a>
              <a href="#" class="text-gray-400 hover:text-teal-700"><i class="fab fa-twitter"></i></a>
              <a href="#" class="text-gray-400 hover:text-teal-700"><i class="fab fa-linkedin-in"></i></a>
              <a href="#" class="text-gray-400 hover:text-teal-700"><i class="fab fa-instagram"></i></a>
            </div>
          </div>
          <div>
            <h4 class="font-bold text-gray-900 mb-4">Platform</h4>
            <ul class="space-y-2 text-sm text-gray-500">
              <li><a href="browseCourse.php"              class="hover:text-teal-700">Browse Courses</a></li>
              <li><a href="../provider/Register.php"      class="hover:text-teal-700">Partner with Us</a></li>
              <li><a href="../index.php"                  class="hover:text-teal-700">Success Stories</a></li>
              <li><a href="../index.php"                  class="hover:text-teal-700">Pricing</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold text-gray-900 mb-4">Support</h4>
            <ul class="space-y-2 text-sm text-gray-500">
              <li><a href="../index.php"  class="hover:text-teal-700">Help Center</a></li>
              <li><a href="../index.php"  class="hover:text-teal-700">Terms of Service</a></li>
              <li><a href="../index.php"  class="hover:text-teal-700">Privacy Policy</a></li>
              <li><a href="../validation/login.php"  class="hover:text-teal-700">Contact Us</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold text-gray-900 mb-4">Stay Updated</h4>
            <p class="text-gray-500 text-sm mb-4">Subscribe to get the latest course updates and scholarship news.</p>
            <div class="flex">
              <input type="email" placeholder="Enter your email"
                class="flex-1 min-w-0 px-4 py-2 border border-gray-300 rounded-l-lg text-sm focus:outline-none focus:ring-1 focus:ring-teal-500"/>
              <button class="text-white px-4 py-2 rounded-r-lg text-sm font-medium" style="background:#0f766e">Join</button>
            </div>
          </div>
        </div>
        <div class="border-t border-gray-100 pt-8 flex flex-col md:flex-row justify-between items-center">
          <p class="text-sm text-gray-400">&copy; 2026 EduSkill Marketplace. All rights reserved.</p>
          <div class="flex space-x-6 mt-4 md:mt-0 text-sm text-gray-400">
            <a href="../index.php" class="hover:text-gray-600">Privacy</a>
            <a href="../index.php" class="hover:text-gray-600">Terms</a>
            <a href="../index.php" class="hover:text-gray-600">Sitemap</a>
          </div>
        </div>
      </div>
    </footer>

  </body>
</html>