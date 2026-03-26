<?php
// ============================================================
// PHP TOP BLOCK — paste at top of Enrolment.php
//
// Reads:  ?course_id=N from courseDetail.php Enrol button
// Guards: must be logged-in learner
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

requireLogin('learner');

$user_id   = (int)$_SESSION['user_id'];
$course_id = (int)($_GET['course_id'] ?? 0);

if ($course_id <= 0) {
    header('Location: browseCourse.php');
    exit;
}

// ── Fetch course ──────────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT c.course_id, c.title, c.price, c.duration_hrs, c.mode, c.category,
           p.org_name AS provider_name
    FROM courses c
    JOIN providers p ON p.provider_id = c.provider_id
    WHERE c.course_id = ? AND c.status = 'published'
    LIMIT 1
");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: browseCourse.php?error=course_not_found');
    exit;
}

// ── Check already enrolled ────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT enrolment_id, payment_ref FROM enrolments
    WHERE user_id = ? AND course_id = ? AND status = 'confirmed'
    LIMIT 1
");
$stmt->execute([$user_id, $course_id]);
$existing = $stmt->fetch();

if ($existing) {
    // Already enrolled — send straight to receipt
    header("Location: Receipt.php?ref=" . urlencode($existing['payment_ref']));
    exit;
}

