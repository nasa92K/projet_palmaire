<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo = getDB();
$today = date('Y-m-d');

// KPIs
$totalEmployes   = $pdo->query("SELECT COUNT(*) FROM employes WHERE statut='actif'")->fetchColumn();
$presentsAujourd = $pdo->query("SELECT COUNT(DISTINCT employe_id) FROM pointages WHERE date_pointage='$today' AND type='entree'")->fetchColumn();
$absentAuj       = $totalEmployes - $presentsAujourd;

// Retards (entrée après heure_debut + tolérance)
$retardsAuj = $pdo->query("
    SELECT COUNT(DISTINCT p.employe_id) FROM pointages p
    CROSS JOIN horaires h ON h.id = 1
    WHERE p.date_pointage='$today' AND p.type='entree'
    AND TIME(p.heure_pointage) > ADDTIME(h.heure_debut, SEC_TO_TIME(h.tolerance_retard * 60))
")->fetchColumn();

// Absence déclarée aujourd'hui
$absencesEnCours = $pdo->query("SELECT COUNT(*) FROM absences WHERE '$today' BETWEEN date_debut AND date_fin")->fetchColumn();

// Derniers pointages
$derniersPointages = $pdo->query("
    SELECT p.*, e.nom, e.prenom, e.departement
    FROM pointages p
    JOIN employes e ON p.employe_id = e.id
    WHERE p.date_pointage = '$today'
    ORDER BY p.heure_pointage DESC
    LIMIT 12
")->fetchAll();

// Données graphique (7 derniers jours)
$chartData = [];
$chartLabels = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $label = date('d/m', strtotime($d));
    $count = $pdo->query("SELECT COUNT(DISTINCT employe_id) FROM pointages WHERE date_pointage='$d' AND type='entree'")->fetchColumn();
    $chartLabels[] = $label;
    $chartData[]   = (int)$count;
}

// Retards du jour (liste)
$retardsList = $pdo->query("
    SELECT p.heure_pointage, e.nom, e.prenom, e.departement,
           h.heure_debut, h.tolerance_retard
    FROM pointages p
    JOIN employes e ON p.employe_id = e.id
    CROSS JOIN horaires h ON h.id = 1
    WHERE p.date_pointage='$today' AND p.type='entree'
    AND TIME(p.heure_pointage) > ADDTIME(h.heure_debut, SEC_TO_TIME(h.tolerance_retard * 60))
    ORDER BY p.heure_pointage
    LIMIT 5
")->fetchAll();

$pageTitle = 'Tableau de bord';
$breadcrumb = ['Tableau de bord'];
include 'includes/header.php';
?>
<!-- PAGE HEADER -->
<div class="page-header">
    <div>
        <h1 class="page-title">Tableau de bord</h1>
        <p class="page-subtitle">Bienvenue, <?= sanitize($currentUser['nom']) ?> — <?= date('l d F Y', strtotime($today)) ?></p>
    </div>
    <a href="<?= BASE_URL ?>/pointages/terminal.php" class="btn btn-primary">
        <i data-feather="cpu"></i> Terminal Biométrique
    </a>
</div>

<!-- KPI CARDS -->
<div class="kpi-grid">
    <div class="kpi-card" style="animation-delay:0s">
        <div class="kpi-icon kpi-icon-blue"><i data-feather="users"></i></div>
        <div>
            <div class="kpi-value"><?= $totalEmployes ?></div>
            <div class="kpi-label">Total Employés</div>
        </div>
    </div>
    <div class="kpi-card" style="animation-delay:0.05s">
        <div class="kpi-icon kpi-icon-green"><i data-feather="user-check"></i></div>
        <div>
            <div class="kpi-value"><?= $presentsAujourd ?></div>
            <div class="kpi-label">Présents Aujourd'hui</div>
            <div class="kpi-trend trend-up">
                <i data-feather="arrow-up"></i>
                <?= round($totalEmployes > 0 ? ($presentsAujourd / $totalEmployes) * 100 : 0) ?>% de présence
            </div>
        </div>
    </div>
    <div class="kpi-card" style="animation-delay:0.1s">
        <div class="kpi-icon kpi-icon-orange"><i data-feather="clock"></i></div>
        <div>
            <div class="kpi-value"><?= $retardsAuj ?></div>
            <div class="kpi-label">Retards du Jour</div>
        </div>
    </div>
    <div class="kpi-card" style="animation-delay:0.15s">
        <div class="kpi-icon kpi-icon-red"><i data-feather="user-x"></i></div>
        <div>
            <div class="kpi-value"><?= $absencesEnCours ?></div>
            <div class="kpi-label">Absences en Cours</div>
        </div>
    </div>
</div>

<!-- GRAPHIQUE + RETARDS -->
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header-custom">
                <span class="card-title-custom"><i data-feather="bar-chart-2"></i> Présences (7 derniers jours)</span>
            </div>
            <div class="card-body-custom">
                <div class="chart-container" style="height:240px;">
                    <canvas id="presenceChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header-custom">
                <span class="card-title-custom"><i data-feather="alert-triangle"></i> Retards du jour</span>
                <?php if ($retardsAuj > 0): ?>
                    <span class="badge bg-warning text-dark"><?= $retardsAuj ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body-custom">
                <?php if (empty($retardsList)): ?>
                    <div class="empty-state py-4">
                        <i data-feather="check-circle"></i>
                        <h5>Aucun retard !</h5>
                        <p>Tous les employés sont à l'heure.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($retardsList as $r): ?>
                        <div class="stat-row">
                            <div>
                                <div style="font-weight:600;font-size:.85rem;"><?= sanitize($r['prenom'] . ' ' . $r['nom']) ?></div>
                                <div style="font-size:.73rem;color:var(--slate-400);"><?= sanitize($r['departement']) ?></div>
                            </div>
                            <span class="badge badge-sortie"><?= formatTime($r['heure_pointage']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ACTIVITÉ RÉCENTE + ABSENCES -->
<div class="row g-4">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header-custom">
                <span class="card-title-custom"><i data-feather="activity"></i> Activité de pointage — Aujourd'hui</span>
                <a href="<?= BASE_URL ?>/pointages/index.php" class="btn btn-outline-secondary btn-sm">
                    <i data-feather="list"></i> Voir tout
                </a>
            </div>
            <div class="card-body-custom p-0">
                <?php if (empty($derniersPointages)): ?>
                    <div class="empty-state">
                        <i data-feather="clock"></i>
                        <h5>Aucun pointage aujourd'hui</h5>
                        <p>Les pointages de la journée apparaîtront ici.</p>
                    </div>
                <?php else: ?>
                    <ul class="activity-feed px-3">
                        <?php foreach ($derniersPointages as $p): 
                            $dotClass = $p['type'] === 'entree' ? 'dot-entree' : ($p['type'] === 'sortie' ? 'dot-sortie' : 'dot-pause');
                            $icon = $p['type'] === 'entree' ? 'log-in' : ($p['type'] === 'sortie' ? 'log-out' : 'coffee');
                        ?>
                        <li class="activity-item">
                            <div class="activity-dot <?= $dotClass ?>">
                                <i data-feather="<?= $icon ?>"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-name"><?= sanitize($p['prenom'] . ' ' . $p['nom']) ?></div>
                                <div class="activity-meta">
                                    <span><?= sanitize($p['departement']) ?></span>
                                    <span>•</span>
                                    <?= formatTypePointage($p['type']) ?>
                                </div>
                            </div>
                            <div class="activity-time"><?= formatTime($p['heure_pointage']) ?></div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header-custom">
                <span class="card-title-custom"><i data-feather="calendar"></i> Absences en cours</span>
                <a href="<?= BASE_URL ?>/absences/index.php" class="btn btn-outline-secondary btn-sm">
                    <i data-feather="list"></i> Voir tout
                </a>
            </div>
            <div class="card-body-custom">
                <?php
                $absences = $pdo->query("
                    SELECT a.*, e.nom, e.prenom, e.departement
                    FROM absences a
                    JOIN employes e ON a.employe_id = e.id
                    WHERE '$today' BETWEEN a.date_debut AND a.date_fin
                    LIMIT 5
                ")->fetchAll();
                ?>
                <?php if (empty($absences)): ?>
                    <div class="empty-state py-3">
                        <i data-feather="check-circle"></i>
                        <h5>Aucune absence</h5>
                        <p>Aucune absence en cours.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($absences as $ab): ?>
                        <div class="stat-row">
                            <div>
                                <div style="font-weight:600;font-size:.85rem;"><?= sanitize($ab['prenom'] . ' ' . $ab['nom']) ?></div>
                                <div style="font-size:.73rem;color:var(--slate-400);"><?= sanitize(substr($ab['motif'], 0, 35)) ?></div>
                            </div>
                            <?= formatStatutAbsence($ab['statut']) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Liens rapides -->
        <div class="card mt-4">
            <div class="card-header-custom">
                <span class="card-title-custom"><i data-feather="zap"></i> Actions rapides</span>
            </div>
            <div class="card-body-custom d-flex flex-column gap-2">
                <a href="<?= BASE_URL ?>/employes/form.php" class="btn btn-outline-primary w-100">
                    <i data-feather="user-plus"></i> Ajouter un employé
                </a>
                <a href="<?= BASE_URL ?>/pointages/ajouter.php" class="btn btn-outline-secondary w-100">
                    <i data-feather="clock"></i> Saisir un pointage
                </a>
                <a href="<?= BASE_URL ?>/absences/form.php" class="btn btn-outline-secondary w-100">
                    <i data-feather="calendar"></i> Déclarer une absence
                </a>
                <a href="<?= BASE_URL ?>/rapports/index.php" class="btn btn-outline-secondary w-100">
                    <i data-feather="file-text"></i> Générer un rapport
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = '
<script>
(function() {
    const ctx = document.getElementById("presenceChart").getContext("2d");
    new Chart(ctx, {
        type: "bar",
        data: {
            labels: ' . json_encode($chartLabels) . ',
            datasets: [{
                label: "Présents",
                data: ' . json_encode($chartData) . ',
                backgroundColor: "rgba(59,130,246,0.18)",
                borderColor: "rgba(59,130,246,0.85)",
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { 
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { family: "Inter", size: 11 } },
                    grid: { color: "rgba(0,0,0,0.05)" }
                },
                x: { 
                    ticks: { font: { family: "Inter", size: 11 } },
                    grid: { display: false }
                }
            }
        }
    });
})();
</script>';
include 'includes/footer.php';
?>
