<?php
require_once '../includes/session.php';
if (isLoggedIn()) { header('Location: ../index.php'); exit; }
$reg_errors  = $_SESSION['register_errors']  ?? [];
$reg_success = $_SESSION['register_success'] ?? '';
$reg_old     = $_SESSION['register_old']     ?? [];
unset($_SESSION['register_errors'], $_SESSION['register_success'], $_SESSION['register_old']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
</head>
<body class="bg-gray-50 min-h-screen py-10 px-4" style="font-family:Inter,sans-serif">

<div class="max-w-xl mx-auto">

  <!-- Logo -->
  <div class="text-center mb-8">
    <a href="../index.php" class="inline-flex items-center gap-2 justify-center">
      <img src="../assets/images/edulogo.jpg" alt="EduSkill EMS" class="h-10 w-10 rounded-xl object-cover shadow-sm">
      <span class="font-bold text-2xl" style="color:#134e4a">EduSkill <span style="color:#64748b;font-weight:400">EMS</span></span>
    </a>
    <p class="text-gray-500 mt-2 text-sm">Create your account</p>
  </div>

  <?php if (!empty($reg_errors)): ?>
  <div class="bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-xl mb-4 flex items-start gap-2">
    <i class="fas fa-exclamation-circle mt-0.5 flex-shrink-0"></i>
    <span><?= htmlspecialchars(implode(' ', $reg_errors)) ?></span>
  </div>
  <?php endif; ?>

  <?php if ($reg_success): ?>
  <div class="bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3 rounded-xl mb-4 flex items-start gap-2">
    <i class="fas fa-check-circle mt-0.5 flex-shrink-0"></i>
    <span><?= htmlspecialchars($reg_success) ?></span>
  </div>
  <?php endif; ?>

  <!-- Role selector tabs -->
  <div class="bg-white rounded-2xl auth-card p-8">

    <div class="flex rounded-xl overflow-hidden border border-gray-200 mb-6">
      <button type="button" onclick="switchRegRole('learner')" id="roleTabLearner"
        class="flex-1 py-3 text-sm font-semibold transition role-tab-active"
        style="background:#0f766e;color:white">
        <i class="fas fa-user-graduate mr-2"></i>Learner
      </button>
      <button type="button" onclick="switchRegRole('provider')" id="roleTabProvider"
        class="flex-1 py-3 text-sm font-semibold transition"
        style="background:white;color:#64748b">
        <i class="fas fa-building mr-2"></i>Training Provider
      </button>
    </div>

    <!-- ══ LEARNER REGISTRATION FORM ══════════════════════════ -->
    <div id="learnerForm">
      <h2 class="text-lg font-bold text-gray-900 mb-1">Create Learner Account</h2>
      <p class="text-gray-500 text-sm mb-6">Start learning today. Free to join.</p>

      <form method="POST" action="registerProcess.php" novalidate
            onsubmit="return validateLearnerForm(event)">
        <input type="hidden" name="reg_type" value="learner">

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Full Name <span class="text-red-500">*</span></label>
          <input type="text" name="full_name" id="l_full_name"
            class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:border-transparent"
            placeholder="Ahmad Bin Razali"
            value="<?= htmlspecialchars($reg_old['full_name'] ?? '') ?>">
          <p class="text-red-500 text-xs mt-1 hidden" id="err_l_full_name">Full name is required.</p>
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Email Address <span class="text-red-500">*</span></label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400"><i class="fas fa-envelope text-sm"></i></span>
            <input type="email" name="email" id="l_email"
              class="w-full pl-10 px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2"
              placeholder="you@example.com"
              value="<?= htmlspecialchars($reg_old['email'] ?? '') ?>">
          </div>
          <p class="text-red-500 text-xs mt-1 hidden" id="err_l_email">Enter a valid email address.</p>
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
          <input type="tel" name="phone" id="l_phone"
            class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2"
            placeholder="012-3456789"
            value="<?= htmlspecialchars($reg_old['phone'] ?? '') ?>">
        </div>


        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Password <span class="text-red-500">*</span></label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400"><i class="fas fa-lock text-sm"></i></span>
            <input type="password" name="password" id="l_password"
              class="w-full pl-10 pr-10 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2"
              placeholder="Min 8 characters">
            <button type="button" onclick="toggleField('l_password','l_eye')"
              class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
              <i class="fas fa-eye text-sm" id="l_eye"></i>
            </button>
          </div>
          <p class="text-red-500 text-xs mt-1 hidden" id="err_l_password">Password must be at least 8 characters.</p>
        </div>

        <div class="mb-6">
          <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password <span class="text-red-500">*</span></label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400"><i class="fas fa-lock text-sm"></i></span>
            <input type="password" name="confirm_password" id="l_confirm"
              class="w-full pl-10 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50 focus:outline-none focus:ring-2"
              placeholder="Re-enter password">
          </div>
          <p class="text-red-500 text-xs mt-1 hidden" id="err_l_confirm">Passwords do not match.</p>
        </div>

        <button type="submit" class="w-full text-white font-semibold py-3 rounded-xl transition"
          style="background:#0f766e">
          <i class="fas fa-user-plus mr-2"></i>Create Learner Account
        </button>
      </form>
    </div>

    <!-- ══ PROVIDER REGISTRATION FORM ═════════════════════════ -->
    <div id="providerForm" class="hidden">
      <h2 class="text-lg font-bold text-gray-900 mb-1">Register Training Organisation</h2>
      <p class="text-gray-500 text-sm mb-6">Your application will be reviewed by a Ministry Officer (3–5 days).</p>

      <!-- Step indicator -->
      <div class="flex items-center mb-6">
        <?php for($s=1;$s<=4;$s++): ?>
        <div class="flex flex-col items-center">
          <div id="pdot<?=$s?>" class="w-8 h-8 rounded-full border-2 flex items-center justify-center text-sm font-bold transition
            <?= $s===1 ? '' : '' ?>" style="<?= $s===1 ? 'border-color:#0f766e;color:#0f766e' : 'border-color:#d1d5db;color:#9ca3af' ?>">
            <?=$s?>
          </div>
          <span class="text-xs text-gray-500 mt-1"><?= ['Org','Contact','Docs','Account'][$s-1] ?></span>
        </div>
        <?php if($s<4): ?>
        <div class="flex-1 h-px mx-2" id="pline<?=$s?>" style="background:#e5e7eb"></div>
        <?php endif; ?>
        <?php endfor; ?>
      </div>

      <form method="POST" action="registerProcess.php" enctype="multipart/form-data"
            id="providerRegForm" novalidate>
        <input type="hidden" name="reg_type" value="provider">

        <!-- STEP 1: Organisation -->
        <div id="pstep1">
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Organisation Name <span class="text-red-500">*</span></label>
            <input type="text" name="org_name" id="org_name"
              class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"
              placeholder="TechSkills Academy Sdn Bhd"
              value="<?= htmlspecialchars($reg_old['org_name'] ?? '') ?>">
            <p class="text-red-500 text-xs mt-1 hidden" id="err_org_name">Required.</p>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Registration Number <span class="text-red-500">*</span></label>
            <input type="text" name="reg_number" id="reg_number"
              class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"
              placeholder="202301012345"
              value="<?= htmlspecialchars($reg_old['reg_number'] ?? '') ?>">
            <p class="text-red-500 text-xs mt-1 hidden" id="err_reg_number">Required.</p>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Organisation Type <span class="text-red-500">*</span></label>
            <select name="org_type" id="org_type" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50">
              <option value="">-- Select Type --</option>
              <option value="Private Training Institution" <?= ($reg_old['org_type']??'')==='Private Training Institution'?'selected':'' ?>>Private Training Institution</option>
              <option value="Vocational Training Institute"  <?= ($reg_old['org_type']??'')==='Vocational Training Institute'?'selected':'' ?>>Vocational Training Institute</option>
              <option value="Short Course Provider"          <?= ($reg_old['org_type']??'')==='Short Course Provider'?'selected':'' ?>>Short Course Provider</option>
              <option value="Language School"                <?= ($reg_old['org_type']??'')==='Language School'?'selected':'' ?>>Language School</option>
              <option value="Agricultural Training Provider" <?= ($reg_old['org_type']??'')==='Agricultural Training Provider'?'selected':'' ?>>Agricultural Training Provider</option>
              <option value="Other"                          <?= ($reg_old['org_type']??'')==='Other'?'selected':'' ?>>Other</option>
            </select>
            <p class="text-red-500 text-xs mt-1 hidden" id="err_org_type">Required.</p>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Organisation Profile <span class="text-red-500">*</span></label>
            <textarea name="org_profile" id="org_profile" rows="3" maxlength="500"
              class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50 resize-none"
              placeholder="Briefly describe your organisation (min 20 characters)..."><?= htmlspecialchars($reg_old['org_profile'] ?? '') ?></textarea>
            <p class="text-red-500 text-xs mt-1 hidden" id="err_org_profile">Min 20 characters.</p>
          </div>
          <button type="button" onclick="pNext(1)"
            class="w-full text-white font-semibold py-3 rounded-xl" style="background:#0f766e">
            Next: Contact Details <i class="fas fa-arrow-right ml-2"></i>
          </button>
        </div>

        <!-- STEP 2: Contact -->
        <div id="pstep2" class="hidden">
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">First Name <span class="text-red-500">*</span></label>
              <input type="text" name="first_name" id="first_name"
                class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"
                placeholder="Ahmad" value="<?= htmlspecialchars($reg_old['first_name'] ?? '') ?>">
              <p class="text-red-500 text-xs mt-1 hidden" id="err_first_name">Required.</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Last Name <span class="text-red-500">*</span></label>
              <input type="text" name="last_name" id="last_name"
                class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"
                placeholder="Razali" value="<?= htmlspecialchars($reg_old['last_name'] ?? '') ?>">
              <p class="text-red-500 text-xs mt-1 hidden" id="err_last_name">Required.</p>
            </div>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
            <input type="tel" name="phone" id="p_phone"
              class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"
              placeholder="012-3456789" value="<?= htmlspecialchars($reg_old['phone'] ?? '') ?>">
            <p class="text-red-500 text-xs mt-1 hidden" id="err_phone">Enter a valid phone number.</p>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Email <span class="text-red-500">*</span></label>
            <input type="email" name="contact_email" id="contact_email"
              class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"
              placeholder="contact@org.com" value="<?= htmlspecialchars($reg_old['contact_email'] ?? '') ?>">
            <p class="text-red-500 text-xs mt-1 hidden" id="err_contact_email">Enter a valid email.</p>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Business Address <span class="text-red-500">*</span></label>
            <textarea name="address" id="address" rows="2"
              class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50 resize-none"
              placeholder="No. 1, Jalan Teknologi, 63000 Cyberjaya, Selangor"><?= htmlspecialchars($reg_old['address'] ?? '') ?></textarea>
            <p class="text-red-500 text-xs mt-1 hidden" id="err_address">Address is required.</p>
          </div>
          <div class="flex gap-3">
            <button type="button" onclick="pBack(2)"
              class="flex-1 py-3 rounded-xl border border-gray-300 text-gray-600 text-sm font-semibold hover:bg-gray-50">
              <i class="fas fa-arrow-left mr-2"></i>Back
            </button>
            <button type="button" onclick="pNext(2)"
              class="flex-1 text-white font-semibold py-3 rounded-xl" style="background:#0f766e">
              Next: Documents <i class="fas fa-arrow-right ml-2"></i>
            </button>
          </div>
        </div>

        <!-- STEP 3: Documents -->
        <div id="pstep3" class="hidden">
          <div class="mb-5">
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              Company Registration Certificate <span class="text-red-500">*</span>
            </label>
            <label for="doc_reg" class="flex flex-col items-center justify-center p-8 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-teal-500 hover:bg-teal-50 transition" id="dropZone1">
              <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
              <p class="text-sm text-gray-500">Click to browse or drag & drop</p>
              <p class="text-xs text-gray-400 mt-1">PDF, JPG, PNG — max 5MB</p>
              <p id="fileName1" class="text-sm font-medium mt-2" style="color:#0f766e"></p>
            </label>
            <input type="file" id="doc_reg" name="doc_reg" accept=".pdf,.jpg,.jpeg,.png" class="hidden"
              onchange="showFileName(this,'fileName1','dropZone1')">
            <p class="text-red-500 text-xs mt-1 hidden" id="err_doc_reg">Please upload your registration certificate.</p>
          </div>

          <div class="mb-6">
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              Accreditation Certificate <span class="text-gray-400 font-normal text-xs">(Optional)</span>
            </label>
            <label for="doc_accred" class="flex flex-col items-center justify-center p-8 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-teal-500 hover:bg-teal-50 transition" id="dropZone2">
              <i class="fas fa-certificate text-3xl text-gray-400 mb-2"></i>
              <p class="text-sm text-gray-500">Click to browse or drag & drop</p>
              <p class="text-xs text-gray-400 mt-1">PDF, JPG, PNG — max 5MB</p>
              <p id="fileName2" class="text-sm font-medium mt-2" style="color:#0f766e"></p>
            </label>
            <input type="file" id="doc_accred" name="doc_accred" accept=".pdf,.jpg,.jpeg,.png" class="hidden"
              onchange="showFileName(this,'fileName2','dropZone2')">
          </div>

          <div class="flex gap-3">
            <button type="button" onclick="pBack(3)"
              class="flex-1 py-3 rounded-xl border border-gray-300 text-gray-600 text-sm font-semibold hover:bg-gray-50">
              <i class="fas fa-arrow-left mr-2"></i>Back
            </button>
            <button type="button" onclick="pNext(3)"
              class="flex-1 text-white font-semibold py-3 rounded-xl" style="background:#0f766e">
              Next: Account <i class="fas fa-arrow-right ml-2"></i>
            </button>
          </div>
        </div>

        <!-- STEP 4: Account -->
        <div id="pstep4" class="hidden">
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Login Email <span class="text-red-500">*</span></label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400"><i class="fas fa-envelope text-sm"></i></span>
              <input type="email" name="login_email" id="login_email"
                class="w-full pl-10 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"
                placeholder="provider@org.com"
                value="<?= htmlspecialchars($reg_old['login_email'] ?? '') ?>">
            </div>
            <p class="text-red-500 text-xs mt-1 hidden" id="err_login_email">Enter a valid email.</p>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Password <span class="text-red-500">*</span></label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400"><i class="fas fa-lock text-sm"></i></span>
              <input type="password" name="reg_password" id="reg_password"
                class="w-full pl-10 pr-10 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"
                placeholder="Min 8 chars, 1 uppercase, 1 number"
                oninput="updateStrength(this.value)">
              <button type="button" onclick="toggleField('reg_password','p_eye')"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400">
                <i class="fas fa-eye text-sm" id="p_eye"></i>
              </button>
            </div>
            <!-- Strength bar -->
            <div class="flex gap-1 mt-2">
              <span id="sb1" class="h-1 flex-1 rounded bg-gray-200 transition-colors"></span>
              <span id="sb2" class="h-1 flex-1 rounded bg-gray-200 transition-colors"></span>
              <span id="sb3" class="h-1 flex-1 rounded bg-gray-200 transition-colors"></span>
              <span id="sb4" class="h-1 flex-1 rounded bg-gray-200 transition-colors"></span>
            </div>
            <p class="text-xs text-gray-400 mt-1" id="strengthLabel">Enter a password</p>
            <p class="text-red-500 text-xs mt-1 hidden" id="err_reg_password">Password too weak.</p>
          </div>
          <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password <span class="text-red-500">*</span></label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400"><i class="fas fa-lock text-sm"></i></span>
              <input type="password" name="confirm_password" id="p_confirm"
                class="w-full pl-10 py-2.5 border border-gray-300 rounded-xl text-sm bg-gray-50"
                placeholder="Re-enter password">
            </div>
            <p class="text-red-500 text-xs mt-1 hidden" id="err_p_confirm">Passwords do not match.</p>
          </div>

          <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6 flex gap-3">
            <i class="fas fa-clock text-amber-500 mt-0.5 flex-shrink-0"></i>
            <div>
              <p class="text-sm font-semibold text-amber-800">Your application will be reviewed</p>
              <p class="text-xs text-amber-700 mt-0.5">Status will show as <strong>PENDING</strong> until a Ministry Officer approves it (3–5 business days).</p>
            </div>
          </div>

          <div class="flex gap-3">
            <button type="button" onclick="pBack(4)"
              class="flex-1 py-3 rounded-xl border border-gray-300 text-gray-600 text-sm font-semibold hover:bg-gray-50">
              <i class="fas fa-arrow-left mr-2"></i>Back
            </button>
            <button type="submit" id="providerSubmitBtn"
              class="flex-1 text-white font-semibold py-3 rounded-xl" style="background:#0f766e">
              <i class="fas fa-paper-plane mr-2"></i>Submit Application
            </button>
          </div>
        </div>

      </form>
    </div>

    <p class="text-center text-sm text-gray-500 mt-6">
      Already have an account?
      <a href="login.php" class="font-semibold hover:underline" style="color:#0f766e">Sign In</a>
    </p>

  </div><!-- /card -->
</div><!-- /max-w -->

<script>
// ── Role Tab Switch ─────────────────────────────────────
function switchRegRole(role) {
  var lf = document.getElementById('learnerForm');
  var pf = document.getElementById('providerForm');
  var lt = document.getElementById('roleTabLearner');
  var pt = document.getElementById('roleTabProvider');
  if (role === 'learner') {
    lf.classList.remove('hidden');
    pf.classList.add('hidden');
    lt.style.background = '#0f766e'; lt.style.color = 'white';
    pt.style.background = 'white';   pt.style.color = '#64748b';
  } else {
    lf.classList.add('hidden');
    pf.classList.remove('hidden');
    lt.style.background = 'white';   lt.style.color = '#64748b';
    pt.style.background = '#0f766e'; pt.style.color = 'white';
  }
}

// ── Provider Step Navigation ────────────────────────────
var pCurrentStep = 1;

function pShowStep(n) {
  for (var i = 1; i <= 4; i++) {
    var s = document.getElementById('pstep' + i);
    var d = document.getElementById('pdot' + i);
    var l = document.getElementById('pline' + i);
    if (s) s.classList.toggle('hidden', i !== n);
    if (d) {
      if (i < n) {
        d.style.borderColor = '#0f766e'; d.style.background = '#0f766e'; d.style.color = 'white';
      } else if (i === n) {
        d.style.borderColor = '#0f766e'; d.style.background = 'white'; d.style.color = '#0f766e';
      } else {
        d.style.borderColor = '#d1d5db'; d.style.background = 'white'; d.style.color = '#9ca3af';
      }
    }
    if (l) l.style.background = i < n ? '#0f766e' : '#e5e7eb';
  }
  pCurrentStep = n;
}

function pNext(step) {
  // Validate current step fields
  var valid = true;

  if (step === 1) {
    valid = pRequire('org_name','err_org_name') & pRequire('reg_number','err_reg_number') &
            pRequire('org_type','err_org_type') & pMinLen('org_profile','err_org_profile',20);
  } else if (step === 2) {
    valid = pRequire('first_name','err_first_name') & pRequire('last_name','err_last_name') &
            pRequire('p_phone','err_phone') & pEmail('contact_email','err_contact_email') &
            pRequire('address','err_address');
  } else if (step === 3) {
    var docReg = document.getElementById('doc_reg');
    if (!docReg || !docReg.files.length) {
      document.getElementById('err_doc_reg').classList.remove('hidden');
      valid = false;
    } else {
      document.getElementById('err_doc_reg').classList.add('hidden');
    }
  }

  if (valid) pShowStep(step + 1);
}

function pBack(step) { pShowStep(step - 1); }

// Validation helpers
function pRequire(id, errId) {
  var el = document.getElementById(id);
  var err = document.getElementById(errId);
  var ok = el && el.value.trim() !== '';
  if (err) err.classList.toggle('hidden', ok);
  return ok;
}
function pMinLen(id, errId, min) {
  var el = document.getElementById(id);
  var err = document.getElementById(errId);
  var ok = el && el.value.trim().length >= min;
  if (err) err.classList.toggle('hidden', ok);
  return ok;
}
function pEmail(id, errId) {
  var el = document.getElementById(id);
  var err = document.getElementById(errId);
  var ok = el && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value);
  if (err) err.classList.toggle('hidden', ok);
  return ok;
}

