<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Déjà connecté → rediriger vers dashboard
if (isLoggedIn()) {
    redirect(BASE_URL . '/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ? AND statut = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['mot_de_passe'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_nom']   = $user['nom'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role']  = $user['role'];
            logAction($pdo, 'LOGIN', 'Connexion réussie');
            redirect(BASE_URL . '/dashboard.php');
        } else {
            $error = 'Email ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/feather-icons"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-bg">
        <div class="login-orb login-orb-1"></div>
        <div class="login-orb login-orb-2"></div>
    </div>

    <div class="login-container">
        <div class="login-card">
            <!-- Logo / Header -->
            <div class="login-header">
                <div class="login-logo">
                    <i data-feather="zap"></i>
                </div>
                <h1 class="login-title"><?= APP_NAME ?></h1>
                <p class="login-subtitle">Système de Gestion de Pointage Palmaire</p>
            </div>

            <!-- Formulaire -->
            <form method="POST" action="" class="login-form" novalidate>
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                        <i data-feather="alert-circle" style="width:18px;height:18px;flex-shrink:0;"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'access_denied'): ?>
                    <div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
                        <i data-feather="shield" style="width:18px;height:18px;flex-shrink:0;"></i>
                        Accès refusé. Permissions insuffisantes.
                    </div>
                <?php endif; ?>

                <div class="form-group-login">
                    <label class="form-label-login" for="email">
                        <i data-feather="mail" style="width:15px;height:15px;"></i> Adresse e-mail
                    </label>
                    <div class="input-wrap">
                        <input type="email" id="email" name="email" class="form-control form-control-login"
                               placeholder="votre@email.com"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               required autocomplete="email">
                    </div>
                </div>

                <div class="form-group-login mt-3">
                    <label class="form-label-login" for="password">
                        <i data-feather="lock" style="width:15px;height:15px;"></i> Mot de passe
                    </label>
                    <div class="input-wrap input-password-wrap">
                        <input type="password" id="password" name="password" class="form-control form-control-login"
                               placeholder="••••••••" required autocomplete="current-password">
                        <button type="button" class="toggle-password" onclick="togglePassword()">
                            <i data-feather="eye" id="eye-icon" style="width:16px;height:16px;"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login mt-4">
                    <i data-feather="log-in" style="width:16px;height:16px;"></i>
                    Se connecter
                </button>
            </form>

            <!-- Comptes de demo -->
            <div class="login-demo mt-4">
                <p class="demo-title">Comptes de démonstration :</p>
                <div class="demo-accounts">
                    <div class="demo-account" onclick="fillLogin('admin@palmaire.com','admin123')">
                        <i data-feather="shield" style="width:14px;height:14px;"></i>
                        <div>
                            <strong>Admin</strong>
                            <span>admin@palmaire.com</span>
                        </div>
                    </div>
                    <div class="demo-account" onclick="fillLogin('rh@palmaire.com','rh123')">
                        <i data-feather="user" style="width:14px;height:14px;"></i>
                        <div>
                            <strong>RH</strong>
                            <span>rh@palmaire.com</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <p class="login-footer-text">
            &copy; <?= date('Y') ?> <?= COMPANY_NAME ?> — <?= APP_NAME ?> v<?= APP_VERSION ?>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        feather.replace();
        function togglePassword() {
            const input = document.getElementById('password');
            const icon  = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.setAttribute('data-feather', 'eye-off');
            } else {
                input.type = 'password';
                icon.setAttribute('data-feather', 'eye');
            }
            feather.replace();
        }
        function fillLogin(email, pass) {
            document.getElementById('email').value    = email;
            document.getElementById('password').value = pass;
        }
    </script>
</body>
</html>
