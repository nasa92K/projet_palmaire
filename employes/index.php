<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getDB();

// Recherche et filtres
$search = sanitize($_GET['q'] ?? '');
$statut = sanitize($_GET['statut'] ?? '');
$dept   = sanitize($_GET['dept'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));

$params = [];
$where  = ['1=1'];

if ($search) {
    $where[]  = "(e.nom LIKE ? OR e.prenom LIKE ? OR e.matricule LIKE ? OR e.poste LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($statut) {
    $where[]  = "e.statut = ?";
    $params[] = $statut;
}
if ($dept) {
    $where[]  = "e.departement = ?";
    $params[] = $dept;
}

$whereStr = implode(' AND ', $where);
$result = paginate($pdo,
    "SELECT e.* FROM employes e WHERE $whereStr ORDER BY e.nom, e.prenom",
    $params, $page
);
$employes   = $result['data'];
$totalPages = $result['totalPages'];

// Départements pour filtre
$depts = $pdo->query("SELECT DISTINCT departement FROM employes ORDER BY departement")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Gestion des Employés';
$breadcrumb = ['Employés'];
include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Gestion des Employés</h1>
        <p class="page-subtitle"><?= $result['total'] ?> employé(s) au total</p>
    </div>
    <a href="<?= BASE_URL ?>/employes/form.php" class="btn btn-primary">
        <i data-feather="user-plus"></i> Ajouter un employé
    </a>
</div>

<!-- FILTRES -->
<div class="filter-bar mb-4">
    <div class="search-bar flex-grow-1" style="max-width:280px;">
        <div class="search-bar-icon"><i data-feather="search"></i></div>
        <input type="text" class="form-control" id="searchInput" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <form method="GET" style="display:contents;">
        <input type="hidden" name="q" id="hiddenQ" value="<?= htmlspecialchars($search) ?>">
        <div>
            <select name="statut" class="form-select" onchange="this.form.submit()" style="min-width:130px;">
                <option value="">Tous les statuts</option>
                <option value="actif"   <?= $statut==='actif'   ? 'selected':'' ?>>Actif</option>
                <option value="inactif" <?= $statut==='inactif' ? 'selected':'' ?>>Inactif</option>
            </select>
        </div>
        <div>
            <select name="dept" class="form-select" onchange="this.form.submit()" style="min-width:160px;">
                <option value="">Tous les dép.</option>
                <?php foreach ($depts as $d): ?>
                    <option value="<?= htmlspecialchars($d) ?>" <?= $dept === $d ? 'selected' : '' ?>><?= htmlspecialchars($d) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($search || $statut || $dept): ?>
            <a href="<?= BASE_URL ?>/employes/index.php" class="btn btn-outline-secondary btn-sm">
                <i data-feather="x"></i> Effacer
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- TABLE -->
<div class="card">
    <div class="table-responsive">
        <table class="table" id="employesTable">
            <thead>
                <tr>
                    <th>Matricule</th>
                    <th>Nom &amp; Prénom</th>
                    <th>Département</th>
                    <th>Poste</th>
                    <th>Date d'embauche</th>
                    <th>Biométrie</th>
                    <th>Statut</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($employes)): ?>
                    <tr><td colspan="8">
                        <div class="empty-state">
                            <i data-feather="users"></i>
                            <h5>Aucun employé trouvé</h5>
                            <p>Modifiez vos critères de recherche ou ajoutez un premier employé.</p>
                        </div>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($employes as $e): ?>
                    <tr>
                        <td><code style="font-size:.78rem;background:var(--slate-100);padding:2px 7px;border-radius:4px;"><?= sanitize($e['matricule']) ?></code></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="employee-avatar avatar-colors" style="background:<?= '#' . substr(md5($e['id']), 0, 6) ?>;">
                                    <?= strtoupper(substr($e['prenom'], 0, 1) . substr($e['nom'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight:600;"><?= sanitize($e['prenom'] . ' ' . $e['nom']) ?></div>
                                    <?php if ($e['email']): ?>
                                        <div style="font-size:.73rem;color:var(--slate-400);"><?= sanitize($e['email']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= sanitize($e['departement']) ?></td>
                        <td><?= sanitize($e['poste']) ?></td>
                        <td><?= formatDate($e['date_embauche']) ?></td>
                        <td>
                            <?php if ($e['biometric_id']): ?>
                                <span class="badge badge-entree"><i data-feather="zap" style="width:11px;height:11px;"></i> <?= sanitize($e['biometric_id']) ?></span>
                            <?php else: ?>
                                <span class="badge bg-secondary opacity-50">Non associé</span>
                            <?php endif; ?>
                        </td>
                        <td><?= formatStatutEmploye($e['statut']) ?></td>
                        <td>
                            <div style="display:flex;align-items:center;justify-content:center;gap:6px;">
                                <a href="<?= BASE_URL ?>/employes/form.php?id=<?= $e['id'] ?>" class="btn btn-icon btn-outline-primary" data-bs-toggle="tooltip" title="Modifier">
                                    <i data-feather="edit-2"></i>
                                </a>
                                <a href="<?= BASE_URL ?>/pointages/index.php?employe_id=<?= $e['id'] ?>" class="btn btn-icon btn-outline-secondary" data-bs-toggle="tooltip" title="Pointages">
                                    <i data-feather="clock"></i>
                                </a>
                                <button onclick="confirmDelete('<?= BASE_URL ?>/employes/delete.php?id=<?= $e['id'] ?>', 'Supprimer <?= sanitize($e['prenom'] . ' ' . $e['nom']) ?> ?')"
                                        class="btn btn-icon btn-danger" data-bs-toggle="tooltip" title="Supprimer">
                                    <i data-feather="trash-2"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- PAGINATION -->
<?php if ($totalPages > 1): ?>
<nav class="mt-4">
    <ul class="pagination justify-content-center">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a class="page-link" href="?page=<?= $p ?>&q=<?= urlencode($search) ?>&statut=<?= urlencode($statut) ?>&dept=<?= urlencode($dept) ?>"><?= $p ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<?php
$extraScripts = '<script>
// Recherche live côté client
document.getElementById("searchInput").addEventListener("input", function() {
    const val = this.value.toLowerCase();
    document.querySelectorAll("#employesTable tbody tr").forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(val) ? "" : "none";
    });
});
</script>';
include '../includes/footer.php';
?>