// ── Learner Form Validation ─────────────────────────────
function validateLearnerForm(e) {
  var valid = true;

  function show(id, msg) {
    var el = document.getElementById(id);
    if (el) { el.textContent = msg; el.classList.remove('hidden'); }
    valid = false;
  }
  function hide(id) {
    var el = document.getElementById(id);
    if (el) el.classList.add('hidden');
  }

  var name = document.getElementById('l_full_name');
  if (!name || name.value.trim().length < 2) show('err_l_full_name','Full name is required.');
  else hide('err_l_full_name');

  var email = document.getElementById('l_email');
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) show('err_l_email','Enter a valid email address.');
  else hide('err_l_email');

  var pw = document.getElementById('l_password');
  if (!pw || pw.value.length < 8) show('err_l_password','Password must be at least 8 characters.');
  else hide('err_l_password');

  var cf = document.getElementById('l_confirm');
  if (!cf || cf.value !== pw.value) show('err_l_confirm','Passwords do not match.');
  else hide('err_l_confirm');

  if (!valid) e.preventDefault();
  return valid;
}

// ── File name display ───────────────────────────────────
function showFileName(input, labelId, zoneId) {
  var lbl  = document.getElementById(labelId);
  var zone = document.getElementById(zoneId);
  if (input.files && input.files[0]) {
    lbl.textContent  = '✅ ' + input.files[0].name;
    zone.style.borderColor = '#0f766e';
    zone.style.background  = '#f0fdfa';
  } else {
    lbl.textContent = '';
    zone.style.borderColor = '';
    zone.style.background  = '';
  }
}