// ── Pre-fill learner details ──────────────────────────────────
$stmt = $pdo->prepare("SELECT full_name, email, phone, ic_number FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$learner = $stmt->fetch();

// Use in HTML:
// Pass course_id as hidden field in enrolForm:
//   <input type="hidden" name="course_id" value="<?= $course_id ?>">

<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Enrol in Course - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/style.css">
  <script>
    tailwind.config = {
      theme: { extend: { colors: { brand: { 50:"#f0fdfa",100:"#ccfbf1",500:"#14b8a6",600:"#0f766e",700:"#0f766e" } } } }
    };
  </script>
</head>
<script src="../assets/js/script.js"></script>
<body class="bg-gray-50 min-h-screen">

<!-- Navbar -->
<nav class="bg-white border-b border-gray-200 sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between h-16 items-center">
    <a href="index.php" class="flex items-center gap-2">
      <img src="../assets/images/edulogo.jpg" alt="EduSkill EMS" class="h-9 w-9 rounded-lg object-cover shadow-sm">
      <span class="font-bold text-xl" style="color:#134e4a">EduSkill <span style="color:#64748b;font-weight:400">EMS</span></span>
    </a>
    <span class="text-sm text-gray-400 flex items-center gap-2"><i class="fas fa-lock text-green-500"></i> Secure Checkout</span>
  </div>
</nav>

<main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

  <!-- Breadcrumb -->
  <nav class="text-sm text-gray-500 mb-6">
    <a href="index.php" class="hover:text-teal-700">Home</a>
    <i class="fas fa-chevron-right text-xs mx-2"></i>
    <a href="browseCourse.php" class="hover:text-teal-700">Browse Courses</a>
    <i class="fas fa-chevron-right text-xs mx-2"></i>
    <span class="text-gray-900 font-medium">Enrol</span>
  </nav>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

    <!-- Left: Form Area -->
    <div class="lg:col-span-2 space-y-6">

      <!-- Progress Steps -->
      <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
        <div class="flex items-center gap-3">
          <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white bg-teal-700" id="s1dot">1</div>
          <span class="text-sm font-semibold text-teal-700" id="s1lbl">Enrolment Details</span>
          <div class="flex-1 h-0.5 bg-gray-200" id="pbar1"></div>
          <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-gray-200 text-gray-500" id="s2dot">2</div>
          <span class="text-sm font-medium text-gray-400" id="s2lbl">Payment</span>
          <div class="flex-1 h-0.5 bg-gray-200" id="pbar2"></div>
          <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold bg-gray-200 text-gray-500" id="s3dot">3</div>
          <span class="text-sm font-medium text-gray-400" id="s3lbl">Confirmation</span>
        </div>
      </div>

      <!-- STEP 1: Enrolment Details -->
      <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 fade-in" id="enrolStep">
        <h2 class="text-lg font-bold text-gray-900 mb-5">Your Enrolment Details</h2>
        <form id="enrolForm" method="POST" action="enrolmentProcess.php" novalidate>
          <input type="hidden" name="course_id" value="<?= $course_id ?>">
          <input type="hidden" name="paymentMethod" id="paymentMethodField" value="card">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
            <div>
              <label class="block text-sm font-semibold text-gray-700 mb-1">Full Name (as per IC) <span class="text-red-500">*</span></label>
              <input type="text" id="fullName" name="fullName" class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50" placeholder="Ahmad bin Razali" value="<?= htmlspecialchars($learner['full_name'] ?? '') ?>"/>
              <p class="err-msg" id="err_fullName"><i class="fas fa-exclamation-circle"></i><span>Full name is required.</span></p>
            </div>
            <div>
              <label class="block text-sm font-semibold text-gray-700 mb-1">IC / Passport No. <span class="text-red-500">*</span></label>
              <input type="text" id="icNumber" name="icNumber" class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50" placeholder="990101-14-0001" value="<?= htmlspecialchars($learner['ic_number'] ?? '') ?>"/>
              <p class="err-msg" id="err_icNumber"><i class="fas fa-exclamation-circle"></i><span>Enter a valid IC or Passport.</span></p>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
            <div>
              <label class="block text-sm font-semibold text-gray-700 mb-1">Email Address <span class="text-red-500">*</span></label>
              <input type="email" id="enrolEmail" name="enrolEmail" class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50" placeholder="you@example.com" value="<?= htmlspecialchars($learner['email'] ?? '') ?>"/>
              <p class="err-msg" id="err_enrolEmail"><i class="fas fa-exclamation-circle"></i><span>Valid email required.</span></p>
            </div>
            <div>
              <label class="block text-sm font-semibold text-gray-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
              <input type="tel" id="enrolPhone" name="enrolPhone" class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50" placeholder="012-3456789" value="<?= htmlspecialchars($learner['phone'] ?? '') ?>"/>
              <p class="err-msg" id="err_enrolPhone"><i class="fas fa-exclamation-circle"></i><span>Valid phone required.</span></p>
            </div>
          </div>
          <div class="mb-6">
            <label class="block text-sm font-semibold text-gray-700 mb-1">Employment Status</label>
            <select id="employStatus" name="employStatus" class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50">
              <option value="">-- Select --</option>
              <option>Employed (Private Sector)</option>
              <option>Employed (Public Sector)</option>
              <option>Self-employed</option>
              <option>Student</option>
              <option>Unemployed / Job Seeker</option>
            </select>
          </div>
          <button type="button" id="proceedBtn" onclick="goToPayment(event)" class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-3 rounded-xl transition text-sm">
            Proceed to Payment <i class="fas fa-arrow-right ml-1"></i>
          </button>
        </form>
      </div>

      <!-- STEP 2: Payment -->
      <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hidden fade-in" id="paymentStep">
        <h2 class="text-lg font-bold text-gray-900 mb-2">Payment Method</h2>
        <p class="text-gray-500 text-sm mb-5">All transactions are secured and encrypted.</p>

        <!-- Method Selector -->
        <div class="grid grid-cols-3 gap-3 mb-6">
          <div class="pay-option selected" onclick="selectPayment('card',this)">
            <i class="fas fa-credit-card text-2xl text-teal-700 mb-1"></i>
            <p class="text-xs font-semibold text-gray-800">Card</p>
          </div>
          <div class="pay-option" onclick="selectPayment('fpx',this)">
            <i class="fas fa-university text-2xl text-gray-500 mb-1"></i>
            <p class="text-xs font-semibold text-gray-800">FPX</p>
          </div>
          <div class="pay-option" onclick="selectPayment('ewallet',this)">
            <i class="fas fa-wallet text-2xl text-gray-500 mb-1"></i>
            <p class="text-xs font-semibold text-gray-800">E-Wallet</p>
          </div>
        </div>

        <!-- Card Form -->
        <div id="cardForm" class="fade-in">
          <div class="cc-preview mb-5">
            <div class="flex justify-between items-start mb-8">
              <div class="w-10 h-7 bg-yellow-300 rounded opacity-80"></div>
              <span class="text-xs tracking-widest opacity-70">CREDIT CARD</span>
            </div>
            <p class="text-lg tracking-widest mb-4 font-mono" id="ccPreviewNum">•••• •••• •••• ••••</p>
            <div class="flex justify-between">
              <div>
                <p class="text-xs opacity-60">CARDHOLDER</p>
                <p class="text-sm font-semibold uppercase" id="ccPreviewName">YOUR NAME</p>
              </div>
              <div>
                <p class="text-xs opacity-60">EXPIRES</p>
                <p class="text-sm font-semibold" id="ccPreviewExp">MM/YY</p>
              </div>
            </div>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-semibold text-gray-700 mb-1">Card Number <span class="text-red-500">*</span></label>
            <input type="text" id="cardNumber" maxlength="19" class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50 font-mono" placeholder="1234 5678 9012 3456" oninput="formatCardNumber(this);updateCardPreview()"/>
            <p class="err-msg" id="err_cardNumber"><i class="fas fa-exclamation-circle"></i><span>Enter a valid 16-digit card number.</span></p>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-semibold text-gray-700 mb-1">Cardholder Name <span class="text-red-500">*</span></label>
            <input type="text" id="cardName" class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50" placeholder="As printed on card" oninput="document.getElementById('ccPreviewName').textContent=this.value.toUpperCase()||'YOUR NAME'"/>
            <p class="err-msg" id="err_cardName"><i class="fas fa-exclamation-circle"></i><span>Enter cardholder name.</span></p>
          </div>
          <div class="grid grid-cols-2 gap-4 mb-5">
            <div>
              <label class="block text-sm font-semibold text-gray-700 mb-1">Expiry Date <span class="text-red-500">*</span></label>
              <input type="text" id="cardExpiry" maxlength="5" placeholder="MM/YY" class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50" oninput="formatExpiry(this);document.getElementById('ccPreviewExp').textContent=this.value||'MM/YY'"/>
              <p class="err-msg" id="err_cardExpiry"><i class="fas fa-exclamation-circle"></i><span>Enter valid expiry (MM/YY).</span></p>
            </div>
            <div>
              <label class="block text-sm font-semibold text-gray-700 mb-1">CVV <span class="text-red-500">*</span></label>
              <input type="password" id="cardCVV" maxlength="4" placeholder="•••" class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"/>
              <p class="err-msg" id="err_cardCVV"><i class="fas fa-exclamation-circle"></i><span>Enter a valid CVV.</span></p>
            </div>
          </div>
        </div>

        <!-- FPX Form (hidden) -->
        <div id="fpxForm" class="hidden fade-in mb-4">
          <label class="block text-sm font-semibold text-gray-700 mb-1">Select Your Bank</label>
          <select class="input-field w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50">
            <option>-- Select Bank --</option>
            <option>Maybank2u</option>
            <option>CIMB Clicks</option>
            <option>Public Bank</option>
            <option>RHB Now</option>
            <option>Hong Leong Connect</option>
          </select>
          <div class="mt-3 bg-teal-50 border border-teal-200 rounded-xl p-3 text-sm text-teal-700 flex gap-2">
            <i class="fas fa-info-circle mt-0.5"></i> You will be redirected to your bank's portal to complete payment.
          </div>
        </div>

        <!-- E-Wallet Form (hidden) -->
        <div id="ewalletForm" class="hidden fade-in">
          <div class="grid grid-cols-3 gap-3 mb-4">
            <div class="pay-option" onclick="this.classList.toggle('selected')">
              <i class="fas fa-mobile-alt text-xl text-teal-600 mb-1"></i>
              <p class="text-xs font-semibold text-gray-700">Touch 'n Go</p>
            </div>
            <div class="pay-option" onclick="this.classList.toggle('selected')">
              <i class="fas fa-mobile-alt text-xl text-purple-500 mb-1"></i>
              <p class="text-xs font-semibold text-gray-700">Boost</p>
            </div>
            <div class="pay-option" onclick="this.classList.toggle('selected')">
              <i class="fas fa-mobile-alt text-xl text-green-500 mb-1"></i>
              <p class="text-xs font-semibold text-gray-700">GrabPay</p>
            </div>
          </div>
        </div>

        <div class="flex gap-3 mt-4">
          <button type="button" onclick="backToEnrol()" class="flex-1 border border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold py-3 rounded-xl transition text-sm"><i class="fas fa-arrow-left mr-1"></i> Back</button>
          <button type="button" onclick="processPayment()" id="payBtn" class="flex-1 bg-green-600 hover:bg-green-700 text-white font-semibold py-3 rounded-xl transition text-sm flex items-center justify-center gap-2">
            <i class="fas fa-lock text-xs"></i>
            <span id="payBtnText">Pay <?= $course['price'] > 0 ? 'RM '.number_format($course['price'],2) : '(Free)' ?></span>
            <i class="fas fa-spinner fa-spin hidden" id="paySpinner"></i>
          </button>
        </div>
        <p class="text-center text-xs text-gray-400 mt-3 flex items-center justify-center gap-1">
          <i class="fas fa-shield-alt text-green-400"></i> 256-bit SSL Encrypted &bull; PCI DSS Compliant
        </p>
      </div>

      <!-- STEP 3: Confirmation -->
      <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100 hidden fade-in text-center" id="confirmStep">
        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
          <i class="fas fa-check-circle text-4xl text-green-500"></i>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Enrolment Successful!</h2>
        <p class="text-gray-500 mb-1">Receipt sent to <strong id="receiptEmail"></strong></p>
        <p class="text-gray-400 text-sm mb-6">Reference No: <strong id="refNo" class="font-mono text-teal-700"></strong></p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
          <a href="receipt.php?ref=" id="receiptLink" class="inline-flex items-center gap-2 bg-teal-700 hover:bg-teal-800 text-white font-semibold px-6 py-3 rounded-xl transition text-sm">
            <i class="fas fa-download"></i> Download Receipt
          </a>
          <a href="browseCourse.php" class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold px-6 py-3 rounded-xl transition text-sm">
            <i class="fas fa-th-large"></i> Browse More Courses
          </a>
        </div>
      </div>

    </div><!-- /left -->

    <!-- Right: Order Summary -->
    <div class="lg:col-span-1">
      <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 sticky top-24">
        <h3 class="font-bold text-gray-900 mb-4">Order Summary</h3>
        <div class="flex gap-3 mb-4 pb-4 border-b border-gray-100">
          <div class="w-16 h-16 bg-teal-100 rounded-xl flex items-center justify-center text-2xl flex-shrink-0"></div>
          <div>
            <p class="text-sm font-semibold text-gray-900 leading-snug"><?= htmlspecialchars($course['title']) ?></p>
            <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars($course['provider_name']) ?></p>
          </div>
        </div>
        <div class="space-y-2 mb-4 pb-4 border-b border-gray-100">
          <?php if ($course['duration_hrs']): ?>
          <div class="flex items-center gap-2 text-sm text-gray-600"><i class="fas fa-clock text-gray-400 w-4"></i> <?= $course['duration_hrs'] ?> hours of content</div>
          <?php endif; ?>
          <div class="flex items-center gap-2 text-sm text-gray-600"><i class="fas fa-certificate text-gray-400 w-4"></i> Certificate of Completion</div>
          <div class="flex items-center gap-2 text-sm text-gray-600"><i class="fas fa-infinity text-gray-400 w-4"></i> Lifetime access</div>
          <div class="flex items-center gap-2 text-sm text-gray-600"><i class="fas fa-<?= $course['mode']==='online'?'wifi':($course['mode']==='physical'?'map-marker-alt':'layer-group') ?> text-gray-400 w-4"></i> <?= ucfirst($course['mode']) ?></div>
        </div>
        <div class="space-y-2 mb-4 pb-4 border-b border-gray-100">
          <div class="flex justify-between text-sm text-gray-600">
            <span>Course Price</span>
            <span><?= $course['price'] > 0 ? 'RM '.number_format($course['price'],2) : 'Free' ?></span>
          </div>
        </div>
        <div class="flex justify-between text-base font-bold text-gray-900 mb-5">
          <span>Total</span>
          <span class="text-teal-700"><?= $course['price'] > 0 ? 'RM '.number_format($course['price'],2) : 'Free' ?></span>
        </div>
        <!-- Promo code using Bootstrap collapse -->
        <button class="text-sm text-teal-700 hover:text-teal-700 font-medium flex items-center gap-1 w-full" data-bs-toggle="collapse" data-bs-target="#promoBox">
          <i class="fas fa-tag text-xs"></i> Have a promo code?
        </button>
        <div class="collapse mt-2" id="promoBox">
          <div class="flex gap-2">
            <input type="text" id="promoCode" placeholder="Enter code" class="input-field flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-50"/>
            <button onclick="applyPromo()" class="bg-teal-700 text-white px-3 py-2 rounded-lg text-sm font-medium hover:bg-teal-800">Apply</button>
          </div>
          <p id="promoMsg" class="text-xs mt-1 hidden"></p>
        </div>
      </div>
    </div>

  </div>
</main>


<script>
// ── Step navigation ─────────────────────────────────────────
function goToPayment(e) {
  if (e) e.preventDefault();

  // Validate required fields
  var valid = true;
  function req(id, errId, msg) {
    var el = document.getElementById(id);
    var err = document.getElementById(errId);
    if (!el || !el.value.trim()) {
      if (err) { err.style.display='flex'; err.querySelector('span').textContent=msg||'This field is required.'; }
      valid = false;
    } else {
      if (err) err.style.display='none';
    }
  }
  req('fullName',    'err_fullName',    'Full name is required.');
  req('icNumber',    'err_icNumber',    'IC / Passport number is required.');
  req('enrolEmail',  'err_enrolEmail',  'Email address is required.');
  req('enrolPhone',  'err_enrolPhone',  'Phone number is required.');

  // Email format check
  var emailEl = document.getElementById('enrolEmail');
  if (emailEl && emailEl.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailEl.value)) {
    var err = document.getElementById('err_enrolEmail');
    if (err) { err.style.display='flex'; err.querySelector('span').textContent='Enter a valid email address.'; }
    valid = false;
  }

  if (!valid) return;

  // Show payment step
  document.getElementById('enrolStep').classList.add('hidden');
  document.getElementById('paymentStep').classList.remove('hidden');

  // Update progress
  document.getElementById('s1dot').style.background = '#0f766e';
  document.getElementById('s2dot').style.background = '#0f766e';
  document.getElementById('s2dot').style.color = 'white';
  document.getElementById('s2lbl').style.color = '#0f766e';
  document.getElementById('s2lbl').style.fontWeight = '600';
  document.getElementById('pbar1').style.background = '#0f766e';
  window.scrollTo({top:0, behavior:'smooth'});
}

