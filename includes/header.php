<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$currentUser = getCurrentUser();

// Récupérer le nombre de notifications (retards du jour)
$pdo = getDB();
$notifCount = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) as c FROM pointages p 
        JOIN employes e ON p.employe_id = e.id
        JOIN horaires h ON 1=1
        WHERE p.date_pointage = CURDATE() AND p.type = 'entree'
        AND TIME(p.heure_pointage) > ADDTIME(h.heure_debut, SEC_TO_TIME(h.tolerance_retard * 60))
        LIMIT 1");
    $notifCount = $stmt->fetch()['c'] ?? 0;
} catch(Exception $e) {}

// Trouver la page active
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="P.Palmaire - Application de gestion de pointage biométrique palmaire">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?><?= APP_NAME ?></title>

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Font: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<div class="main-wrapper">
    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
                <i data-feather="menu"></i>
            </button>
            <nav aria-label="breadcrumb" class="d-none d-md-flex align-items-center ms-3">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard.php">Accueil</a></li>
                    <?php if (isset($breadcrumb)): foreach ($breadcrumb as $bc): ?>
                        <?php if ($bc === end($breadcrumb)): ?>
                            <li class="breadcrumb-item active"><?= sanitize($bc) ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item"><?= sanitize($bc) ?></li>
                        <?php endif; ?>
                    <?php endforeach; endif; ?>
                </ol>
            </nav>
        </div>
        <div class="topbar-right">
            <!-- Date/Heure live -->
            <div class="topbar-datetime d-none d-lg-flex">
                <i data-feather="calendar" class="me-1"></i>
                <span id="live-datetime"><?= date('d/m/Y H:i') ?></span>
            </div>
            <!-- Notifications -->
            <div class="dropdown notif-dropdown">
                <button class="icon-btn position-relative" data-bs-toggle="dropdown">
                    <i data-feather="bell"></i>
                    <?php if ($notifCount > 0): ?>
                        <span class="notif-badge"><?= $notifCount ?></span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-menu">
                    <div class="notif-header">
                        <span>Notifications</span>
                        <?php if ($notifCount > 0): ?>
                            <span class="badge bg-danger"><?= $notifCount ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($notifCount > 0): ?>
                        <div class="notif-item">
                            <i data-feather="clock" class="text-warning"></i>
                            <div>
                                <strong><?= $notifCount ?> retard(s)</strong> enregistré(s) aujourd'hui
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="notif-empty">
                            <i data-feather="check-circle" class="text-success"></i>
                            <p>Aucune notification</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Profil utilisateur -->
            <div class="dropdown">
                <button class="user-btn" data-bs-toggle="dropdown">
                    <div class="user-avatar">
                        <?= strtoupper(substr($currentUser['nom'], 0, 1)) ?>
                    </div>
                    <div class="user-info d-none d-md-block">
                        <span class="user-name"><?= sanitize($currentUser['nom']) ?></span>
                        <span class="user-role"><?= $currentUser['role'] === 'admin' ? 'Administrateur' : 'Responsable RH' ?></span>
                    </div>
                    <i data-feather="chevron-down" class="ms-2" style="width:14px;height:14px;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header"><?= sanitize($currentUser['email']) ?></h6></li>
                    <li><hr class="dropdown-divider"></li>
                    <?php if (isAdmin()): ?>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/utilisateurs.php">
                        <i data-feather="users"></i> Gestion utilisateurs
                    </a></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/parametres.php">
                        <i data-feather="settings"></i> Paramètres
                    </a></li>
                    <li><hr class="dropdown-divider"></li>
                    <?php endif; ?>
                    <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php">
                        <i data-feather="log-out"></i> Déconnexion
                    </a></li>
                </ul>
            </div>
        </div>
    </header>

    <!-- CONTENU PRINCIPAL -->
    <main class="main-content">
        <?= displayFlash() ?>
