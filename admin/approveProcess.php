<?php
// ============================================================
// admin/approveProcess.php
// Handles Approve / Reject for provider applications.
// Called via form POST from reviewprovider.php
// ============================================================
require_once '../includes/db.php';
require_once '../includes/session.php';

requireLogin('officer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: adminapproval.php');
    exit;
}

$provider_id = (int)($_POST['provider_id'] ?? 0);
$action      = $_POST['action']            ?? '';
$redirect    = $_POST['redirect']          ?? 'adminapproval.php';
$officer_id  = (int)$_SESSION['user_id'];

// Validate
if ($provider_id <= 0 || !in_array($action, ['approve','reject'])) {
    $_SESSION['flash'] = 'Invalid request.';
    header("Location: $redirect");
    exit;
}

// Fetch provider
$stmt = $pdo->prepare(
    "SELECT provider_id, org_name, contact_name, contact_email, status
     FROM providers WHERE provider_id = ? LIMIT 1"
);
$stmt->execute([$provider_id]);
$provider = $stmt->fetch();

if (!$provider) {
    $_SESSION['flash'] = 'Provider not found.';
    header("Location: adminapproval.php");
    exit;
}

if ($provider['status'] !== 'pending') {
    $_SESSION['flash'] = "This application is already {$provider['status']}.";
    header("Location: $redirect");
    exit;
}

// Update status
$new_status = ($action === 'approve') ? 'approved' : 'rejected';
$stmt = $pdo->prepare(
    "UPDATE providers SET status=?, approved_by=?, approved_at=NOW() WHERE provider_id=?"
);
$stmt->execute([$new_status, $officer_id, $provider_id]);

// Send email
$name = $provider['contact_name'];
$org  = $provider['org_name'];
if ($action === 'approve') {
    $subject = 'EduSkill EMS — Application Approved!';
    $body    = "Dear $name,\n\nCongratulations! Your organisation \"$org\" has been APPROVED on EduSkill EMS.\n\nYou may now log in and start listing your courses.\n\nEduSkill EMS Team";
} else {
    $subject = 'EduSkill EMS — Application Update';
    $body    = "Dear $name,\n\nWe regret to inform you that your application for \"$org\" has been REJECTED.\n\nFor clarification, contact support@eduskill.gov.my.\n\nEduSkill EMS Team";
}
@mail($provider['contact_email'], $subject, $body, "From: noreply@eduskill.gov.my\r\nContent-Type: text/plain; charset=UTF-8");

// Flash and redirect
$_SESSION['flash'] = "\"$org\" has been {$new_status} successfully.";
header("Location: $redirect");
exit;