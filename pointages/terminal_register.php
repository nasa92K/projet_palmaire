<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
requireLogin();
$pdo = getDB();

$empId = (int)($_POST['employe_id'] ?? 0);
$type  = in_array($_POST['type']??'', ['entree','sortie','pause_debut','pause_fin']) ? $_POST['type'] : 'entree';

if (!$empId) {
    echo json_encode(['success'=>false, 'message'=>'Employé invalide.']);
    exit;
}

$emp = $pdo->prepare("SELECT nom, prenom FROM employes WHERE id=? AND statut='actif'");
$emp->execute([$empId]);
$employe = $emp->fetch();

if (!$employe) {
    echo json_encode(['success'=>false, 'message'=>'Employé non trouvé.']);
    exit;
}

$now = date('H:i:s');
$today = date('Y-m-d');

$pdo->prepare("INSERT INTO pointages (employe_id, date_pointage, heure_pointage, type, source) VALUES (?,?,?,?,'biometrique')")
    ->execute([$empId, $today, $now, $type]);

echo json_encode([
    'success' => true,
    'message' => $employe['prenom'] . ' ' . $employe['nom'] . ' — ' . ($type === 'entree' ? 'Entrée' : 'Sortie') . ' enregistrée',
    'nom'     => sanitize($employe['prenom'] . ' ' . $employe['nom']),
    'time'    => date('H:i'),
]);
