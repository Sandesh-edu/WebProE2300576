<?php
// ============================================================
// submit_review.php
// Handles POST from Reviewcourse.php
//
// POST fields: course_id, rating, review_text, aspects, anonymous
// Returns: JSON { success, message }
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

requireLogin('learner');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$user_id     = (int)$_SESSION['user_id'];
$course_id   = (int)($_POST['course_id']   ?? 0);
$rating      = (int)($_POST['rating']      ?? 0);
$review_text = sanitize($_POST['review_text'] ?? '');
$aspects     = sanitize($_POST['aspects']     ?? '');
$is_anon     = !empty($_POST['anonymous']) ? 1 : 0;

// ── Validation ──────────────────────────────────────────────
$errors = [];

if ($course_id <= 0)                          $errors[] = 'Invalid course.';
if ($rating < 1 || $rating > 5)              $errors[] = 'Please select a rating between 1 and 5.';
if (strlen(trim($review_text)) < 10)         $errors[] = 'Review must be at least 10 characters.';

if (!empty($errors)) {
    jsonResponse(['success' => false, 'errors' => $errors]);
}

// ── Verify learner has a confirmed enrolment for this course ─
$stmt = $pdo->prepare("
    SELECT enrolment_id
    FROM enrolments
    WHERE user_id   = ?
      AND course_id = ?
      AND status    = 'confirmed'
    LIMIT 1
");
$stmt->execute([$user_id, $course_id]);
$enrolment = $stmt->fetch();

if (!$enrolment) {
    jsonResponse([
        'success' => false,
        'message' => 'You can only review courses you are enrolled in.',
    ], 403);
}

$enrolment_id = (int)$enrolment['enrolment_id'];

// ── Check if review already submitted ───────────────────────
$stmt = $pdo->prepare("SELECT review_id FROM reviews WHERE enrolment_id = ? LIMIT 1");
$stmt->execute([$enrolment_id]);
if ($stmt->fetch()) {
    jsonResponse([
        'success' => false,
        'message' => 'You have already submitted a review for this course.',
    ]);
}

// ── Insert review ────────────────────────────────────────────
$stmt = $pdo->prepare("
    INSERT INTO reviews
        (enrolment_id, user_id, course_id, rating, review_text, aspects, is_anonymous)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    $enrolment_id,
    $user_id,
    $course_id,
    $rating,
    $review_text,
    $aspects,
    $is_anon,
]);

jsonResponse([
    'success' => true,
    'message' => 'Thank you! Your review has been submitted successfully.',
    'rating'  => $rating,
]);