<?php
// ============================================================
// enrolmentProcess.php
// AJAX endpoint called from Enrolment.php after payment step.
//
// POST fields:
//   course_id, fullName, icNumber, enrolEmail,
//   enrolPhone, employStatus, paymentMethod
// Returns: JSON { success, payment_ref, redirect }
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

requireLogin('learner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: browsecourse.php');
    exit;
}

$user_id       = (int)$_SESSION['user_id'];
$course_id     = (int)($_POST['course_id']    ?? 0);
$full_name     = sanitize($_POST['fullName']  ?? '');
$ic_number     = sanitize($_POST['icNumber']  ?? '');
$email         = strtolower(trim($_POST['enrolEmail']  ?? ''));
$phone         = trim($_POST['enrolPhone']    ?? '');
$employ_status = sanitize($_POST['employStatus'] ?? '');
$pay_method    = $_POST['paymentMethod']      ?? 'card';

// ── Validation ──────────────────────────────────────────────
$errors = [];

if (strlen($full_name) < 3)                                   $errors[] = 'Full name must be at least 3 characters.';
if (strlen($ic_number) < 6)                                   $errors[] = 'Enter a valid IC or passport number.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))               $errors[] = 'Enter a valid email address.';
if (strlen(preg_replace('/[\s\-\+]/', '', $phone)) < 8)
                                                              $errors[] = 'Enter a valid phone number (min 8 digits).';
if ($course_id <= 0)                                          $errors[] = 'Invalid course.';
if (!in_array($pay_method, ['card', 'fpx', 'ewallet']))       $errors[] = 'Invalid payment method.';

if (!empty($errors)) {
    $_SESSION['enrol_errors'] = $errors;
    header('Location: enrolment.php?course_id=' . $course_id);
    exit;
}

// ── Check course exists and is published ─────────────────────
$stmt = $pdo->prepare(
    "SELECT course_id, title, price
     FROM courses
     WHERE course_id = ? AND status = 'published'
     LIMIT 1"
);
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: browsecourse.php?error=course_not_found');
    exit;
}

// ── Check if learner already enrolled ───────────────────────
$stmt = $pdo->prepare(
    "SELECT enrolment_id FROM enrolments
     WHERE user_id = ? AND course_id = ?
     LIMIT 1"
);
$stmt->execute([$user_id, $course_id]);
if ($stmt->fetch()) {
    // Already enrolled - redirect to receipt
    $existing = $pdo->prepare("SELECT payment_ref FROM enrolments WHERE user_id=? AND course_id=? LIMIT 1");
    $existing->execute([$user_id, $course_id]);
    $row = $existing->fetch();
    header('Location: receipt.php?ref=' . urlencode($row['payment_ref'] ?? ''));
    exit;
}

// ── Simulate payment ─────────────────────────────────────────
// In production: POST to payment gateway (Billplz, iPay88, Stripe)
// and only create the enrolment record AFTER gateway confirms payment.
$payment_ref = 'EMS-' . strtoupper(bin2hex(random_bytes(5)));
$amount_paid = $course['price'];

// ── Insert enrolment record ──────────────────────────────────
$stmt = $pdo->prepare("
    INSERT INTO enrolments
        (user_id, course_id, full_name, ic_number, email,
         phone, employ_status, status, amount_paid, payment_ref, payment_method)
    VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, ?, ?)
");
$stmt->execute([
    $user_id,
    $course_id,
    $full_name,
    $ic_number,
    $email,
    $phone,
    $employ_status,
    $amount_paid,
    $payment_ref,
    $pay_method,
]);

$enrolment_id = (int)$pdo->lastInsertId();

// ── Send receipt email ────────────────────────────────────────
$subject = 'EduSkill EMS — Enrolment Confirmed: ' . $course['title'];
$body    = "Dear {$full_name},\n\n"
         . "Your enrolment in \"{$course['title']}\" is confirmed.\n\n"
         . "Reference Number : {$payment_ref}\n"
         . "Amount Paid      : RM " . number_format($amount_paid, 2) . "\n"
         . "Payment Method   : " . strtoupper($pay_method) . "\n\n"
         . "Thank you for learning with EduSkill EMS!\n\n"
         . "EduSkill EMS Team";

mail($email, $subject, $body, "From: noreply@eduskill.gov.my\r\nContent-Type: text/plain; charset=UTF-8");

// Redirect to receipt
header('Location: receipt.php?ref=' . urlencode($payment_ref));
exit;