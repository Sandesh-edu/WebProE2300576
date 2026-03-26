<?php
require_once '../includes/session.php';
$success = $_SESSION['forgot_success'] ?? false;
$error   = $_SESSION['forgot_error']   ?? '';
unset($_SESSION['forgot_success'], $_SESSION['forgot_error']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Forgot Password - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <script src="../assets/js/script.js" defer></script>
</head>
<body class="min-h-screen flex items-center justify-center px-4 py-12" style="background:#f8fafc;font-family:Inter,sans-serif">

<div class="w-full max-w-md">

  <!-- Logo -->
  <div class="text-center mb-8">
    <a href="index.php" class="inline-flex items-center gap-2">
      <img src="../assets/images/edulogo.jpg" alt="EduSkill EMS" class="h-10 w-10 rounded-xl object-cover shadow-sm">
      <span class="font-bold text-2xl" style="color:#134e4a">EduSkill <span style="color:#64748b;font-weight:400">EMS</span></span>
    </a>
    <p class="text-sm mt-2" style="color:#64748b">Reset your password</p>
  </div>

  <!-- Card -->
  <div class="auth-card">

    <!-- Success state (hidden by default) -->
    <div id="successState" class="hidden text-center py-4">
      <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:#f0fdfa">
        <i class="fas fa-envelope-open-text text-2xl" style="color:#0f766e"></i>
      </div>
      <h2 class="text-xl font-bold mb-2" style="color:#134e4a">Check your email</h2>
      <p class="text-sm mb-6" style="color:#64748b">We've sent a password reset link to <strong id="sentToEmail"></strong>. Check your inbox and spam folder.</p>
      <a href="login.php" class="btn-primary-custom w-full justify-center">
        <i class="fas fa-arrow-left mr-2"></i> Back to Login
      </a>
    </div>

    <!-- Form state -->
    <div id="formState">
      <h2 class="text-xl font-bold mb-1" style="color:#134e4a">Forgot your password?</h2>
      <p class="text-sm mb-6" style="color:#64748b">Enter your email and we'll send you a reset link.</p>

      <form id="forgotForm" novalidate method="POST" action="../forgotPassword_process.php">
        <div class="mb-5">
          <label class="form-label-custom">Email Address</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-3 flex items-center" style="color:#94a3b8">
              <i class="fas fa-envelope text-sm"></i>
            </span>
            <input type="email" id="resetEmail" name="email"
              class="input-field pl-10"
              placeholder="you@example.com"/>
          </div>
          <p class="err-msg" id="err_resetEmail">
            <i class="fas fa-exclamation-circle"></i><span>Please enter a valid email address.</span>
          </p>
        </div>

        <button type="submit" id="resetBtn"
          class="btn-primary-custom w-full justify-center py-3">
          <span id="resetBtnText"><i class="fas fa-paper-plane mr-2"></i>Send Reset Link</span>
          <i id="resetSpinner" class="fas fa-spinner fa-spin hidden ml-2"></i>
        </button>
      </form>
    </div>

    <!-- Divider -->
    <div class="relative my-6">
      <div class="absolute inset-0 flex items-center"><div class="w-full" style="border-top:1px solid #e2e8f0"></div></div>
      <div class="relative flex justify-center text-xs"><span class="px-3" style="background:white;color:#94a3b8">Remembered it?</span></div>
    </div>

    <a href="login.php" class="block text-center text-sm font-semibold" style="color:#0f766e">
      <i class="fas fa-arrow-left mr-1"></i> Back to Sign In
    </a>

  </div>
</div>

<script>
document.getElementById('forgotForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const email = document.getElementById('resetEmail').value.trim();
  const errEl = document.getElementById('err_resetEmail');
  const re    = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  if (!re.test(email)) {
    errEl.classList.add('show'); return;
  }
  errEl.classList.remove('show');

  const btn     = document.getElementById('resetBtn');
  const txt     = document.getElementById('resetBtnText');
  const spinner = document.getElementById('resetSpinner');
  btn.disabled  = true;
  txt.innerHTML = 'Sending…';
  spinner.classList.remove('hidden');

  // In production: form.submit() to forgotPassword_process.php
  setTimeout(() => {
    document.getElementById('formState').classList.add('hidden');
    document.getElementById('successState').classList.remove('hidden');
    document.getElementById('sentToEmail').textContent = email;
  }, 1400);
});
</script>
</body>
</html>