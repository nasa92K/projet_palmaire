<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole(ROLE_ADMIN);
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    setFlash('success', 'Paramètres enregistrés avec succès.');
    redirect(BASE_URL . '/admin/parametres.php');
}

// Statistiques système
$stats = [
    'employés actifs'      => $pdo->query("SELECT COUNT(*) FROM employes WHERE statut='actif'")->fetchColumn(),
    'pointages total'      => $pdo->query("SELECT COUNT(*) FROM pointages")->fetchColumn(),
    'absences total'       => $pdo->query("SELECT COUNT(*) FROM absences")->fetchColumn(),
    'utilisateurs actifs'  => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE statut=1")->fetchColumn(),
    'actions journal'      => $pdo->query("SELECT COUNT(*) FROM journal_actions")->fetchColumn(),
];

// Journal récent
$journal = $pdo->query("
    SELECT ja.*, u.nom FROM journal_actions ja
    LEFT JOIN utilisateurs u ON ja.utilisateur_id = u.id
    ORDER BY ja.created_at DESC LIMIT 15
")->fetchAll();

$pageTitle  = 'Paramètres du système';
$breadcrumb = ['Administration', 'Paramètres'];
include '../includes/header.php';
?>
<div class="page-header">
    <div><h1 class="page-title">Paramètres du Système</h1>
    <p class="page-subtitle">Configuration générale et journal d'actions</p></div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <!-- Infos Entreprise -->
        <div class="card mb-4">
            <div class="card-header-custom"><span class="card-title-custom"><i data-feather="settings"></i> Informations de l'entreprise</span></div>
            <div class="card-body-custom">
                <form method="POST">
                    <div class="mb-3"><label class="form-label">Nom de l'entreprise</label>
                        <input type="text" name="company_name" class="form-control" value="<?=COMPANY_NAME?>"></div>
                    <div class="mb-3"><label class="form-label">Email administrateur</label>
                        <input type="email" name="admin_email" class="form-control" value="admin@palmaire.com"></div>
                    <div class="mb-4"><label class="form-label">Fuseau horaire</label>
                        <select name="timezone" class="form-select">
                            <option selected>Africa/Casablanca</option>
                            <option>Europe/Paris</option>
                            <option>UTC</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i data-feather="save"></i> Enregistrer</button>
                </form>
            </div>
        </div>

        <!-- Terminal Biométrique -->
        <div class="card mb-4">
            <div class="card-header-custom">
                <span class="card-title-custom"><i data-feather="cpu"></i> Terminal Biométrique</span>
                <span class="badge bg-success">En ligne</span>
            </div>
            <div class="card-body-custom">
                <div class="stat-row"><span class="stat-label">Protocole</span><span class="stat-value">TCP/IP</span></div>
                <div class="stat-row"><span class="stat-label">Adresse IP</span><span class="stat-value">192.168.1.100</span></div>
                <div class="stat-row"><span class="stat-label">Port</span><span class="stat-value">4370</span></div>
                <div class="stat-row"><span class="stat-label">Modèle</span><span class="stat-value">PalmVein Pro 3</span></div>
                <div class="stat-row"><span class="stat-label">Mode</span><span class="stat-value">1:N (identification)</span></div>
                <div class="mt-3 d-flex gap-2">
                    <a href="<?=BASE_URL?>/pointages/terminal.php" class="btn btn-primary btn-sm"><i data-feather="cpu"></i> Ouvrir terminal</a>
                    <button class="btn btn-outline-secondary btn-sm"><i data-feather="refresh-cw"></i> Synchroniser</button>
                </div>
            </div>
        </div>

        <!-- Stats système -->
        <div class="card">
            <div class="card-header-custom"><span class="card-title-custom"><i data-feather="database"></i> Statistiques BDD</span></div>
            <div class="card-body-custom">
                <?php foreach ($stats as $label => $val): ?>
                    <div class="stat-row">
                        <span class="stat-label"><?=ucfirst($label)?></span>
                        <span class="stat-value"><?=number_format($val)?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header-custom">
                <span class="card-title-custom"><i data-feather="file-text"></i> Journal des actions</span>
                <span class="badge bg-secondary"><?=count($journal)?> récents</span>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Utilisateur</th><th>Action</th><th>Détails</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($journal as $j): ?>
                        <tr>
                            <td style="font-size:.83rem;font-weight:600;"><?=sanitize($j['nom']??'Système')?></td>
                            <td><code style="font-size:.75rem;background:var(--slate-100);padding:2px 6px;border-radius:4px;"><?=sanitize($j['action'])?></code></td>
                            <td style="font-size:.78rem;color:var(--slate-400);max-width:180px;"><?=sanitize(substr($j['details']??'',0,45))?></td>
                            <td style="font-size:.78rem;white-space:nowrap;"><?=formatDateTime($j['created_at'])?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($journal)): ?>
                            <tr><td colspan="4"><div class="empty-state py-4"><i data-feather="file"></i><h5>Journal vide</h5></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
