<?php
require_once '../includes/session.php';

// Read and clear session flash messages
$loginErrors  = $_SESSION['login_errors']  ?? [];
$loginOld     = $_SESSION['login_old']     ?? [];
$loginSuccess = $_SESSION['register_success'] ?? '';
unset($_SESSION['login_errors'], $_SESSION['login_old'], $_SESSION['register_success']);
if (isset($_GET['registered'])) {
    $loginSuccess = $loginSuccess ?: 'Registration successful! You can now log in.';
}

// If already logged in, redirect away
if (isLoggedIn()) {
    $role = $_SESSION['role'] ?? '';
    if ($role === 'officer')  { header('Location: ../admin/admindashboard.php');       exit; }
    if ($role === 'provider') { header('Location: ../provider/providerdashboard.php'); exit; }
    if ($role === 'learner')  { header('Location: ../learner/browsecourse.php');       exit; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css">


  <script>
    tailwind.config = {
      theme: { extend: { fontFamily: { sans: ["Inter","sans-serif"] },
        colors: { brand: { 50:"#f0fdfa",100:"#ccfbf1",500:"#14b8a6",600:"#0f766e",700:"#0f766e",900:"#134e4a" } } } }
    };
  </script>
</head>
<script src="../assets/js/Pramisha_Sandesh.js"></script>
<body class="bg-gray-50 min-h-screen flex items-center justify-center px-4 py-12" style="font-family:Inter,sans-serif">

  <div class="fixed inset-0 overflow-hidden pointer-events-none">
    <div class="absolute -top-40 -right-40 w-80 h-80 bg-teal-100 rounded-full opacity-50 blur-3xl"></div>
    <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-teal-50 rounded-full opacity-70 blur-3xl"></div>
  </div>

  <div class="relative w-full max-w-md">
    <div class="text-center mb-8">
      <a href="../index.php" class="inline-flex items-center gap-2">
        <img src="../assets/images/edulogo.jpg" alt="EduSkill EMS" class="h-10 w-10 rounded-xl object-cover shadow-lg">
        <span class="font-bold text-2xl" style="color:#134e4a">EduSkill <span style="color:#0f766e">EMS</span></span>
      </a>
      <p class="text-gray-500 text-sm mt-2">Your gateway to upskilling</p>
    </div>

    <div class="bg-white rounded-2xl auth-card p-8 border border-gray-100">
      <div class="flex border-b border-gray-200 mb-6">
        <button onclick="switchTab('learner')" id="tab-learner" class="flex-1 pb-3 text-sm tab-active">
          <i class="fas fa-user mr-1"></i> Learner
        </button>
        <button onclick="switchTab('provider')" id="tab-provider" class="flex-1 pb-3 text-sm tab-inactive">
          <i class="fas fa-building mr-1"></i> Provider
        </button>
        <button onclick="switchTab('admin')" id="tab-admin" class="flex-1 pb-3 text-sm tab-inactive">
          <i class="fas fa-shield-alt mr-1"></i> Admin
        </button>
      </div>

      <h2 class="text-xl font-bold text-gray-900 mb-1" id="loginTitle">Welcome back, Learner</h2>
      <p class="text-gray-500 text-sm mb-6">Sign in to continue your learning journey.</p>

      <?php if (!empty($loginSuccess)): ?>
      <div class="bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
        <i class="fas fa-check-circle"></i>
        <span><?= htmlspecialchars($loginSuccess) ?></span>
      </div>
      <?php endif; ?>


      <?php if (!empty($loginErrors)): ?>
      <div id="errorAlert" class="bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-lg mb-4 flex items-start gap-2 error-msg">
        <i class="fas fa-exclamation-circle mt-0.5 flex-shrink-0"></i>
        <span id="errorText"><?= htmlspecialchars(implode(' ', $loginErrors)) ?></span>
      </div>
      <?php else: ?>
      <div id="errorAlert" class="hidden bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-lg mb-4 flex items-center gap-2 error-msg">
        <i class="fas fa-exclamation-circle"></i>
        <span id="errorText">Invalid email or password.</span>
      </div>
      <?php endif; ?>

      <form id="loginForm" method="POST" action="loginProcess.php" novalidate>
        <input type="hidden" name="role" id="roleInput" value="learner"/>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400"><i class="fas fa-envelope text-sm"></i></span>
            <input type="email" id="email" name="email" class="input-field w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg text-sm bg-gray-50" placeholder="you@example.com" value="<?= htmlspecialchars($loginOld['email'] ?? '') ?>"/>
          </div>
          <p class="text-red-500 text-xs mt-1 hidden" id="emailError">Please enter a valid email.</p>
        </div>

        <div class="mb-4">
          <div class="flex justify-between items-center mb-1">
            <label class="block text-sm font-medium text-gray-700">Password</label>
            <a href="forgotPassword.php" class="text-xs text-teal-700 hover:text-teal-800 font-medium">Forgot password?</a>
          </div>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400"><i class="fas fa-lock text-sm"></i></span>
            <input type="password" id="password" name="password" class="input-field w-full pl-10 pr-10 py-2.5 border border-gray-300 rounded-lg text-sm bg-gray-50" placeholder="••••••••"/>
            <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
              <i class="fas fa-eye text-sm" id="eyeIcon"></i>
            </button>
          </div>
          <p class="text-red-500 text-xs mt-1 hidden" id="passwordError">Password is required.</p>
        </div>

        <div class="flex items-center mb-6">
          <input type="checkbox" id="rememberMe" name="remember" class="h-4 w-4 text-teal-700 border-gray-300 rounded"/>
          <label for="rememberMe" class="ml-2 text-sm text-gray-600">Remember me for 30 days</label>
        </div>

        <button type="submit" id="loginBtn" class="btn-primary-custom w-full text-white py-3 rounded-xl font-semibold text-sm">
          <span id="btnText"><i class="fas fa-sign-in-alt mr-2"></i>Sign In</span>
          <span id="btnLoading" class="hidden"><i class="fas fa-spinner fa-spin mr-2"></i>Signing in...</span>
        </button>
      </form>

      <div class="flex items-center gap-3 my-6">
        <div class="flex-1 h-px bg-gray-200"></div>
        <span class="text-xs text-gray-400">New here?</span>
        <div class="flex-1 h-px bg-gray-200"></div>
      </div>

      <p class="text-center text-sm text-gray-600">
        Don't have an account? <a href="Register.php" class="text-teal-700 font-semibold hover:text-teal-800">Register here</a>
      </p>
      <p class="text-center text-sm text-gray-600 mt-2 hidden" id="providerRegNote">
        Want to list courses? <a href="Register.php" class="text-teal-700 font-semibold hover:text-teal-800">Apply as a Provider</a>
      </p>
    </div>

    <p class="text-center mt-6 text-sm text-gray-400">
      <a href="../index.php" class="hover:text-gray-600"><i class="fas fa-arrow-left mr-1"></i>Back to Home</a>
    </p>
  </div>


    <!-- INLINE LOGIN FIX: ensures form submits to PHP regardless of script.js version -->
    <script>
    (function() {
      var form = document.getElementById('loginForm');
      if (!form) return;

      // Remove ALL existing submit event listeners by replacing with clone
      var newForm = form.cloneNode(true);
      form.parentNode.replaceChild(newForm, form);

      // Attach ONE clean submit handler that validates then submits
      newForm.addEventListener('submit', function(e) {
        e.preventDefault();

        var email    = document.getElementById('email');
        var password = document.getElementById('password');
        var emailErr = document.getElementById('emailError');
        var passErr  = document.getElementById('passwordError');
        var valid    = true;

        // Simple validation
        if (!email || !email.value.includes('@')) {
          if (emailErr) { emailErr.textContent = 'Please enter a valid email.'; emailErr.classList.remove('hidden'); }
          valid = false;
        } else {
          if (emailErr) emailErr.classList.add('hidden');
        }

        if (!password || password.value.trim() === '') {
          if (passErr) { passErr.textContent = 'Password is required.'; passErr.classList.remove('hidden'); }
          valid = false;
        } else {
          if (passErr) passErr.classList.add('hidden');
        }

        if (!valid) return;

        // Update button state
        var btn     = document.getElementById('loginBtn');
        var btnText = document.getElementById('btnText');
        if (btn)     btn.disabled = true;
        if (btnText) btnText.textContent = 'Signing in...';

        // Submit to PHP
        newForm.submit();
      });
    })();
    </script>
  </body>
</html>