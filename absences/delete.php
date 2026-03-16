<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
if ($id) { $pdo->prepare("DELETE FROM absences WHERE id=?")->execute([$id]); setFlash('success','Absence supprimée.'); }
redirect(BASE_URL . '/absences/index.php');
