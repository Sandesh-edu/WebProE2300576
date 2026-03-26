<?php
// ============================================================
// validation/registerProcess.php
// Handles POST from register.php
// Processes both learner and provider registration
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

$reg_type = $_POST['reg_type'] ?? '';

// ============================================================
// LEARNER REGISTRATION
// ============================================================
if ($reg_type === 'learner') {

    $full_name       = sanitize($_POST['full_name']       ?? '');
    $email           = strtolower(trim($_POST['email']    ?? ''));
    $phone           = trim($_POST['phone']               ?? '');
    $password        = $_POST['password']                 ?? '';
    $confirm_pw      = $_POST['confirm_password']         ?? '';

    $errors = [];
    if (strlen($full_name) < 2)                               $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))           $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8)                                $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm_pw)                            $errors[] = 'Passwords do not match.';

    if (!empty($errors)) {
        $_SESSION['register_errors'] = $errors;
        $_SESSION['register_old']    = ['full_name' => $full_name, 'email' => $email,
                                         'phone' => $phone];
        header('Location: register.php');
        exit;
    }

    // Check duplicate email
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $_SESSION['register_errors'] = ['An account with this email already exists.'];
        header('Location: register.php');
        exit;
    }

    // Insert learner
    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare(
        "INSERT INTO users (full_name, email, password, role, phone)
         VALUES (?, ?, ?, 'learner', ?)"
    );
    $stmt->execute([$full_name, $email, $hashed, $phone ?: null]);

    $_SESSION['register_success'] = 'Account created! You can now log in.';
    header('Location: login.php?registered=1');
    exit;
}

// ============================================================
// PROVIDER REGISTRATION
// ============================================================
if ($reg_type === 'provider') {

    $org_name      = sanitize($_POST['org_name']      ?? '');
    $reg_number    = sanitize($_POST['reg_number']    ?? '');
    $org_type      = sanitize($_POST['org_type']      ?? '');
    $org_profile   = sanitize($_POST['org_profile']   ?? '');
    $first_name    = sanitize($_POST['first_name']    ?? '');
    $last_name     = sanitize($_POST['last_name']     ?? '');
    $phone         = trim($_POST['phone']             ?? '');
    $contact_email = strtolower(trim($_POST['contact_email'] ?? ''));
    $address       = sanitize($_POST['address']       ?? '');
    $login_email   = strtolower(trim($_POST['login_email']   ?? ''));
    $password      = $_POST['reg_password']           ?? '';
    $confirm_pw    = $_POST['confirm_password']       ?? '';

    $errors = [];
    if (empty($org_name))                                         $errors[] = 'Organisation name is required.';
    if (empty($reg_number))                                       $errors[] = 'Registration number is required.';
    if (empty($org_type))                                         $errors[] = 'Organisation type is required.';
    if (strlen($org_profile) < 20)                                $errors[] = 'Organisation profile must be at least 20 characters.';
    if (empty($first_name))                                       $errors[] = 'First name is required.';
    if (empty($last_name))                                        $errors[] = 'Last name is required.';
    if (empty($phone))                                            $errors[] = 'Phone number is required.';
    if (!filter_var($contact_email, FILTER_VALIDATE_EMAIL))       $errors[] = 'Enter a valid contact email.';
    if (empty($address))                                          $errors[] = 'Business address is required.';
    if (!filter_var($login_email, FILTER_VALIDATE_EMAIL))         $errors[] = 'Enter a valid login email.';
    if (strlen($password) < 8)                                    $errors[] = 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $password))                        $errors[] = 'Password must contain at least one uppercase letter.';
    if (!preg_match('/[0-9]/', $password))                        $errors[] = 'Password must contain at least one number.';
    if ($password !== $confirm_pw)                                $errors[] = 'Passwords do not match.';

    // File validation
    if (!isset($_FILES['doc_reg']) || $_FILES['doc_reg']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Company registration certificate is required.';
    }

    if (!empty($errors)) {
        $_SESSION['register_errors'] = $errors;
        $_SESSION['register_old']    = $_POST;
        header('Location: register.php');
        exit;
    }

    // Check duplicate email
    $stmt = $pdo->prepare(
        "SELECT provider_id FROM providers WHERE login_email = ? OR contact_email = ? LIMIT 1"
    );
    $stmt->execute([$login_email, $contact_email]);
    if ($stmt->fetch()) {
        $_SESSION['register_errors'] = ['An account with this email already exists.'];
        $_SESSION['register_old']    = $_POST;
        header('Location: register.php');
        exit;
    }

    // Handle file uploads
    $upload_dir   = '../uploads/documents/';
    $allowed_mime = ['application/pdf', 'image/jpeg', 'image/png'];
    $max_bytes    = 5 * 1024 * 1024;

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    function handleUpload(string $field, string $dir, array $allowed, int $max): string|false {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return false;
        $file  = $_FILES[$field];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!in_array($mime, $allowed)) return false;
        if ($file['size'] > $max)       return false;
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'doc_' . uniqid('', true) . '.' . $ext;
        return move_uploaded_file($file['tmp_name'], $dir . $filename) ? $filename : false;
    }

    $doc_reg_file = handleUpload('doc_reg', $upload_dir, $allowed_mime, $max_bytes);
    if ($doc_reg_file === false) {
        $_SESSION['register_errors'] = ['Registration document upload failed. Please try a PDF/JPG/PNG under 5MB.'];
        $_SESSION['register_old']    = $_POST;
        header('Location: register.php');
        exit;
    }

    $doc_accred_file = handleUpload('doc_accred', $upload_dir, $allowed_mime, $max_bytes) ?: null;

    // Insert provider
    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("
        INSERT INTO providers
            (org_name, reg_number, org_type, org_profile,
             contact_name, contact_email, phone, address,
             login_email, password, doc_reg, doc_accred, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([
        $org_name, $reg_number, $org_type, $org_profile,
        $first_name . ' ' . $last_name,
        $contact_email, $phone, $address,
        $login_email, $hashed,
        $doc_reg_file, $doc_accred_file,
    ]);

    $_SESSION['register_success'] = 'Application submitted! A Ministry Officer will review it within 3-5 business days.';
    header('Location: login.php?registered=1');
    exit;
}

// If reg_type is neither, redirect back
$_SESSION['register_errors'] = ['Invalid registration type.'];
header('Location: register.php');
exit;