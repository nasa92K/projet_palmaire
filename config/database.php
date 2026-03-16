<?php
// ============================================================
// Configuration de la base de données
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'p_palmaire');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
                <h2 style="color:#dc2626;">❌ Erreur de connexion à la base de données</h2>
                <p style="color:#6b7280;">Vérifiez que MySQL est démarré et que la base <strong>palmaire</strong> existe.</p>
                <code style="background:#f3f4f6;padding:8px 16px;border-radius:6px;">' . htmlspecialchars($e->getMessage()) . '</code>
                </div>');
        }
    }
    return $pdo;
}
