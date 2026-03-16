<?php
// ============================================================
// Fonctions utilitaires
// ============================================================

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function displayFlash() {
    $flash = getFlash();
    if (!$flash) return '';
    $icons = ['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert-triangle', 'info' => 'info'];
    $icon = $icons[$flash['type']] ?? 'info';
    return '<div class="alert alert-' . $flash['type'] . ' alert-dismissible" role="alert">
        <i data-feather="' . $icon . '"></i> ' . htmlspecialchars($flash['message']) . '
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
}

function formatDate($date, $format = 'd/m/Y') {
    if (!$date) return '—';
    return date($format, strtotime($date));
}

function formatTime($time) {
    if (!$time) return '—';
    return date('H:i', strtotime($time));
}

function formatDateTime($datetime) {
    if (!$datetime) return '—';
    return date('d/m/Y H:i', strtotime($datetime));
}

function formatTypePointage($type) {
    $types = [
        'entree'      => ['label' => 'Entrée',       'class' => 'badge-entree'],
        'sortie'      => ['label' => 'Sortie',        'class' => 'badge-sortie'],
        'pause_debut' => ['label' => 'Début Pause',   'class' => 'badge-pause'],
        'pause_fin'   => ['label' => 'Fin Pause',     'class' => 'badge-pause'],
    ];
    $t = $types[$type] ?? ['label' => ucfirst($type), 'class' => 'bg-secondary'];
    return '<span class="badge ' . $t['class'] . '">' . $t['label'] . '</span>';
}

function formatStatutAbsence($statut) {
    $statuts = [
        'en_attente'    => ['label' => 'En attente',     'class' => 'bg-warning text-dark'],
        'justifiee'     => ['label' => 'Justifiée',      'class' => 'bg-success'],
        'non_justifiee' => ['label' => 'Non justifiée',  'class' => 'bg-danger'],
    ];
    $s = $statuts[$statut] ?? ['label' => ucfirst($statut), 'class' => 'bg-secondary'];
    return '<span class="badge ' . $s['class'] . '">' . $s['label'] . '</span>';
}

function formatStatutEmploye($statut) {
    if ($statut === 'actif') {
        return '<span class="badge badge-actif">Actif</span>';
    }
    return '<span class="badge badge-inactif">Inactif</span>';
}

function paginate($pdo, $query, $params, $page, $perPage = ITEMS_PER_PAGE) {
    $countQuery = "SELECT COUNT(*) as total FROM (" . $query . ") as sub";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];
    $totalPages = (int) ceil($total / $perPage);
    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare($query . " LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    return [
        'data'        => $data,
        'total'       => $total,
        'totalPages'  => $totalPages,
        'currentPage' => $page,
        'perPage'     => $perPage,
    ];
}

function generateMatricule($pdo) {
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(matricule, 4) AS UNSIGNED)) as max_num FROM employes WHERE matricule LIKE 'EMP%'");
    $row = $stmt->fetch();
    $next = ($row['max_num'] ?? 0) + 1;
    return 'EMP' . str_pad($next, 3, '0', STR_PAD_LEFT);
}

function generateBiometricId($pdo) {
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(biometric_id, 4) AS UNSIGNED)) as max_num FROM employes WHERE biometric_id LIKE 'BIO%'");
    $row = $stmt->fetch();
    $next = ($row['max_num'] ?? 0) + 1;
    return 'BIO' . str_pad($next, 3, '0', STR_PAD_LEFT);
}

function isRetard($heurePointage, $heureDebut, $tolerance) {
    $pointage = strtotime($heurePointage);
    $limite   = strtotime($heureDebut) + ($tolerance * 60);
    return $pointage > $limite;
}

function getDiffMinutes($heure1, $heure2) {
    return abs(strtotime($heure2) - strtotime($heure1)) / 60;
}
