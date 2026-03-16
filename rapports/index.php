<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$typeRapport = sanitize($_GET['type'] ?? 'presence_journalier');
$dateDebut   = sanitize($_GET['date_debut'] ?? date('Y-m-d'));
$dateFin     = sanitize($_GET['date_fin']   ?? date('Y-m-d'));
$dept        = sanitize($_GET['dept'] ?? '');
$donnees     = [];

$rapports = [
    'presence_journalier' => 'Présence journalière',
    'presence_mensuel'    => 'Présence mensuelle',
    'retards'             => 'Liste des retards',
    'absences'            => 'Liste des absences',
    'heures_sup'          => 'Heures supplémentaires',
];

$depts = $pdo->query("SELECT DISTINCT departement FROM employes ORDER BY departement")->fetchAll(PDO::FETCH_COLUMN);

// Génération des données
if (in_array($typeRapport, array_keys($rapports))) {
    switch ($typeRapport) {
        case 'presence_journalier':
        case 'presence_mensuel':
            $dWhere = $typeRapport === 'presence_journalier'
                ? "p.date_pointage = '$dateDebut'"
                : "p.date_pointage BETWEEN '$dateDebut' AND '$dateFin'";
            $deptWhere = $dept ? "AND e.departement = " . $pdo->quote($dept) : '';
            $donnees = $pdo->query("
                SELECT e.matricule, e.nom, e.prenom, e.departement, e.poste,
                       p.date_pointage, p.heure_pointage, p.type
                FROM employes e
                LEFT JOIN pointages p ON e.id = p.employe_id AND $dWhere
                WHERE 1=1 $deptWhere
                ORDER BY e.nom, p.date_pointage, p.heure_pointage
            ")->fetchAll();
            break;

        case 'retards':
            $donnees = $pdo->query("
                SELECT e.matricule, e.nom, e.prenom, e.departement,
                       p.date_pointage, p.heure_pointage,
                       h.heure_debut, h.tolerance_retard
                FROM pointages p
                JOIN employes e ON p.employe_id = e.id
                CROSS JOIN horaires h ON h.id = 1
                WHERE p.type = 'entree'
                AND p.date_pointage BETWEEN '$dateDebut' AND '$dateFin'
                AND TIME(p.heure_pointage) > ADDTIME(h.heure_debut, SEC_TO_TIME(h.tolerance_retard * 60))
                " . ($dept ? "AND e.departement = " . $pdo->quote($dept) : '') . "
                ORDER BY p.date_pointage DESC, p.heure_pointage
            ")->fetchAll();
            break;

        case 'absences':
            $donnees = $pdo->query("
                SELECT e.matricule, e.nom, e.prenom, e.departement,
                       a.date_debut, a.date_fin, a.motif, a.statut
                FROM absences a
                JOIN employes e ON a.employe_id = e.id
                WHERE a.date_debut BETWEEN '$dateDebut' AND '$dateFin'
                " . ($dept ? "AND e.departement = " . $pdo->quote($dept) : '') . "
                ORDER BY a.date_debut DESC
            ")->fetchAll();
            break;

        case 'heures_sup':
            $donnees = $pdo->query("
                SELECT e.matricule, e.nom, e.prenom, e.departement,
                       p.date_pointage,
                       MIN(CASE WHEN p.type='entree' THEN p.heure_pointage END) as entree,
                       MAX(CASE WHEN p.type='sortie' THEN p.heure_pointage END) as sortie,
                       h.heure_fin
                FROM pointages p
                JOIN employes e ON p.employe_id = e.id
                CROSS JOIN horaires h ON h.id = 1
                WHERE p.date_pointage BETWEEN '$dateDebut' AND '$dateFin'
                " . ($dept ? "AND e.departement = " . $pdo->quote($dept) : '') . "
                GROUP BY e.id, p.date_pointage
                HAVING sortie > ADDTIME(h.heure_fin, '0:30:00')
                ORDER BY p.date_pointage DESC
            ")->fetchAll();
            break;
    }
}

$pageTitle  = 'Rapports';
$breadcrumb = ['Rapports'];
include '../includes/header.php';
?>
<div class="page-header">
    <div><h1 class="page-title">Rapports & Statistiques</h1>
    <p class="page-subtitle">Générez et exportez vos rapports de présence</p></div>
</div>

<!-- Formulaire de filtrage -->
<div class="card mb-4">
    <div class="card-header-custom"><span class="card-title-custom"><i data-feather="sliders"></i> Paramètres du rapport</span></div>
    <div class="card-body-custom">
        <form method="GET">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Type de rapport</label>
                    <select name="type" class="form-select" onchange="toggleDates(this.value)">
                        <?php foreach ($rapports as $val => $label): ?>
                            <option value="<?=$val?>" <?=$typeRapport===$val?'selected':''?>><?=$label?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2" id="col_date_debut"><label class="form-label">Date début</label>
                    <input type="date" name="date_debut" class="form-control" value="<?=htmlspecialchars($dateDebut)?>"></div>
                <div class="col-md-2" id="col_date_fin"><label class="form-label">Date fin</label>
                    <input type="date" name="date_fin" class="form-control" value="<?=htmlspecialchars($dateFin)?>"></div>
                <div class="col-md-3">
                    <label class="form-label">Département</label>
                    <select name="dept" class="form-select">
                        <option value="">Tous les départements</option>
                        <?php foreach ($depts as $d): ?><option value="<?=htmlspecialchars($d)?>" <?=$dept===$d?'selected':''?>><?=htmlspecialchars($d)?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i data-feather="search"></i> Générer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Résultats -->
<div class="card">
    <div class="card-header-custom">
        <span class="card-title-custom"><i data-feather="file-text"></i> <?=$rapports[$typeRapport]?></span>
        <div class="d-flex gap-2">
            <span class="badge bg-secondary"><?=count($donnees)?> résultat(s)</span>
            <a href="<?=BASE_URL?>/rapports/export_csv.php?<?=http_build_query($_GET)?>" class="btn btn-success btn-sm">
                <i data-feather="download"></i> Export Excel/CSV
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <?php if (empty($donnees)): ?>
            <div class="empty-state"><i data-feather="file-text"></i><h5>Aucune donnée</h5><p>Modifiez les paramètres et cliquez sur Générer.</p></div>
        <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <?php if (in_array($typeRapport, ['presence_journalier','presence_mensuel'])): ?>
                        <th>Matricule</th><th>Nom & Prénom</th><th>Département</th><th>Date</th><th>Heure</th><th>Type</th>
                    <?php elseif ($typeRapport === 'retards'): ?>
                        <th>Matricule</th><th>Nom & Prénom</th><th>Département</th><th>Date</th><th>Heure arrivée</th><th>Retard</th>
                    <?php elseif ($typeRapport === 'absences'): ?>
                        <th>Matricule</th><th>Nom & Prénom</th><th>Département</th><th>Début</th><th>Fin</th><th>Motif</th><th>Statut</th>
                    <?php elseif ($typeRapport === 'heures_sup'): ?>
                        <th>Matricule</th><th>Nom & Prénom</th><th>Département</th><th>Date</th><th>Entrée</th><th>Sortie</th><th>H.Sup (approx)</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($donnees as $row): ?>
                <tr>
                    <td><code style="font-size:.77rem;background:var(--slate-100);padding:2px 6px;border-radius:4px;"><?=sanitize($row['matricule'])?></code></td>
                    <td><?=sanitize($row['prenom'].' '.$row['nom'])?></td>
                    <td><?=sanitize($row['departement'])?></td>
                    <?php if (in_array($typeRapport, ['presence_journalier','presence_mensuel'])): ?>
                        <td><?=$row['date_pointage'] ? formatDate($row['date_pointage']) : '—'?></td>
                        <td><?=$row['heure_pointage'] ? formatTime($row['heure_pointage']) : '—'?></td>
                        <td><?=$row['type'] ? formatTypePointage($row['type']) : '<span class="badge badge-inactif">Absent</span>'?></td>
                    <?php elseif ($typeRapport === 'retards'): ?>
                        <td><?=formatDate($row['date_pointage'])?></td>
                        <td><strong><?=formatTime($row['heure_pointage'])?></strong></td>
                        <td><?php
                            $retardMin = round((strtotime($row['heure_pointage']) - strtotime($row['heure_debut']) - $row['tolerance_retard']*60) / 60);
                            echo "<span class='badge badge-sortie'>+{$retardMin} min</span>";
                        ?></td>
                    <?php elseif ($typeRapport === 'absences'): ?>
                        <td><?=formatDate($row['date_debut'])?></td>
                        <td><?=formatDate($row['date_fin'])?></td>
                        <td style="max-width:180px;"><?=sanitize(substr($row['motif'],0,40))?></td>
                        <td><?=formatStatutAbsence($row['statut'])?></td>
                    <?php elseif ($typeRapport === 'heures_sup'): ?>
                        <td><?=formatDate($row['date_pointage'])?></td>
                        <td><?=formatTime($row['entree'])?></td>
                        <td><?=formatTime($row['sortie'])?></td>
                        <td><?php
                            if ($row['sortie'] && $row['heure_fin']) {
                                $hSup = round((strtotime($row['sortie']) - strtotime($row['heure_fin'])) / 3600, 1);
                                echo "<span class='badge badge-entree'>+{$hSup}h</span>";
                            } else echo '—';
                        ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php
$extraScripts = '<script>
function toggleDates(type) {
    // Tous les types ont des dates, rien à cacher ici
}
</script>';
include '../includes/footer.php'; ?>
