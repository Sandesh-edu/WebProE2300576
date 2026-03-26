<?php
// ============================================================
// validation/logout.php
// Destroys session and redirects to login.
// ============================================================
require_once '../includes/session.php';

session_unset();
session_destroy();

if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', false, true);
}

header('Location: login.php?msg=logged_out');
exit;