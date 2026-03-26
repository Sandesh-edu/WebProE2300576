<?php
// ============================================================
// PHP TOP BLOCK — paste at top of settings.php
// Works for both providers and officers (role-aware)
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

if (!isLoggedIn()) {
    header('Location: ../validation/login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';

// ── Fetch current user profile ────────────────────────────────
if ($role === 'provider') {
    $pid  = (int)$_SESSION['provider_id'];
    $stmt = $pdo->prepare("
        SELECT org_name AS display_name, contact_name AS full_name,
               login_email AS email, phone, address
        FROM providers WHERE provider_id = ?
    ");
    $stmt->execute([$pid]);
} else {
    $uid  = (int)$_SESSION['user_id'];
    $stmt = $pdo->prepare("
        SELECT full_name AS display_name, full_name, email, phone, '' AS address
        FROM users WHERE user_id = ?
    ");
    $stmt->execute([$uid]);
}

$profile = $stmt->fetch();

// ── Handle profile update POST ────────────────────────────────
$success_msg = '';
$error_msg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // ── Update profile ────────────────────────────────────────
    if ($_POST['action'] === 'update_profile') {
        $phone = trim($_POST['phone'] ?? '');

        if ($role === 'provider') {
            $contact_name = sanitize($_POST['contact_name'] ?? '');
            $address      = sanitize($_POST['address']      ?? '');
            $stmt = $pdo->prepare("
                UPDATE providers SET contact_name=?, phone=?, address=? WHERE provider_id=?
            ");
            $stmt->execute([$contact_name, $phone, $address, $pid]);
            $_SESSION['provider_name'] = $profile['display_name'];
        } else {
            $full_name = sanitize($_POST['full_name'] ?? '');
            $stmt = $pdo->prepare("
                UPDATE users SET full_name=?, phone=? WHERE user_id=?
            ");
            $stmt->execute([$full_name, $phone, $uid]);
            $_SESSION['user_name'] = $full_name;
        }
        $success_msg = 'Profile updated successfully!';
    }

    // ── Change password ───────────────────────────────────────
    if ($_POST['action'] === 'change_password') {
        $current_pw  = $_POST['current_password']  ?? '';
        $new_pw      = $_POST['new_password']       ?? '';
        $confirm_pw  = $_POST['confirm_password']   ?? '';

        // Fetch current hash
        if ($role === 'provider') {
            $stmt = $pdo->prepare("SELECT password FROM providers WHERE provider_id=?");
            $stmt->execute([$pid]);
        } else {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id=?");
            $stmt->execute([$uid]);
        }
        $row = $stmt->fetch();

        if (!password_verify($current_pw, $row['password'])) {
            $error_msg = 'Current password is incorrect.';
        } elseif (strlen($new_pw) < 8 || !preg_match('/[A-Z]/', $new_pw) || !preg_match('/[0-9]/', $new_pw)) {
            $error_msg = 'New password must be at least 8 characters with an uppercase letter and a number.';
        } elseif ($new_pw !== $confirm_pw) {
            $error_msg = 'New passwords do not match.';
        } else {
            $hash = password_hash($new_pw, PASSWORD_BCRYPT, ['cost' => 12]);
            if ($role === 'provider') {
                $stmt = $pdo->prepare("UPDATE providers SET password=? WHERE provider_id=?");
                $stmt->execute([$hash, $pid]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET password=? WHERE user_id=?");
                $stmt->execute([$hash, $uid]);
            }
            $success_msg = 'Password changed successfully!';
        }
    }

    // Re-fetch profile after update
    if ($role === 'provider') {
        $stmt = $pdo->prepare("SELECT org_name AS display_name, contact_name AS full_name, login_email AS email, phone, address FROM providers WHERE provider_id=?");
        $stmt->execute([$pid]);
    } else {
        $stmt = $pdo->prepare("SELECT full_name AS display_name, full_name, email, phone, '' AS address FROM users WHERE user_id=?");
        $stmt->execute([$uid]);
    }
    $profile = $stmt->fetch();
}

// Use in HTML:
// $profile['full_name']  → first/last name inputs
// $profile['email']      → email (readonly)
// $profile['phone']      → phone input
// $profile['address']    → address input (providers only)
// $success_msg           → show green toast/alert if not empty
// $error_msg             → show red toast/alert if not empty
//
// Profile form: method="POST" action="settings.php"
//   <input type="hidden" name="action" value="update_profile">
// Password form: method="POST" action="settings.php"
//   <input type="hidden" name="action" value="change_password">
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Settings - EduSkill EMS</title>
  <script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/Pramisha_Sandesh.css"/>
  <script src="../assets/js/Pramisha_Sandesh.js" defer></script>
</head>
<body style="font-family:Inter,sans-serif">

<aside class="sidebar">
  <div class="sidebar-brand">
    <img src="../assets/images/edulogo.jpg" alt="EMS" class="w-9 h-9 rounded-lg object-cover flex-shrink-0">
    <div>
      <h5 class="fw-bold mb-0 text-white text-sm">EduSkill EMS</h5>
      <small style="color:rgba(255,255,255,0.45);font-size:11px">Ministry Portal</small>
    </div>
  </div>
  <nav class="py-3">
    <a href="../admin/adminDashboard.php"    class="nav-item"><i class="fas fa-th-large"></i><span>Dashboard</span></a>
    <a href="../admin/adminApproval.php"     class="nav-item"><i class="fas fa-user-check"></i><span>Provider Approvals</span><span class="nav-badge">8</span></a>
    <a href="../admin/learnerManagement.php" class="nav-item"><i class="fas fa-users"></i><span>Learner Management</span></a>
    <a href="../admin/analyticsReport.php"   class="nav-item"><i class="fas fa-chart-line"></i><span>Analytics & Reports</span></a>
    <a href="settings.php"          class="nav-item active"><i class="fas fa-cog"></i><span>Settings</span></a>
  </nav>
  <div class="sidebar-user mt-auto">
    <img src="../assets/images/profile2.png" alt="Officer" class="w-9 h-9 rounded-full object-cover flex-shrink-0">
    <div>
      <p class="text-white text-sm font-semibold mb-0">Alex Morgan</p>
      <p style="color:rgba(255,255,255,0.45);font-size:11px;margin:0">Senior Officer</p>
    </div>
  </div>
</aside>

<main class="main-content">
  <header class="top-header">
    <div class="container-fluid px-4">
      <div class="d-flex justify-content-between align-items-center h-100">
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-light d-lg-none" id="sidebarToggle"><i class="fas fa-bars"></i></button>
          <div>
            <h4 class="mb-0 fw-bold" style="color:#134e4a">Settings</h4>
            <small style="color:#64748b">Manage your account and preferences</small>
          </div>
        </div>
        <a href="../validation/logout.php" class="btn btn-outline-danger btn-sm"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
      </div>
    </div>
  </header>

  <div class="p-4 max-w-3xl">

    <!-- Profile Settings -->
    <div class="chart-card mb-4">
      <div class="d-flex align-items-center gap-3 mb-4">
        <img src="../assets/images/profile2.png" alt="Profile" style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:3px solid #ccfbf1">
        <div>
          <h5 class="fw-bold mb-0" style="color:#134e4a">Profile Information</h5>
          <small style="color:#64748b">Update your account details</small>
        </div>
      </div>
      <form id="profileForm">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label-custom">First Name</label>
            <input type="text" class="input-field" value="Alex"/>
          </div>
          <div class="col-md-6">
            <label class="form-label-custom">Last Name</label>
            <input type="text" class="input-field" value="Morgan"/>
          </div>
          <div class="col-md-6">
            <label class="form-label-custom">Email Address</label>
            <input type="email" class="input-field" value="alex.morgan@kpk.gov.my"/>
          </div>
          <div class="col-md-6">
            <label class="form-label-custom">Phone Number</label>
            <input type="tel" class="input-field" value="+60 12-345 6789"/>
          </div>
          <div class="col-12">
            <label class="form-label-custom">Role</label>
            <input type="text" class="input-field" value="Senior Ministry Officer" readonly style="background:#f8fafc;cursor:not-allowed"/>
          </div>
        </div>
        <div class="mt-4">
          <button type="button" onclick="saveProfile()" class="btn-primary-custom">
            <i class="fas fa-save me-2"></i>Save Changes
          </button>
        </div>
      </form>
    </div>

    <!-- Change Password -->
    <div class="chart-card mb-4">
      <h5 class="fw-bold mb-4" style="color:#134e4a"><i class="fas fa-lock me-2" style="color:#0f766e"></i>Change Password</h5>
      <form id="passwordForm">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label-custom">Current Password</label>
            <input type="password" id="currentPw" class="input-field" placeholder="Enter current password"/>
          </div>
          <div class="col-md-6">
            <label class="form-label-custom">New Password</label>
            <input type="password" id="newPw" class="input-field" placeholder="Min 8 chars" oninput="checkPasswordStrength(this.value)"/>
            <div class="strength-bar mt-2" id="strengthBar">
              <span id="bar1"></span><span id="bar2"></span><span id="bar3"></span><span id="bar4"></span>
            </div>
            <p class="text-xs mt-1" id="strengthLabel" style="color:#94a3b8">Enter a password</p>
          </div>
          <div class="col-md-6">
            <label class="form-label-custom">Confirm New Password</label>
            <input type="password" id="confirmPw" class="input-field" placeholder="Repeat new password"/>
            <p class="err-msg" id="err_confirmPw"><i class="fas fa-exclamation-circle"></i><span>Passwords do not match.</span></p>
          </div>
        </div>
        <div class="mt-4">
          <button type="button" onclick="changePassword()" class="btn-primary-custom">
            <i class="fas fa-key me-2"></i>Update Password
          </button>
        </div>
      </form>
    </div>

    <!-- Danger Zone -->
    <div class="chart-card" style="border:1px solid #fee2e2">
      <h5 class="fw-bold mb-2" style="color:#dc2626"><i class="fas fa-exclamation-triangle me-2"></i>Logout</h5>
      <p style="color:#64748b;font-size:14px" class="mb-3">Sign out of your account securely.</p>
      <a href="../validation/logout.php" class="btn-danger-custom inline-flex items-center gap-2">
        <i class="fas fa-sign-out-alt"></i>Logout Now
      </a>
    </div>

  </div>
</main>

<script>
function saveProfile() {
  showToast('Profile saved successfully!', 'success');
}
function changePassword() {
  const np = document.getElementById('newPw').value;
  const cp = document.getElementById('confirmPw').value;
  if (!np || np.length < 8) { showToast('Password must be at least 8 characters.', 'error'); return; }
  if (np !== cp) {
    document.getElementById('err_confirmPw').classList.add('show');
    return;
  }
  document.getElementById('err_confirmPw').classList.remove('show');
  showToast('Password updated successfully!', 'success');
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>