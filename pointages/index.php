<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$page       = max(1, (int)($_GET['page'] ?? 1));
$dateFilter = sanitize($_GET['date'] ?? date('Y-m-d'));
$empFilter  = (int)($_GET['employe_id'] ?? 0);
$typeFilter = sanitize($_GET['type'] ?? '');

$params = [];
$where  = ['1=1'];
if ($dateFilter)  { $where[] = 'p.date_pointage = ?';  $params[] = $dateFilter; }
if ($empFilter)   { $where[] = 'p.employe_id = ?';     $params[] = $empFilter; }
if ($typeFilter)  { $where[] = 'p.type = ?';           $params[] = $typeFilter; }
$whereStr = implode(' AND ', $where);

$result = paginate($pdo,
    "SELECT p.*, e.nom, e.prenom, e.departement, e.matricule
     FROM pointages p JOIN employes e ON p.employe_id = e.id
     WHERE $whereStr ORDER BY p.date_pointage DESC, p.heure_pointage DESC",
    $params, $page
);
$pointages  = $result['data'];
$totalPages = $result['totalPages'];

$employes = $pdo->query("SELECT id, nom, prenom FROM employes WHERE statut='actif' ORDER BY nom")->fetchAll();

$pageTitle  = 'Gestion du Pointage';
$breadcrumb = ['Pointage'];
include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Gestion du Pointage</h1>
        <p class="page-subtitle"><?= $result['total'] ?> pointage(s) trouvé(s)</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/pointages/terminal.php" class="btn btn-primary">
            <i data-feather="cpu"></i> Terminal
        </a>
        <a href="<?= BASE_URL ?>/pointages/ajouter.php" class="btn btn-outline-primary">
            <i data-feather="plus"></i> Saisie manuelle
        </a>
    </div>
</div>

<!-- FILTRES -->
<form method="GET" class="filter-bar mb-4">
    <div>
        <label class="form-label">Date</label>
        <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($dateFilter) ?>" onchange="this.form.submit()">
    </div>
    <div style="min-width:200px;">
        <label class="form-label">Employé</label>
        <select name="employe_id" class="form-select" onchange="this.form.submit()">
            <option value="">Tous</option>
            <?php foreach ($employes as $e): ?>
                <option value="<?= $e['id'] ?>" <?= $empFilter == $e['id'] ? 'selected' : '' ?>><?= sanitize($e['prenom'] . ' ' . $e['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="form-label">Type</label>
        <select name="type" class="form-select" onchange="this.form.submit()" style="min-width:130px;">
            <option value="">Tous</option>
            <option value="entree"      <?= $typeFilter==='entree'      ? 'selected':'' ?>>Entrée</option>
            <option value="sortie"      <?= $typeFilter==='sortie'      ? 'selected':'' ?>>Sortie</option>
            <option value="pause_debut" <?= $typeFilter==='pause_debut' ? 'selected':'' ?>>Début Pause</option>
            <option value="pause_fin"   <?= $typeFilter==='pause_fin'   ? 'selected':'' ?>>Fin Pause</option>
        </select>
    </div>
    <div class="align-self-end">
        <a href="<?= BASE_URL ?>/pointages/index.php" class="btn btn-outline-secondary">
            <i data-feather="x"></i> Effacer
        </a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Employé</th>
                    <th>Département</th>
                    <th>Date</th>
                    <th>Heure</th>
                    <th>Type</th>
                    <th>Source</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pointages)): ?>
                    <tr><td colspan="7">
                        <div class="empty-state">
                            <i data-feather="clock"></i>
                            <h5>Aucun pointage trouvé</h5>
                            <p>Modifiez les filtres ou ajoutez un pointage manuellement.</p>
                        </div>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($pointages as $p): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:9px;">
                                <div class="employee-avatar avatar-colors" style="width:30px;height:30px;font-size:.7rem;background:#334155;">
                                    <?= strtoupper(substr($p['prenom'],0,1).substr($p['nom'],0,1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight:600;font-size:.85rem;"><?= sanitize($p['prenom'].' '.$p['nom']) ?></div>
                                    <div style="font-size:.72rem;color:var(--slate-400);"><?= sanitize($p['matricule']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:.83rem;"><?= sanitize($p['departement']) ?></td>
                        <td style="font-size:.83rem;"><?= formatDate($p['date_pointage']) ?></td>
                        <td><strong><?= formatTime($p['heure_pointage']) ?></strong></td>
                        <td><?= formatTypePointage($p['type']) ?></td>
                        <td>
                            <?php if ($p['source'] === 'biometrique'): ?>
                                <span class="badge" style="background:rgba(59,130,246,.1);color:var(--accent);">
                                    <i data-feather="zap" style="width:10px;height:10px;"></i> Biométrique
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Manuel</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;">
                            <button onclick="confirmDelete('<?= BASE_URL ?>/pointages/delete.php?id=<?= $p['id'] ?>', 'Supprimer ce pointage ?')"
                                    class="btn btn-icon btn-danger" data-bs-toggle="tooltip" title="Supprimer">
                                <i data-feather="trash-2"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<nav class="mt-4">
    <ul class="pagination justify-content-center">
        <?php for ($pg = 1; $pg <= $totalPages; $pg++): ?>
            <li class="page-item <?= $pg === $page ? 'active' : '' ?>">
                <a class="page-link" href="?page=<?= $pg ?>&date=<?= urlencode($dateFilter) ?>&employe_id=<?= $empFilter ?>&type=<?= urlencode($typeFilter) ?>"><?= $pg ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