function backToEnrol() {
  document.getElementById('paymentStep').classList.add('hidden');
  document.getElementById('enrolStep').classList.remove('hidden');
  document.getElementById('s2dot').style.background = '#e5e7eb';
  document.getElementById('s2dot').style.color = '#6b7280';
  document.getElementById('s2lbl').style.color = '#9ca3af';
  document.getElementById('s2lbl').style.fontWeight = '400';
  document.getElementById('pbar1').style.background = '#e5e7eb';
  window.scrollTo({top:0, behavior:'smooth'});
}

// ── Payment method selector ──────────────────────────────────
function selectPayment(method, el) {
  document.querySelectorAll('.pay-option').forEach(o => o.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('cardForm').classList.add('hidden');
  document.getElementById('fpxForm').classList.add('hidden');
  document.getElementById('ewalletForm').classList.add('hidden');
  if (method==='card')     document.getElementById('cardForm').classList.remove('hidden');
  if (method==='fpx')      document.getElementById('fpxForm').classList.remove('hidden');
  if (method==='ewallet')  document.getElementById('ewalletForm').classList.remove('hidden');
  document.getElementById('paymentMethodField').value = method;
}

// ── Process payment → submit form ───────────────────────────
function processPayment() {
  var btn     = document.getElementById('payBtn');
  var btnText = document.getElementById('payBtnText');
  var spinner = document.getElementById('paySpinner');

  // Card validation if card selected
  var method = document.getElementById('paymentMethodField').value;
  if (method === 'card') {
    var valid = true;
    function reqCard(id, errId, msg) {
      var el = document.getElementById(id);
      var err = document.getElementById(errId);
      if (!el || !el.value.trim()) {
        if (err) { err.style.display='flex'; err.querySelector('span').textContent=msg; }
        valid = false;
      } else { if (err) err.style.display='none'; }
    }
    reqCard('cardNumber', 'err_cardNumber', 'Card number is required.');
    reqCard('cardName',   'err_cardName',   'Cardholder name is required.');
    reqCard('cardExpiry', 'err_cardExpiry', 'Expiry date is required.');
    reqCard('cardCVV',    'err_cardCVV',    'CVV is required.');
    if (!valid) return;
  }

  // Disable button, show spinner
  if (btn)     btn.disabled = true;
  if (btnText) btnText.textContent = 'Processing...';
  if (spinner) spinner.classList.remove('hidden');

  // Submit the form (goes to enrolmentProcess.php)
  document.getElementById('enrolForm').submit();
}

// ── Card number formatter ────────────────────────────────────
function formatCardNumber(input) {
  var v = input.value.replace(/\D/g,'').substring(0,16);
  input.value = v.match(/.{1,4}/g)?.join(' ') || v;
  document.getElementById('ccPreviewNum').textContent = input.value || '•••• •••• •••• ••••';
}

function formatExpiry(input) {
  var v = input.value.replace(/\D/g,'');
  if (v.length >= 3) v = v.substring(0,2) + '/' + v.substring(2,4);
  input.value = v;
}

function updateCardPreview() {
  var n = document.getElementById('cardNumber');
  document.getElementById('ccPreviewNum').textContent = n?.value || '•••• •••• •••• ••••';
}

// ── Promo code ───────────────────────────────────────────────
function applyPromo() {
  var code = document.getElementById('promoCode')?.value?.trim().toUpperCase();
  var msg  = document.getElementById('promoMsg');
  if (!msg) return;
  if (code === 'EMS25') {
    msg.textContent = ' Promo applied! 25% discount activated.';
    msg.className   = 'text-xs mt-1 text-green-600';
  } else {
    msg.textContent = ' Invalid promo code.';
    msg.className   = 'text-xs mt-1 text-red-500';
  }
  msg.classList.remove('hidden');
}
</script>

</body>
</html>