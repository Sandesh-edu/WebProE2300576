<?php
// ============================================================
// validation/loginProcess.php
// Handles POST from validation/login.php
// Lives in: EMS/validation/loginProcess.php
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$email    = strtolower(trim($_POST['email']    ?? ''));
$password = $_POST['password']                ?? '';
// login.php sends role as: 'learner' | 'provider' | 'admin'
$role     = $_POST['role']                    ?? 'learner';
$remember = !empty($_POST['remember']);

// ── Validation ───────────────────────────────────────────────
$errors = [];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
if (empty($password))                           $errors[] = 'Password is required.';
if (!in_array($role, ['learner','provider','admin'])) $errors[] = 'Invalid role.';

if (!empty($errors)) {
    $_SESSION['login_errors'] = $errors;
    $_SESSION['login_old']    = ['email' => $email, 'role' => $role];
    header('Location: login.php');
    exit;
}

// ── PROVIDER login (providers table) ─────────────────────────
if ($role === 'provider') {
    $stmt = $pdo->prepare(
        "SELECT provider_id, org_name, password, status
         FROM providers WHERE login_email = ? LIMIT 1"
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $_SESSION['login_errors'] = ['Invalid email or password.'];
        $_SESSION['login_old']    = ['email' => $email, 'role' => $role];
        header('Location: login.php');
        exit;
    }
    if ($user['status'] === 'pending') {
        $_SESSION['login_errors'] = ['Your account is pending Ministry approval.'];
        $_SESSION['login_old']    = ['email' => $email, 'role' => $role];
        header('Location: login.php');
        exit;
    }
    if ($user['status'] === 'rejected') {
        $_SESSION['login_errors'] = ['Your application was rejected. Contact support@eduskill.gov.my.'];
        $_SESSION['login_old']    = ['email' => $email, 'role' => $role];
        header('Location: login.php');
        exit;
    }

    // Set provider session
    $_SESSION['provider_id']   = $user['provider_id'];
    $_SESSION['provider_name'] = $user['org_name'];
    $_SESSION['role']          = 'provider';

    // Remember Me
    if ($remember) {
        setcookie('remember_token', bin2hex(random_bytes(32)),
            time() + (30 * 86400), '/', '', false, true);
    }

    header('Location: ../provider/providerdashboard.php');
    exit;
}

// ── LEARNER or OFFICER login (users table) ────────────────────
$stmt = $pdo->prepare(
    "SELECT user_id, full_name, password, role, is_active
     FROM users WHERE email = ? LIMIT 1"
);
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['login_errors'] = ['Invalid email or password.'];
    $_SESSION['login_old']    = ['email' => $email, 'role' => $role];
    header('Location: login.php');
    exit;
}
if (!$user['is_active']) {
    $_SESSION['login_errors'] = ['This account has been deactivated.'];
    $_SESSION['login_old']    = ['email' => $email, 'role' => $role];
    header('Location: login.php');
    exit;
}

// Form sends 'admin' but DB stores 'officer' — map them
$expectedDbRole = ($role === 'admin') ? 'officer' : $role;
if ($user['role'] !== $expectedDbRole) {
    $_SESSION['login_errors'] = ['Wrong tab selected. Please choose the correct role tab.'];
    $_SESSION['login_old']    = ['email' => $email, 'role' => $role];
    header('Location: login.php');
    exit;
}

// Set session
$_SESSION['user_id']   = $user['user_id'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['role']      = $user['role'];

// Remember Me
if ($remember) {
    setcookie('remember_token', bin2hex(random_bytes(32)),
        time() + (30 * 86400), '/', '', false, true);
}

// Redirect
if ($user['role'] === 'officer') {
    header('Location: ../admin/admindashboard.php');
} else {
    header('Location: ../learner/browsecourse.php');
}
exit;