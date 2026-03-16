<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'employe_id'     => (int)$_POST['employe_id'],
        'date_pointage'  => sanitize($_POST['date_pointage'] ?? date('Y-m-d')),
        'heure_pointage' => sanitize($_POST['heure_pointage'] ?? date('H:i:s')),
        'type'           => in_array($_POST['type']??'', ['entree','sortie','pause_debut','pause_fin']) ? $_POST['type'] : 'entree',
    ];
    if ($data['employe_id']) {
        $pdo->prepare("INSERT INTO pointages (employe_id, date_pointage, heure_pointage, type, source) VALUES (?,?,?,?,'manuel')")
            ->execute([$data['employe_id'], $data['date_pointage'], $data['heure_pointage'], $data['type']]);
        logAction($pdo, 'ADD_POINTAGE', "Pointage manuel pour employé ID " . $data['employe_id']);
        setFlash('success', 'Pointage ajouté avec succès.');
        redirect(BASE_URL . '/pointages/index.php');
    }
}

$employes = $pdo->query("SELECT id, matricule, nom, prenom FROM employes WHERE statut='actif' ORDER BY nom")->fetchAll();

$pageTitle  = 'Saisie manuelle de pointage';
$breadcrumb = ['Pointage', 'Saisie manuelle'];
include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Saisie manuelle</h1>
        <p class="page-subtitle">Enregistrer un pointage manuellement</p>
    </div>
    <a href="<?= BASE_URL ?>/pointages/index.php" class="btn btn-outline-secondary">
        <i data-feather="arrow-left"></i> Retour
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header-custom">
                <span class="card-title-custom"><i data-feather="clock"></i> Nouveau pointage</span>
            </div>
            <div class="card-body-custom">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Employé <span class="text-danger">*</span></label>
                        <select name="employe_id" class="form-select" required>
                            <option value="">— Sélectionner un employé —</option>
                            <?php foreach ($employes as $e): ?>
                                <option value="<?= $e['id'] ?>">[<?= $e['matricule'] ?>] <?= sanitize($e['prenom'].' '.$e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Date</label>
                            <input type="date" name="date_pointage" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Heure</label>
                            <input type="time" name="heure_pointage" class="form-control" value="<?= date('H:i') ?>" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Type de pointage</label>
                        <div class="d-flex gap-3 flex-wrap">
                            <?php $types = ['entree'=>'Entrée','sortie'=>'Sortie','pause_debut'=>'Début pause','pause_fin'=>'Fin pause']; ?>
                            <?php foreach ($types as $val => $label): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type" id="type_<?= $val ?>" value="<?= $val ?>" <?= $val==='entree'?'checked':'' ?>>
                                    <label class="form-check-label" for="type_<?= $val ?>"><?= $label ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i data-feather="save"></i> Enregistrer le pointage
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