// ── Password strength ───────────────────────────────────
function updateStrength(pw) {
  var score = 0;
  if (pw.length >= 8)            score++;
  if (/[A-Z]/.test(pw))          score++;
  if (/[0-9]/.test(pw))          score++;
  if (/[^A-Za-z0-9]/.test(pw))   score++;
  var colors = ['#ef4444','#f97316','#eab308','#22c55e'];
  var labels = ['Weak','Fair','Good','Strong'];
  for (var i = 1; i <= 4; i++) {
    var bar = document.getElementById('sb'+i);
    if (bar) bar.style.background = i <= score ? colors[score-1] : '#e5e7eb';
  }
  var lbl = document.getElementById('strengthLabel');
  if (lbl) lbl.textContent = score > 0 ? labels[score-1] : 'Enter a password';
}

// ── Toggle password visibility ──────────────────────────
function toggleField(inputId, iconId) {
  var inp  = document.getElementById(inputId);
  var icon = document.getElementById(iconId);
  if (!inp) return;
  inp.type = inp.type === 'password' ? 'text' : 'password';
  if (icon) icon.className = inp.type === 'password' ? 'fas fa-eye text-sm' : 'fas fa-eye-slash text-sm';
}

// Show provider tab if URL has ?type=provider
if (window.location.search.indexOf('type=provider') !== -1) {
  switchRegRole('provider');
}
</script>

</body>
</html>