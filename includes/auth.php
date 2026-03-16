<?php
// ============================================================
// Auth helpers - Gestion de l'authentification
// ============================================================

require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params(SESSION_LIFETIME);
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header('Location: ' . BASE_URL . '/dashboard.php?error=access_denied');
        exit;
    }
}

function hasRole($role) {
    if (!isLoggedIn()) return false;
    if ($_SESSION['user_role'] === ROLE_ADMIN) return true; // Admin a tous les droits
    return $_SESSION['user_role'] === $role;
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === ROLE_ADMIN;
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id'   => $_SESSION['user_id'],
        'nom'  => $_SESSION['user_nom'],
        'email'=> $_SESSION['user_email'],
        'role' => $_SESSION['user_role'],
    ];
}

function logAction($pdo, $action, $details = null) {
    if (!isLoggedIn()) return;
    $stmt = $pdo->prepare("INSERT INTO journal_actions (utilisateur_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $action, $details, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
}
