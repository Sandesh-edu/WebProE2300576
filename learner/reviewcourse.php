<?php
// ============================================================
// PHP TOP BLOCK — paste at top of Reviewcourse.php
//
// Reads:  ?cid=N (course_id) from myLearning.php or Receipt.php
// Guards: must be logged-in learner with completed enrolment
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

requireLogin('learner');

$user_id   = (int)$_SESSION['user_id'];
$user_name = sanitize($_SESSION['user_name'] ?? 'Learner');
$course_id = (int)($_GET['cid'] ?? 0);

if ($course_id <= 0) {
    header('Location: myLearning.php');
    exit;
}

// ── Verify learner has a confirmed enrolment ──────────────────
$stmt = $pdo->prepare("
    SELECT e.enrolment_id
    FROM enrolments e
    WHERE e.user_id = ? AND e.course_id = ? AND e.status = 'confirmed'
    LIMIT 1
");
$stmt->execute([$user_id, $course_id]);
$enrolment = $stmt->fetch();

if (!$enrolment) {
    header('Location: myLearning.php?error=not_enrolled');
    exit;
}

// ── Check if already reviewed ─────────────────────────────────
$stmt = $pdo->prepare("SELECT review_id FROM reviews WHERE user_id = ? AND course_id = ? LIMIT 1");
$stmt->execute([$user_id, $course_id]);
if ($stmt->fetch()) {
    header('Location: myLearning.php?info=already_reviewed');
    exit;
}

// ── Fetch course details for display ─────────────────────────
$stmt = $pdo->prepare("
    SELECT c.title, c.category, p.org_name AS provider_name
    FROM courses c
    JOIN providers p ON p.provider_id = c.provider_id
    WHERE c.course_id = ?
    LIMIT 1
");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: myLearning.php');
    exit;
}

// Use in HTML:
// $user_name               → navbar greeting
// $course['title']         → course name in card header
// $course['provider_name'] → provider subtitle
// $course_id               → hidden field value in reviewForm:
//   <input type="hidden" name="course_id" value="<?= $course_id ?>">
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Review Course - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/style.css">
  <script>
    tailwind.config = {
      theme: { extend: { colors: { brand: { 600:"#0f766e",700:"#0f766e" } } } }
    };
  </script>
 
</head>
<script src="../assets/js/script.js"></script>
<body class="bg-gray-50 min-h-screen">

<!-- Navbar -->
<nav class="bg-white border-b border-gray-200 sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between h-16 items-center">
    <a href="index.php" class="flex items-center gap-2">
      <img src="../assets/images/edulogo.jpg" alt="EduSkill EMS" class="h-8 w-8 rounded-lg object-cover shadow-sm">
      <span class="font-bold text-xl text-gray-900">EduSkill <span class="text-gray-500 font-normal">EMS</span></span>
    </a>
    <div class="flex items-center gap-3">
      <span class="text-sm text-gray-500 hidden sm:block">Ahmad Razali</span>
      <div class="w-8 h-8 bg-teal-100 rounded-full flex items-center justify-center text-teal-700 font-bold text-sm">AR</div>
    </div>
  </div>
</nav>

<main class="max-w-2xl mx-auto px-4 py-10">

  <!-- Breadcrumb -->
  <nav class="text-sm text-gray-500 mb-6">
    <a href="myLearning.php" class="hover:text-teal-700">My Learning</a>
    <i class="fas fa-chevron-right text-xs mx-2"></i>
    <span class="text-gray-900 font-medium">Rate & Review</span>
  </nav>

  <!-- Review Card -->
  <div class="bg-white rounded-2xl p-8 review-card fade-in" id="reviewCard">

    <!-- Course Summary -->
    <div class="flex gap-4 mb-6 pb-6 border-b border-gray-100">
      <div class="w-16 h-16 bg-teal-100 rounded-xl flex items-center justify-center text-3xl flex-shrink-0">💻</div>
      <div>
        <p class="font-bold text-gray-900">Advanced Web Development with PHP & MySQL</p>
        <p class="text-sm text-gray-500 mt-0.5">TechSkills Academy</p>
        <span class="text-xs bg-green-100 text-green-700 font-semibold px-2 py-0.5 rounded mt-1 inline-block">Completed</span>
      </div>
    </div>

    <form id="reviewForm" novalidate method="POST" action="submit_review.php">
      <input type="hidden" name="course_id" value="1"/>
      <input type="hidden" name="rating" id="ratingInput" value="0"/>
      <input type="hidden" name="aspects" id="aspectsInput"/>

      <!-- Star Rating -->
      <div class="text-center mb-6">
        <h2 class="text-xl font-bold text-gray-900 mb-1">How would you rate this course?</h2>
        <p class="text-gray-500 text-sm mb-5">Tap a star to set your rating</p>
        <div class="flex justify-center gap-1 mb-2" id="starContainer" role="group" aria-label="Star rating">
          <button type="button" class="star-btn" data-value="1" aria-label="1 star">★</button>
          <button type="button" class="star-btn" data-value="2" aria-label="2 stars">★</button>
          <button type="button" class="star-btn" data-value="3" aria-label="3 stars">★</button>
          <button type="button" class="star-btn" data-value="4" aria-label="4 stars">★</button>
          <button type="button" class="star-btn" data-value="5" aria-label="5 stars">★</button>
        </div>
        <p class="text-sm font-semibold text-gray-700 min-h-5" id="ratingLabel">Click a star to rate</p>
        <p class="err-msg justify-center" id="err_rating"><i class="fas fa-exclamation-circle"></i><span>Please select a rating.</span></p>
      </div>

      <!-- Aspects -->
      <div class="mb-6">
        <p class="text-sm font-semibold text-gray-700 mb-3">What did you like? <span class="text-gray-400 font-normal">(Optional)</span></p>
        <div class="flex flex-wrap gap-2">
          <span class="aspect-badge" onclick="toggleAspect(this,'content')"><i class="fas fa-book text-teal-600"></i> Course Content</span>
          <span class="aspect-badge" onclick="toggleAspect(this,'instructor')"><i class="fas fa-chalkboard-teacher text-teal-600"></i> Instructor</span>
          <span class="aspect-badge" onclick="toggleAspect(this,'pace')"><i class="fas fa-tachometer-alt text-teal-600"></i> Pace</span>
          <span class="aspect-badge" onclick="toggleAspect(this,'materials')"><i class="fas fa-file-alt text-teal-600"></i> Materials</span>
          <span class="aspect-badge" onclick="toggleAspect(this,'projects')"><i class="fas fa-code text-teal-600"></i> Projects</span>
          <span class="aspect-badge" onclick="toggleAspect(this,'support')"><i class="fas fa-headset text-teal-600"></i> Support</span>
        </div>
      </div>

      <!-- Written Review -->
      <div class="mb-6">
        <label class="block text-sm font-semibold text-gray-700 mb-1" for="reviewText">
          Your Review <span class="text-red-500">*</span>
        </label>
        <textarea id="reviewText" name="review_text" rows="5" maxlength="1000"
          class="input-field w-full px-4 py-3 border border-gray-300 rounded-xl text-sm bg-gray-50 resize-none"
          placeholder="Share your experience — what did you learn? Would you recommend this course? What could be improved?"
          oninput="updateCharCount(this)"></textarea>
        <div class="flex justify-between mt-1">
          <p class="err-msg" id="err_reviewText"><i class="fas fa-exclamation-circle"></i><span>Please write at least 10 characters.</span></p>
          <span class="text-xs ml-auto text-gray-400"><span id="charCount">0</span>/1000</span>
        </div>
      </div>

      <!-- Anonymous Toggle (Bootstrap switch) -->
      <div class="flex items-center justify-between bg-gray-50 rounded-xl px-4 py-3 mb-6">
        <div>
          <p class="text-sm font-semibold text-gray-700">Post Anonymously</p>
          <p class="text-xs text-gray-400">Your name won't appear on the review</p>
        </div>
        <div class="form-check form-switch mb-0">
          <input class="form-check-input" type="checkbox" id="anonToggle" name="anonymous" style="width:40px;height:22px;cursor:pointer">
        </div>
      </div>

      <!-- Submit -->
      <button type="submit" id="submitReviewBtn" class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-3 rounded-xl transition text-sm flex items-center justify-center gap-2">
        <i class="fas fa-paper-plane"></i>
        <span>Submit Review</span>
        <i class="fas fa-spinner fa-spin hidden" id="reviewSpinner"></i>
      </button>
      <p class="text-center text-xs text-gray-400 mt-3">
        Reviews are public and subject to our <a href="index.php" class="text-teal-700 hover:underline">Review Guidelines</a>
      </p>
    </form>
  </div>

  <!-- Success State (hidden) -->
  <div class="hidden bg-white rounded-2xl p-8 review-card fade-in text-center" id="successCard">
    <div class="w-20 h-20 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-4 text-4xl">⭐</div>
    <h2 class="text-2xl font-bold text-gray-900 mb-2">Thank You for Your Review!</h2>
    <p class="text-gray-500 mb-1">Your review has been submitted successfully.</p>
    <p class="text-gray-400 text-sm mb-1">You rated: <strong id="finalRating" class="text-yellow-500"></strong></p>
    <p class="text-gray-400 text-sm mb-6">It will appear on the course page after a brief moderation check.</p>
    <div class="flex flex-col sm:flex-row gap-3 justify-center">
      <a href="browseCourse.php" class="inline-flex items-center gap-2 bg-teal-700 hover:bg-teal-800 text-white font-semibold px-6 py-3 rounded-xl transition text-sm">
        <i class="fas fa-th-large"></i> Browse More Courses
      </a>
      <a href="myLearning.php" class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold px-6 py-3 rounded-xl transition text-sm">
        <i class="fas fa-user-circle"></i> My Learning
      </a>
    </div>
  </div>

</main>

</body>
</html>