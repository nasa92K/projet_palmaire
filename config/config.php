<?php
// ============================================================
// Configuration générale de l'application
// ============================================================

define('APP_NAME', 'P.Palmaire');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/P.palmaire');
define('COMPANY_NAME', 'Mon Entreprise');

// Chemins
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_URL', BASE_URL . '/assets');

// Session
define('SESSION_NAME', 'palmaire_session');
define('SESSION_LIFETIME', 3600); // 1 heure

// Rôles
define('ROLE_ADMIN', 'admin');
define('ROLE_RH', 'rh');

// Pagination
define('ITEMS_PER_PAGE', 15);

// Date/Heure
date_default_timezone_set('Africa/Casablanca');
