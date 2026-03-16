<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$errors = [];
$horaires = $pdo->query("SELECT * FROM horaires ORDER BY id")->fetchAll();

// Ajout / édition inline
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            sanitize($_POST['nom']??''),
            sanitize($_POST['heure_debut']??''),
            sanitize($_POST['heure_fin']??''),
            (int)($_POST['tolerance_retard']??15),
        ];
        if ($id) {
            $pdo->prepare("UPDATE horaires SET nom=?,heure_debut=?,heure_fin=?,tolerance_retard=? WHERE id=?")->execute([...$data,$id]);
        } else {
            $pdo->prepare("INSERT INTO horaires (nom,heure_debut,heure_fin,tolerance_retard) VALUES (?,?,?,?)")->execute($data);
        }
        setFlash('success', 'Horaire enregistré.');
        redirect(BASE_URL.'/horaires/index.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM horaires WHERE id=?")->execute([$id]);
        setFlash('success', 'Horaire supprimé.');
        redirect(BASE_URL.'/horaires/index.php');
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$editRecord = null;
if ($editId) {
    $s = $pdo->prepare("SELECT * FROM horaires WHERE id=?"); $s->execute([$editId]);
    $editRecord = $s->fetch();
}

$pageTitle  = 'Gestion des Horaires';
$breadcrumb = ['Horaires'];
include '../includes/header.php';
?>
<div class="page-header">
    <div><h1 class="page-title">Gestion des Horaires</h1>
    <p class="page-subtitle">Définissez les plages horaires de travail</p></div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header-custom"><span class="card-title-custom"><i data-feather="watch"></i> Plages horaires</span></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Nom</th><th>Heure début</th><th>Heure fin</th><th>Tolérance retard</th><th style="text-align:center;">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($horaires as $h): ?>
                        <tr>
                            <td><strong><?=sanitize($h['nom'])?></strong></td>
                            <td><?=formatTime($h['heure_debut'])?></td>
                            <td><?=formatTime($h['heure_fin'])?></td>
                            <td><span class="badge bg-secondary"><?=$h['tolerance_retard']?> min</span></td>
                            <td>
                                <div style="display:flex;justify-content:center;gap:5px;">
                                    <a href="?edit=<?=$h['id']?>" class="btn btn-icon btn-outline-primary" title="Modifier"><i data-feather="edit-2"></i></a>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?=$h['id']?>">
                                        <button type="submit" class="btn btn-icon btn-danger" onclick="return confirm('Supprimer cet horaire ?')" title="Supprimer"><i data-feather="trash-2"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($horaires)): ?>
                            <tr><td colspan="5"><div class="empty-state"><i data-feather="watch"></i><h5>Aucun horaire configuré</h5></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header-custom"><span class="card-title-custom"><i data-feather="plus-circle"></i> <?=$editRecord?'Modifier':'Ajouter'?> un horaire</span></div>
            <div class="card-body-custom">
                <form method="POST">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?=$editRecord?$editRecord['id']:0?>">
                    <div class="mb-3">
                        <label class="form-label">Nom de l'horaire</label>
                        <input type="text" name="nom" class="form-control" placeholder="ex: Horaire Standard" value="<?=htmlspecialchars($editRecord?$editRecord['nom']:'')?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Heure de début</label>
                        <input type="time" name="heure_debut" class="form-control" value="<?=htmlspecialchars($editRecord?substr($editRecord['heure_debut'],0,5):'08:30')?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Heure de fin</label>
                        <input type="time" name="heure_fin" class="form-control" value="<?=htmlspecialchars($editRecord?substr($editRecord['heure_fin'],0,5):'17:30')?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Tolérance retard (minutes)</label>
                        <input type="number" name="tolerance_retard" class="form-control" min="0" max="60" value="<?=$editRecord?$editRecord['tolerance_retard']:15?>" required>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1"><i data-feather="save"></i> <?=$editRecord?'Modifier':'Ajouter'?></button>
                        <?php if ($editRecord): ?><a href="<?=BASE_URL?>/horaires/index.php" class="btn btn-outline-secondary">Annuler</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
