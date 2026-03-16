<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$editMode = false; $absence = null;
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $s = $pdo->prepare("SELECT * FROM absences WHERE id=?"); $s->execute([$id]);
    $absence = $s->fetch();
    if (!$absence) redirect(BASE_URL.'/absences/index.php');
    $editMode = true;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'employe_id' => (int)$_POST['employe_id'],
        'date_debut' => sanitize($_POST['date_debut']??''),
        'date_fin'   => sanitize($_POST['date_fin']??''),
        'motif'      => sanitize($_POST['motif']??''),
        'statut'     => in_array($_POST['statut']??'',['en_attente','justifiee','non_justifiee']) ? $_POST['statut'] : 'en_attente',
    ];
    if (!$data['employe_id'])    $errors[]='Veuillez sélectionner un employé.';
    if (empty($data['date_debut'])) $errors[]='La date de début est requise.';
    if (empty($data['date_fin']))   $errors[]='La date de fin est requise.';
    if ($data['date_fin'] < $data['date_debut']) $errors[]='La date de fin ne peut pas être avant le début.';
    if (empty($data['motif']))   $errors[]='Le motif est requis.';

    if (empty($errors)) {
        if ($editMode) {
            $pdo->prepare("UPDATE absences SET employe_id=?,date_debut=?,date_fin=?,motif=?,statut=? WHERE id=?")->execute([...$data,[],$id]);
            $pdo->prepare("UPDATE absences SET employe_id=?,date_debut=?,date_fin=?,motif=?,statut=? WHERE id=?")->execute([$data['employe_id'],$data['date_debut'],$data['date_fin'],$data['motif'],$data['statut'],$id]);
        } else {
            $pdo->prepare("INSERT INTO absences (employe_id,date_debut,date_fin,motif,statut) VALUES (?,?,?,?,?)")->execute([$data['employe_id'],$data['date_debut'],$data['date_fin'],$data['motif'],$data['statut']]);
        }
        setFlash('success', $editMode ? 'Absence modifiée.' : 'Absence déclarée avec succès.');
        redirect(BASE_URL.'/absences/index.php');
    }
}

$employes = $pdo->query("SELECT id,nom,prenom FROM employes WHERE statut='actif' ORDER BY nom")->fetchAll();
$pageTitle = $editMode ? 'Modifier une absence' : 'Déclarer une absence';
$breadcrumb = ['Absences', $editMode ? 'Modifier' : 'Déclarer'];
include '../includes/header.php';
?>
<div class="page-header">
    <div><h1 class="page-title"><?=$editMode?'Modifier une absence':'Déclarer une absence'?></h1></div>
    <a href="<?=BASE_URL?>/absences/index.php" class="btn btn-outline-secondary"><i data-feather="arrow-left"></i> Retour</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-4">
        <i data-feather="alert-circle"></i>
        <ul class="mb-0 ps-2"><?php foreach($errors as $e): ?><li><?=htmlspecialchars($e)?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-4"><div class="col-lg-7">
    <div class="card">
        <div class="card-header-custom"><span class="card-title-custom"><i data-feather="calendar"></i> Informations d'absence</span></div>
        <div class="card-body-custom">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Employé <span class="text-danger">*</span></label>
                    <select name="employe_id" class="form-select" required>
                        <option value="">— Sélectionner —</option>
                        <?php foreach ($employes as $e): ?>
                            <option value="<?=$e['id']?>" <?=($editMode?$absence['employe_id']:($_POST['employe_id']??0))==$e['id']?'selected':''?>><?=sanitize($e['prenom'].' '.$e['nom'])?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6"><label class="form-label">Date début <span class="text-danger">*</span></label>
                        <input type="date" name="date_debut" class="form-control" value="<?=htmlspecialchars($editMode?$absence['date_debut']:($_POST['date_debut']??''))?>" required></div>
                    <div class="col-6"><label class="form-label">Date fin <span class="text-danger">*</span></label>
                        <input type="date" name="date_fin" class="form-control" value="<?=htmlspecialchars($editMode?$absence['date_fin']:($_POST['date_fin']??''))?>" required></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Motif <span class="text-danger">*</span></label>
                    <textarea name="motif" class="form-control" rows="3" required><?=htmlspecialchars($editMode?$absence['motif']:($_POST['motif']??''))?></textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-select">
                        <option value="en_attente"    <?=($editMode?$absence['statut']:'en_attente')==='en_attente'   ?'selected':''?>>En attente</option>
                        <option value="justifiee"     <?=($editMode?$absence['statut']:'en_attente')==='justifiee'    ?'selected':''?>>Justifiée</option>
                        <option value="non_justifiee" <?=($editMode?$absence['statut']:'en_attente')==='non_justifiee'?'selected':''?>>Non justifiée</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i data-feather="save"></i> <?=$editMode?'Sauvegarder':'Déclarer'?></button>
                    <a href="<?=BASE_URL?>/absences/index.php" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div></div>
<?php include '../includes/footer.php'; ?>
