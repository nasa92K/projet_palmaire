<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $pdo->prepare("DELETE FROM pointages WHERE id=?")->execute([$id]);
    logAction($pdo, 'DELETE_POINTAGE', "Suppression pointage ID $id");
    setFlash('success', 'Pointage supprimé.');
}
redirect(BASE_URL . '/pointages/index.php');
