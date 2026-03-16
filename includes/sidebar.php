<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));

$navItems = [
    ['icon' => 'grid',        'label' => 'Tableau de bord', 'url' => '/dashboard.php',         'page' => 'dashboard.php',   'dir' => ''],
    ['icon' => 'users',       'label' => 'Employés',         'url' => '/employes/index.php',    'page' => 'index.php',       'dir' => 'employes'],
    ['icon' => 'clock',       'label' => 'Pointage',         'url' => '/pointages/index.php',   'page' => 'index.php',       'dir' => 'pointages'],
    ['icon' => 'calendar',    'label' => 'Absences',         'url' => '/absences/index.php',    'page' => 'index.php',       'dir' => 'absences'],
    ['icon' => 'watch',       'label' => 'Horaires',         'url' => '/horaires/index.php',    'page' => 'index.php',       'dir' => 'horaires'],
    ['icon' => 'bar-chart-2', 'label' => 'Rapports',         'url' => '/rapports/index.php',    'page' => 'index.php',       'dir' => 'rapports'],
    ['icon' => 'cpu',         'label' => 'Terminal',         'url' => '/pointages/terminal.php','page' => 'terminal.php',    'dir' => 'pointages'],
];

if (isAdmin()) {
    $navItems[] = ['icon' => 'settings', 'label' => 'Administration', 'url' => '/admin/utilisateurs.php', 'page' => '', 'dir' => 'admin'];
}
?>
<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <div class="logo-icon">
                <i data-feather="zap"></i>
            </div>
            <div class="logo-text">
                <span class="logo-name"><?= APP_NAME ?></span>
                <span class="logo-sub">Pointage Palmaire</span>
            </div>
        </div>
        <button class="sidebar-close d-lg-none" id="sidebarClose">
            <i data-feather="x"></i>
        </button>
    </div>

    <div class="sidebar-role-badge">
        <i data-feather="shield"></i>
        <?= $_SESSION['user_role'] === 'admin' ? 'Administrateur' : 'Responsable RH' ?>
    </div>

    <ul class="sidebar-nav">
        <?php foreach ($navItems as $item):
            $isActive = ($item['dir'] !== '' && $currentDir === $item['dir'])
                     || ($item['dir'] === '' && $currentPage === $item['page']);
        ?>
        <li class="sidebar-item <?= $isActive ? 'active' : '' ?>">
            <a class="sidebar-link" href="<?= BASE_URL . $item['url'] ?>">
                <i data-feather="<?= $item['icon'] ?>"></i>
                <span><?= $item['label'] ?></span>
                <?php if ($isActive): ?>
                    <span class="active-indicator"></span>
                <?php endif; ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>

    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/logout.php" class="sidebar-logout">
            <i data-feather="log-out"></i>
            <span>Déconnexion</span>
        </a>
    </div>
</nav>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
