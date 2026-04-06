<?php
// ============================================================
// includes/auth.php - Session & Role Guard
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "index.php");
        exit();
    }
}

function requireRole($roles) {
    requireLogin();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array($_SESSION['role'], $roles)) {
        header("Location: " . BASE_URL . "pages/dashboard.php");
        exit();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentRole() {
    return $_SESSION['role'] ?? '';
}

function currentUser() {
    return $_SESSION['full_name'] ?? 'User';
}
?>
