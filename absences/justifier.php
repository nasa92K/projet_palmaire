<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(BASE_URL . '/absences/index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $justif = sanitize($_POST['justification'] ?? '');
    $statut = empty($justif) ? 'non_justifiee' : 'justifiee';
    $pdo->prepare("UPDATE absences SET justification=?, statut=? WHERE id=?")->execute([$justif, $statut, $id]);
    setFlash('success', 'Absence ' . ($statut === 'justifiee' ? 'justifiée' : 'marquée non justifiée') . '.');
    redirect(BASE_URL . '/absences/index.php');
}

$s = $pdo->prepare("SELECT a.*, e.nom, e.prenom FROM absences a JOIN employes e ON a.employe_id=e.id WHERE a.id=?");
$s->execute([$id]);
$absence = $s->fetch();
if (!$absence) redirect(BASE_URL . '/absences/index.php');

$pageTitle  = 'Justifier une absence';
$breadcrumb = ['Absences', 'Justifier'];
include '../includes/header.php';
?>
<div class="page-header">
    <div><h1 class="page-title">Justifier / Valider une absence</h1>
    <p class="page-subtitle"><?=sanitize($absence['prenom'].' '.$absence['nom'])?> — <?=formatDate($absence['date_debut'])?> au <?=formatDate($absence['date_fin'])?></p></div>
    <a href="<?=BASE_URL?>/absences/index.php" class="btn btn-outline-secondary"><i data-feather="arrow-left"></i> Retour</a>
</div>

<div class="row g-4"><div class="col-lg-7">
    <div class="card">
        <div class="card-header-custom"><span class="card-title-custom"><i data-feather="check-circle"></i> Justification</span></div>
        <div class="card-body-custom">
            <div class="mb-3 p-3 rounded" style="background:var(--slate-100);">
                <div class="text-muted" style="font-size:.78rem;">Motif déclaré</div>
                <div><?=sanitize($absence['motif'])?></div>
            </div>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Justification / Commentaire</label>
                    <textarea name="justification" class="form-control" rows="4" placeholder="Saisir la justification... Laissez vide pour marquer comme non justifiée."><?=htmlspecialchars($absence['justification']??'')?></textarea>
                    <div class="form-text">Si vide, l'absence sera marquée <strong>non justifiée</strong>.</div>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" name="justification" value="<?=htmlspecialchars($absence['justification']??'')?>" class="btn btn-success"><i data-feather="check"></i> Valider</button>
                    <a href="<?=BASE_URL?>/absences/index.php" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div></div>
<?php include '../includes/footer.php'; ?>
