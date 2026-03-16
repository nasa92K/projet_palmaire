<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(BASE_URL . '/employes/index.php');

$stmt = $pdo->prepare("SELECT nom, prenom FROM employes WHERE id=?");
$stmt->execute([$id]);
$emp = $stmt->fetch();
if (!$emp) redirect(BASE_URL . '/employes/index.php');

$pdo->prepare("DELETE FROM employes WHERE id=?")->execute([$id]);
logAction($pdo, 'DELETE_EMPLOYE', "Suppression employé ID $id: " . $emp['prenom'] . ' ' . $emp['nom']);
setFlash('success', 'Employé supprimé avec succès.');
redirect(BASE_URL . '/employes/index.php');
