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

$titres = [
    'presence_journalier' => 'Rapport_Presence_Journalier',
    'presence_mensuel'    => 'Rapport_Presence_Mensuel',
    'retards'             => 'Rapport_Retards',
    'absences'            => 'Rapport_Absences',
    'heures_sup'          => 'Rapport_Heures_Sup',
];

$filename = ($titres[$typeRapport] ?? 'Rapport') . '_' . date('Ymd') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache');

// BOM pour Excel
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');

$deptWhere = $dept ? "AND e.departement = " . $pdo->quote($dept) : '';

switch ($typeRapport) {
    case 'presence_journalier':
    case 'presence_mensuel':
        $dWhere = $typeRapport === 'presence_journalier'
            ? "p.date_pointage = '$dateDebut'"
            : "p.date_pointage BETWEEN '$dateDebut' AND '$dateFin'";
        fputcsv($out, ['Matricule','Nom','Prénom','Département','Poste','Date','Heure','Type'], ';');
        $rows = $pdo->query("
            SELECT e.matricule, e.nom, e.prenom, e.departement, e.poste,
                   p.date_pointage, p.heure_pointage, p.type
            FROM employes e LEFT JOIN pointages p ON e.id=p.employe_id AND $dWhere
            WHERE 1=1 $deptWhere ORDER BY e.nom, p.date_pointage
        ")->fetchAll();
        foreach ($rows as $r) {
            fputcsv($out, [$r['matricule'],$r['nom'],$r['prenom'],$r['departement'],$r['poste'],
                $r['date_pointage'] ? date('d/m/Y',strtotime($r['date_pointage'])) : 'Absent',
                $r['heure_pointage'] ? date('H:i',strtotime($r['heure_pointage'])) : '',
                $r['type'] ?? ''], ';');
        }
        break;

    case 'retards':
        fputcsv($out, ['Matricule','Nom','Prénom','Département','Date','Heure arrivée','Retard (min)'], ';');
        $rows = $pdo->query("
            SELECT e.matricule, e.nom, e.prenom, e.departement,
                   p.date_pointage, p.heure_pointage, h.heure_debut, h.tolerance_retard
            FROM pointages p JOIN employes e ON p.employe_id=e.id
            CROSS JOIN horaires h ON h.id=1
            WHERE p.type='entree' AND p.date_pointage BETWEEN '$dateDebut' AND '$dateFin'
            AND TIME(p.heure_pointage) > ADDTIME(h.heure_debut, SEC_TO_TIME(h.tolerance_retard*60))
            $deptWhere ORDER BY p.date_pointage DESC
        ")->fetchAll();
        foreach ($rows as $r) {
            $retardMin = round((strtotime($r['heure_pointage'])-strtotime($r['heure_debut'])-$r['tolerance_retard']*60)/60);
            fputcsv($out, [$r['matricule'],$r['nom'],$r['prenom'],$r['departement'],
                date('d/m/Y',strtotime($r['date_pointage'])),
                date('H:i',strtotime($r['heure_pointage'])),
                "+$retardMin"], ';');
        }
        break;

    case 'absences':
        fputcsv($out, ['Matricule','Nom','Prénom','Département','Date début','Date fin','Durée (jours)','Motif','Statut'], ';');
        $rows = $pdo->query("
            SELECT e.matricule, e.nom, e.prenom, e.departement,
                   a.date_debut, a.date_fin, a.motif, a.statut
            FROM absences a JOIN employes e ON a.employe_id=e.id
            WHERE a.date_debut BETWEEN '$dateDebut' AND '$dateFin'
            $deptWhere ORDER BY a.date_debut DESC
        ")->fetchAll();
        foreach ($rows as $r) {
            $dur = (int)((strtotime($r['date_fin'])-strtotime($r['date_debut']))/86400)+1;
            fputcsv($out, [$r['matricule'],$r['nom'],$r['prenom'],$r['departement'],
                date('d/m/Y',strtotime($r['date_debut'])),
                date('d/m/Y',strtotime($r['date_fin'])),
                $dur,$r['motif'],$r['statut']], ';');
        }
        break;

    case 'heures_sup':
        fputcsv($out, ['Matricule','Nom','Prénom','Département','Date','Heure entrée','Heure sortie','H.Sup (heures)'], ';');
        $rows = $pdo->query("
            SELECT e.matricule, e.nom, e.prenom, e.departement, p.date_pointage,
                   MIN(CASE WHEN p.type='entree' THEN p.heure_pointage END) as entree,
                   MAX(CASE WHEN p.type='sortie' THEN p.heure_pointage END) as sortie,
                   h.heure_fin
            FROM pointages p JOIN employes e ON p.employe_id=e.id CROSS JOIN horaires h ON h.id=1
            WHERE p.date_pointage BETWEEN '$dateDebut' AND '$dateFin'
            $deptWhere
            GROUP BY e.id, p.date_pointage HAVING sortie > ADDTIME(h.heure_fin,'0:30:00')
            ORDER BY p.date_pointage DESC
        ")->fetchAll();
        foreach ($rows as $r) {
            $hSup = $r['sortie'] && $r['heure_fin'] ? round((strtotime($r['sortie'])-strtotime($r['heure_fin']))/3600,1) : 0;
            fputcsv($out, [$r['matricule'],$r['nom'],$r['prenom'],$r['departement'],
                date('d/m/Y',strtotime($r['date_pointage'])),
                $r['entree'] ? date('H:i',strtotime($r['entree'])) : '',
                $r['sortie'] ? date('H:i',strtotime($r['sortie'])) : '',
                $hSup], ';');
        }
        break;
}

fclose($out);
exit;
