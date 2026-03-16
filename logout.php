<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    $pdo = getDB();
    logAction($pdo, 'LOGOUT', 'Déconnexion');
}

session_destroy();
redirect(BASE_URL . '/login.php');
