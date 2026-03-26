<?php
// ============================================================
// forgotPassword_process.php
// Handles POST from forgotPassword.php
//
// POST fields: email
// Returns: JSON { success, message }
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request.'], 405);
}

$email = strtolower(trim($_POST['email'] ?? ''));

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'errors' => ['Please enter a valid email address.']]);
}

// ── Look for email in both users and providers tables ────────
$stmt = $pdo->prepare("SELECT user_id, full_name, email FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    // Also check providers table
    $stmt = $pdo->prepare("SELECT provider_id AS user_id, contact_name AS full_name, login_email AS email FROM providers WHERE login_email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
}

// Always return success (security: don't reveal whether email exists)
if (!$user) {
    jsonResponse([
        'success' => true,
        'message' => 'If that email is registered, a reset link has been sent.',
    ]);
}

// ── Generate secure token ─────────────────────────────────
$token   = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

// Store token in session (in production: store in a password_resets DB table)
$_SESSION['pw_reset_token']   = $token;
$_SESSION['pw_reset_email']   = $email;
$_SESSION['pw_reset_expires'] = $expires;

// ── Send reset email ─────────────────────────────────────────
$reset_link = "https://eduskill.gov.my/resetPassword.php?token=" . urlencode($token) . "&email=" . urlencode($email);

$subject = 'EduSkill EMS — Password Reset Request';
$body    = "Dear " . ($user['full_name'] ?? 'User') . ",\n\n"
         . "We received a request to reset your EduSkill EMS password.\n\n"
         . "Click the link below to reset your password (valid for 1 hour):\n"
         . $reset_link . "\n\n"
         . "If you did not request this, please ignore this email.\n\n"
         . "EduSkill EMS Team\n"
         . "Ministry of Human Resources, Malaysia";

mail($email, $subject, $body, "From: noreply@eduskill.gov.my\r\nContent-Type: text/plain; charset=UTF-8");

jsonResponse([
    'success' => true,
    'message' => 'If that email is registered, a reset link has been sent.',
]);