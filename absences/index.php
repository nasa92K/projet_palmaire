<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$page      = max(1,(int)($_GET['page']??1));
$empFilter = (int)($_GET['employe_id']??0);
$statut    = sanitize($_GET['statut']??'');
$mois      = sanitize($_GET['mois']??'');

$params = []; $where = ['1=1'];
if ($empFilter)  { $where[]='a.employe_id=?';     $params[]=$empFilter; }
if ($statut)     { $where[]='a.statut=?';          $params[]=$statut; }
if ($mois)       { $where[]='DATE_FORMAT(a.date_debut,"%Y-%m")=?'; $params[]=$mois; }
$whereStr = implode(' AND ', $where);

$result = paginate($pdo,
    "SELECT a.*, e.nom, e.prenom, e.departement FROM absences a
     JOIN employes e ON a.employe_id=e.id WHERE $whereStr ORDER BY a.date_debut DESC",
    $params, $page
);
$absences   = $result['data'];
$totalPages = $result['totalPages'];
$employes   = $pdo->query("SELECT id,nom,prenom FROM employes ORDER BY nom")->fetchAll();

$pageTitle  = 'Gestion des Absences';
$breadcrumb = ['Absences'];
include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Gestion des Absences</h1>
        <p class="page-subtitle"><?= $result['total'] ?> absence(s)</p>
    </div>
    <a href="<?= BASE_URL ?>/absences/form.php" class="btn btn-primary">
        <i data-feather="plus"></i> Déclarer une absence
    </a>
</div>

<form method="GET" class="filter-bar mb-4">
    <div style="min-width:200px;">
        <label class="form-label">Employé</label>
        <select name="employe_id" class="form-select" onchange="this.form.submit()">
            <option value="">Tous</option>
            <?php foreach ($employes as $e): ?>
                <option value="<?=$e['id']?>" <?=$empFilter==$e['id']?'selected':''?>><?=sanitize($e['prenom'].' '.$e['nom'])?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="form-label">Statut</label>
        <select name="statut" class="form-select" onchange="this.form.submit()" style="min-width:150px;">
            <option value="">Tous</option>
            <option value="en_attente"    <?=$statut==='en_attente'   ?'selected':''?>>En attente</option>
            <option value="justifiee"     <?=$statut==='justifiee'    ?'selected':''?>>Justifiée</option>
            <option value="non_justifiee" <?=$statut==='non_justifiee'?'selected':''?>>Non justifiée</option>
        </select>
    </div>
    <div>
        <label class="form-label">Mois</label>
        <input type="month" name="mois" class="form-control" value="<?=htmlspecialchars($mois)?>" onchange="this.form.submit()">
    </div>
    <?php if ($empFilter||$statut||$mois): ?>
        <a href="<?=BASE_URL?>/absences/index.php" class="align-self-end btn btn-outline-secondary btn-sm"><i data-feather="x"></i> Effacer</a>
    <?php endif; ?>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Employé</th>
                    <th>Département</th>
                    <th>Date début</th>
                    <th>Date fin</th>
                    <th>Durée</th>
                    <th>Motif</th>
                    <th>Statut</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($absences)): ?>
                    <tr><td colspan="8">
                        <div class="empty-state">
                            <i data-feather="calendar"></i>
                            <h5>Aucune absence trouvée</h5>
                        </div>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($absences as $ab):
                        $duree = (int)((strtotime($ab['date_fin']) - strtotime($ab['date_debut'])) / 86400) + 1;
                    ?>
                    <tr>
                        <td><strong><?=sanitize($ab['prenom'].' '.$ab['nom'])?></strong></td>
                        <td><?=sanitize($ab['departement'])?></td>
                        <td><?=formatDate($ab['date_debut'])?></td>
                        <td><?=formatDate($ab['date_fin'])?></td>
                        <td><span class="badge bg-secondary"><?=$duree?> jour(s)</span></td>
                        <td style="max-width:200px;"><span style="font-size:.82rem;"><?=sanitize(substr($ab['motif'],0,50)).(strlen($ab['motif'])>50?'…':'')?></span></td>
                        <td><?=formatStatutAbsence($ab['statut'])?></td>
                        <td>
                            <div style="display:flex;justify-content:center;gap:5px;">
                                <a href="<?=BASE_URL?>/absences/form.php?id=<?=$ab['id']?>" class="btn btn-icon btn-outline-primary" title="Modifier" data-bs-toggle="tooltip"><i data-feather="edit-2"></i></a>
                                <?php if ($ab['statut']==='en_attente'): ?>
                                    <a href="<?=BASE_URL?>/absences/justifier.php?id=<?=$ab['id']?>" class="btn btn-icon btn-success" title="Justifier" data-bs-toggle="tooltip"><i data-feather="check"></i></a>
                                <?php endif; ?>
                                <button onclick="confirmDelete('<?=BASE_URL?>/absences/delete.php?id=<?=$ab['id']?>', 'Supprimer cette absence ?')" class="btn btn-icon btn-danger" title="Supprimer" data-bs-toggle="tooltip"><i data-feather="trash-2"></i></button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<nav class="mt-4"><ul class="pagination justify-content-center">
    <?php for ($pg=1;$pg<=$totalPages;$pg++): ?><li class="page-item <?=$pg===$page?'active':''?>"><a class="page-link" href="?page=<?=$pg?>&employe_id=<?=$empFilter?>&statut=<?=urlencode($statut)?>&mois=<?=urlencode($mois)?>"><?=$pg?></a></li><?php endfor; ?>
</ul></nav>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
