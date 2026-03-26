<?php
// ============================================================
// includes/session.php
// Included by every page. Starts session, provides helpers.
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,   // set true on HTTPS production
        'httponly' => true,
        'samesite' => 'Lax',   // Lax works better on localhost
    ]);
    session_start();
}

// Prevent session fixation on first load
if (!isset($_SESSION['_init'])) {
    session_regenerate_id(true);
    $_SESSION['_init'] = true;
}

// ── requireLogin($role) ───────────────────────────────────────
// Redirects to login if not authenticated or wrong role.
// $role = 'learner' | 'provider' | 'officer' | '' (any)
function requireLogin(string $role = ''): void
{
    $hasUser     = isset($_SESSION['user_id']);
    $hasProvider = isset($_SESSION['provider_id']);

    if (!$hasUser && !$hasProvider) {
        // Build path to validation/login.php relative to current script depth
        // Works from any subfolder (admin/, learner/, provider/, action/)
        $depth  = substr_count(ltrim($_SERVER['SCRIPT_NAME'], '/'), '/');
        $up     = str_repeat('../', $depth);
        header('Location: ' . $up . 'validation/login.php');
        exit;
    }

    if ($role === 'officer' && ($_SESSION['role'] ?? '') !== 'officer') {
        $depth = substr_count(ltrim($_SERVER['SCRIPT_NAME'], '/'), '/');
        $up    = str_repeat('../', $depth);
        header('Location: ' . $up . 'validation/login.php?error=access_denied');
        exit;
    }

    if ($role === 'provider' && !$hasProvider) {
        $depth = substr_count(ltrim($_SERVER['SCRIPT_NAME'], '/'), '/');
        $up    = str_repeat('../', $depth);
        header('Location: ' . $up . 'validation/login.php?error=access_denied');
        exit;
    }

    if ($role === 'learner' && ($_SESSION['role'] ?? '') !== 'learner') {
        $depth = substr_count(ltrim($_SERVER['SCRIPT_NAME'], '/'), '/');
        $up    = str_repeat('../', $depth);
        header('Location: ' . $up . 'validation/login.php?error=access_denied');
        exit;
    }
}

// ── isLoggedIn() ──────────────────────────────────────────────
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) || isset($_SESSION['provider_id']);
}

// ── currentUser() ─────────────────────────────────────────────
function currentUser(): array
{
    return [
        'id'   => $_SESSION['user_id']    ?? $_SESSION['provider_id'] ?? null,
        'name' => $_SESSION['user_name']  ?? $_SESSION['provider_name'] ?? 'Guest',
        'role' => $_SESSION['role']       ?? 'guest',
    ];
}

// ── jsonResponse($data, $code) ────────────────────────────────
function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ── sanitize($val) ────────────────────────────────────────────
function sanitize(string $val): string
{
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}