<?php
// ============================================================
// PHP TOP BLOCK — paste this at the very top of Receipt.php
// (before <!doctype html>)
//
// Reads: ?ref=EMS-XXXXXXXX from enrolmentProcess.php redirect
// Queries: enrolments JOIN courses JOIN providers
// Guards:  session must be active learner who owns this receipt
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

requireLogin('learner');

$user_id = (int)$_SESSION['user_id'];
$ref     = trim($_GET['ref'] ?? '');

if (empty($ref)) {
    header('Location: browseCourse.php');
    exit;
}

// Fetch enrolment — BOTH user_id AND payment_ref must match
// to prevent a learner from viewing another learner's receipt
$stmt = $pdo->prepare("
    SELECT
        e.enrolment_id,
        e.full_name,
        e.ic_number,
        e.email,
        e.phone,
        e.employ_status,
        e.amount_paid,
        e.payment_ref,
        e.payment_method,
        e.enrolled_at,
        c.title        AS course_title,
        c.duration_hrs,
        c.mode         AS course_mode,
        c.category,
        p.org_name     AS provider_name
    FROM enrolments e
    JOIN courses  c ON c.course_id  = e.course_id
    JOIN providers p ON p.provider_id = c.provider_id
    WHERE e.payment_ref = ?
      AND e.user_id     = ?
    LIMIT 1
");
$stmt->execute([$ref, $user_id]);
$enrolment = $stmt->fetch();

if (!$enrolment) {
    // Receipt not found or does not belong to this user
    header('Location: browseCourse.php?error=receipt_not_found');
    exit;
}

// ── Helper: format currency ──────────────────────────────────
$amount_fmt   = 'RM ' . number_format((float)$enrolment['amount_paid'], 2);
$enrolled_fmt = date('d F Y, h:i A', strtotime($enrolment['enrolled_at']));
$date_fmt     = date('d F Y',        strtotime($enrolment['enrolled_at']));
$enrolment_id = 'ENR-' . date('Ymd', strtotime($enrolment['enrolled_at']))
              . '-' . str_pad($enrolment['enrolment_id'], 4, '0', STR_PAD_LEFT);

// ── Check if learner already reviewed this course ─────────────
$stmt2 = $pdo->prepare("
    SELECT review_id FROM reviews
    WHERE user_id = ? AND course_id = (
        SELECT course_id FROM enrolments WHERE payment_ref = ?
    )
    LIMIT 1
");
$stmt2->execute([$user_id, $ref]);
$already_reviewed = (bool)$stmt2->fetch();

// Now the HTML follows — replace all static values with PHP variables:
// $enrolment['full_name']    → learner name
// $enrolment['ic_number']    → IC/passport
// $enrolment['email']        → email
// $enrolment['phone']        → phone
// $enrolment['course_title'] → course name
// $enrolment['provider_name']→ provider org name
// $enrolment['duration_hrs'] → duration
// $enrolment['course_mode']  → Online/Physical/Hybrid
// $enrolment['payment_ref']  → receipt number
// $enrolment['payment_method']→ card/fpx/ewallet
// $amount_fmt                → RM 299.00
// $enrolled_fmt              → date + time
// $date_fmt                  → date only
// $enrolment_id              → ENR-20260319-0001
// $already_reviewed          → hide/show "Rate Course" button
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Enrolment Receipt - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
</head>
<script src="../assets/js/script.js" defer></script>
<body class="min-h-screen py-10 px-4" style="background:#f8fafc;font-family:Inter,sans-serif">

<div class="max-w-2xl mx-auto flex justify-between items-center mb-6 no-print">
  <a href="browseCourse.php" class="flex items-center gap-2 text-sm hover:text-teal-700" style="color:#64748b">
    <i class="fas fa-arrow-left"></i> Back to Courses
  </a>
  <div class="flex gap-3">
    <button onclick="window.print()" class="flex items-center gap-2 border text-sm font-medium px-4 py-2 rounded-xl hover:bg-gray-50" style="border-color:#e2e8f0;color:#374151">
      <i class="fas fa-print"></i> Print
    </button>
    <button onclick="window.print()" class="flex items-center gap-2 text-white text-sm font-medium px-4 py-2 rounded-xl" style="background:#0f766e">
      <i class="fas fa-download"></i> Download PDF
    </button>
  </div>
</div>

<div class="max-w-2xl mx-auto bg-white rounded-2xl receipt-card overflow-hidden" id="receiptDocument">

  <div class="px-8 py-6 text-white" style="background:#0f766e">
    <div class="flex justify-between items-start">
      <div>
        <div class="flex items-center gap-2 mb-1">
          <img src="../assets/images/edulogo.jpg" alt="EMS" class="w-7 h-7 rounded-lg object-cover">
          <span class="font-bold text-lg">EduSkill EMS</span>
        </div>
        <p class="text-xs" style="color:rgba(255,255,255,0.7)">EduSkill Marketplace System</p>
        <p class="text-xs" style="color:rgba(255,255,255,0.7)">Ministry of Human Resources, Malaysia</p>
      </div>
      <div class="text-right">
        <p class="text-sm font-semibold">OFFICIAL RECEIPT</p>
        <p class="text-xs mt-0.5" style="color:rgba(255,255,255,0.7)">No. <span class="font-mono font-bold text-white">EMS-2026-084521</span></p>
      </div>
    </div>
  </div>

  <div class="px-8 py-5 flex justify-between items-center border-b border-gray-100">
    <div>
      <p class="text-sm text-gray-500">Date Issued</p>
      <p class="text-sm font-semibold text-gray-900"><?php echo date('d F Y, h:i A'); ?></p>
    </div>
    <div class="stamp">PAID</div>
  </div>

  <div class="px-8 py-5 border-b border-gray-100">
    <p class="text-xs font-bold uppercase tracking-wider mb-3" style="color:#94a3b8">Learner Information</p>
    <div class="grid grid-cols-2 gap-3">
      <div><p class="text-xs text-gray-400">Full Name</p><p class="text-sm font-semibold text-gray-900">Ahmad Bin Razali</p></div>
      <div><p class="text-xs text-gray-400">IC / Passport</p><p class="text-sm font-semibold text-gray-900">990101-14-0001</p></div>
      <div><p class="text-xs text-gray-400">Email</p><p class="text-sm font-semibold text-gray-900"><a href="/cdn-cgi/l/email-protection" class="__cf_email__" data-cfemail="46272e2b272206233e272b362a236825292b">[email&#160;protected]</a></p></div>
      <div><p class="text-xs text-gray-400">Phone</p><p class="text-sm font-semibold text-gray-900">+60 12-345 6789</p></div>
    </div>
  </div>

  <div class="px-8 py-5 border-b border-gray-100">
    <p class="text-xs font-bold uppercase tracking-wider mb-3" style="color:#94a3b8">Course Details</p>
    <div class="flex gap-4 mb-3">
      <img src="../assets/images/react.png" alt="Course" class="w-14 h-14 rounded-xl object-cover flex-shrink-0">
      <div>
        <p class="text-sm font-bold text-gray-900">Advanced Web Development with PHP and MySQL</p>
        <p class="text-xs mt-0.5" style="color:#64748b">Provider: <span class="font-medium">TechSkills Academy Sdn Bhd</span></p>
        <p class="text-xs" style="color:#64748b">Duration: <span class="font-medium">40 Hours (Online, Self-paced)</span></p>
      </div>
    </div>
    <div class="grid grid-cols-2 gap-3 mt-2">
      <div><p class="text-xs text-gray-400">Enrolment ID</p><p class="text-sm font-mono font-semibold" style="color:#0f766e">ENR-<?php echo date('Ymd').'-'.rand(1000,9999); ?></p></div>
      <div><p class="text-xs text-gray-400">Enrolment Date</p><p class="text-sm font-semibold text-gray-900"><?php echo date('d F Y'); ?></p></div>
    </div>
  </div>

  <div class="px-8 py-5">
    <p class="text-xs font-bold uppercase tracking-wider mb-3" style="color:#94a3b8">Payment Summary</p>
    <div class="space-y-2 mb-3">
      <div class="flex justify-between text-sm text-gray-600"><span>Course Fee</span><span>RM 399.00</span></div>
      <div class="flex justify-between text-sm text-green-600"><span>Promotional Discount</span><span>- RM 100.00</span></div>
      <div class="flex justify-between text-sm text-gray-600"><span>Processing Fee</span><span>RM 0.00</span></div>
    </div>
    <div class="dashed-sep my-3"></div>
    <div class="flex justify-between text-base font-bold text-gray-900">
      <span>Total Paid</span><span style="color:#0f766e">RM 299.00</span>
    </div>
    <div class="mt-3 flex items-center gap-2 text-xs text-gray-400">
      <i class="fas fa-credit-card"></i> Paid via Credit Card ending in ****3456
    </div>
  </div>

  <div class="mx-8 mb-8 rounded-xl p-4" style="background:#f8fafc;border:1px solid #e2e8f0">
    <p class="text-xs leading-relaxed" style="color:#64748b">
      This is an official receipt generated by EduSkill Marketplace System (EMS).
      For enquiries, email <a href="/cdn-cgi/l/email-protection#f685838686998482b6939283859d9f9a9ad8919980d89b8f" style="color:#0f766e"><span class="__cf_email__" data-cfemail="50232520203f222410353425233b393c3c7e373f267e3d29">[email&#160;protected]</span></a>
      quoting your receipt number. Digitally verified, no physical signature required.
    </p>
  </div>

</div>

<div class="max-w-2xl mx-auto mt-6 bg-white rounded-2xl p-5 shadow-sm border border-gray-100 no-print">
  <div class="flex items-center gap-4">
    <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl flex-shrink-0" style="background:#fef3c7">&#11088;</div>
    <div class="flex-1">
      <p class="text-sm font-bold text-gray-900">After completing the course, leave a review!</p>
      <p class="text-xs text-gray-500">Help other learners make informed decisions.</p>
    </div>
    <a href="Reviewcourse.php" class="text-sm font-semibold whitespace-nowrap" style="color:#0f766e">Rate Course &rarr;</a>
  </div>
</div>

<div class="max-w-2xl m
</body>
</html>