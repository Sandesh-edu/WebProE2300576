<?php
// ============================================================
// courseProcess.php
// AJAX endpoint for manageCourses.php
// Handles: add, edit, delete, get (fetch one course for editing)
//
// POST: action, course_id (edit/delete/get), title, description,
//       category, duration_hrs, price, mode, status
// Returns: JSON
// ============================================================

require_once '../includes/db.php';
require_once '../includes/session.php';

requireLogin('provider');
header('Content-Type: application/json');

$action      = $_POST['action'] ?? $_GET['action'] ?? '';
$provider_id = (int)$_SESSION['provider_id'];

// ── Allowed values ──────────────────────────────────────────
$allowed_modes   = ['online', 'physical', 'hybrid'];
$allowed_statuses = ['draft', 'published', 'archived'];

// ============================================================
// GET: fetch all courses for this provider (table data)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
    $search = '%' . sanitize($_GET['search'] ?? '') . '%';
    $status = sanitize($_GET['status'] ?? '');

    $sql    = "SELECT c.*, COUNT(e.enrolment_id) AS enrolment_count
               FROM courses c
               LEFT JOIN enrolments e ON e.course_id = c.course_id
               WHERE c.provider_id = ?";
    $params = [$provider_id];

    if ($status && in_array($status, $allowed_statuses)) {
        $sql    .= " AND c.status = ?";
        $params[] = $status;
    }
    if ($search !== '%%') {
        $sql    .= " AND c.title LIKE ?";
        $params[] = $search;
    }

    $sql .= " GROUP BY c.course_id ORDER BY c.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse(['success' => true, 'courses' => $stmt->fetchAll()]);
}

// ============================================================
// GET: fetch one course by ID for the edit modal
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get') {
    $course_id = (int)($_GET['course_id'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM courses WHERE course_id = ? AND provider_id = ?");
    $stmt->execute([$course_id, $provider_id]);
    $course = $stmt->fetch();

    if (!$course) {
        jsonResponse(['success' => false, 'message' => 'Course not found.'], 404);
    }
    jsonResponse(['success' => true, 'course' => $course]);
}

// ============================================================
// POST: add new course
// ============================================================
if ($action === 'add') {
    $title       = sanitize($_POST['title']       ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $category    = sanitize($_POST['category']    ?? '');
    $duration    = (int)($_POST['duration_hrs']   ?? 0);
    $price       = (float)($_POST['price']        ?? 0);
    $mode        = $_POST['mode']                 ?? 'online';
    $status      = $_POST['status']               ?? 'draft';

    // Validate
    $errors = [];
    if (empty($title))                            $errors[] = 'Course title is required.';
    if ($price < 0)                               $errors[] = 'Price cannot be negative.';
    if (!in_array($mode, $allowed_modes))         $errors[] = 'Invalid delivery mode.';
    if (!in_array($status, $allowed_statuses))    $errors[] = 'Invalid status.';

    if (!empty($errors)) {
        jsonResponse(['success' => false, 'errors' => $errors]);
    }

    $stmt = $pdo->prepare("
        INSERT INTO courses
            (provider_id, title, description, category, duration_hrs, price, mode, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$provider_id, $title, $description, $category, $duration, $price, $mode, $status]);

    jsonResponse([
        'success'   => true,
        'course_id' => (int)$pdo->lastInsertId(),
        'message'   => "Course \"{$title}\" created successfully.",
    ]);
}

// ============================================================
// POST: edit existing course
// ============================================================
if ($action === 'edit') {
    $course_id   = (int)($_POST['course_id'] ?? 0);

    // Ownership check — provider can only edit their own courses
    $stmt = $pdo->prepare("SELECT provider_id FROM courses WHERE course_id = ?");
    $stmt->execute([$course_id]);
    $existing = $stmt->fetch();

    if (!$existing || $existing['provider_id'] !== $provider_id) {
        jsonResponse(['success' => false, 'message' => 'Unauthorised: course not found or does not belong to you.'], 403);
    }

    $title       = sanitize($_POST['title']       ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $category    = sanitize($_POST['category']    ?? '');
    $duration    = (int)($_POST['duration_hrs']   ?? 0);
    $price       = (float)($_POST['price']        ?? 0);
    $mode        = $_POST['mode']                 ?? 'online';
    $status      = $_POST['status']               ?? 'draft';

    $errors = [];
    if (empty($title))                            $errors[] = 'Course title is required.';
    if ($price < 0)                               $errors[] = 'Price cannot be negative.';
    if (!in_array($mode, $allowed_modes))         $errors[] = 'Invalid delivery mode.';
    if (!in_array($status, $allowed_statuses))    $errors[] = 'Invalid status.';

    if (!empty($errors)) {
        jsonResponse(['success' => false, 'errors' => $errors]);
    }

    $stmt = $pdo->prepare("
        UPDATE courses
        SET title        = ?,
            description  = ?,
            category     = ?,
            duration_hrs = ?,
            price        = ?,
            mode         = ?,
            status       = ?,
            updated_at   = NOW()
        WHERE course_id  = ?
          AND provider_id = ?
    ");
    $stmt->execute([$title, $description, $category, $duration, $price, $mode, $status, $course_id, $provider_id]);

    jsonResponse(['success' => true, 'message' => "Course \"{$title}\" updated successfully."]);
}

// ============================================================
// POST: delete course
// ============================================================
if ($action === 'delete') {
    $course_id = (int)($_POST['course_id'] ?? 0);

    // Ownership check
    $stmt = $pdo->prepare("SELECT provider_id, title FROM courses WHERE course_id = ?");
    $stmt->execute([$course_id]);
    $existing = $stmt->fetch();

    if (!$existing || $existing['provider_id'] !== $provider_id) {
        jsonResponse(['success' => false, 'message' => 'Unauthorised: course not found.'], 403);
    }

    // Block delete if confirmed enrolments exist
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM enrolments WHERE course_id = ? AND status = 'confirmed'"
    );
    $stmt->execute([$course_id]);
    if ($stmt->fetchColumn() > 0) {
        jsonResponse(['success' => false, 'message' => 'Cannot delete a course that has active enrolments.']);
    }

    $stmt = $pdo->prepare("DELETE FROM courses WHERE course_id = ? AND provider_id = ?");
    $stmt->execute([$course_id, $provider_id]);

    jsonResponse(['success' => true, 'message' => "Course \"{$existing['title']}\" deleted."]);
}

jsonResponse(['success' => false, 'message' => 'Unknown action.'], 400);