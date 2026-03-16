<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Si déjà connecté, redirection vers le dashboard
if (isLoggedIn()) {
    redirect(BASE_URL . '/dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom      = sanitize($_POST['nom'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    // On s'assure que le rôle est restreint à admin ou rh
    $role     = in_array($_POST['role'] ?? '', ['admin', 'rh']) ? $_POST['role'] : 'rh';
    
    // Validation
    if (empty($nom) || empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } else {
        $pdo = getDB();
        
        // Vérification de l'unicité de l'email
        $stmt_check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt_check->execute([$email]);
        if ($stmt_check->fetch()) {
            $error = 'Cette adresse email est déjà utilisée.';
        } else {
            // Hachage du mot de passe avec BCrypt
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            // Insertion dans la base p_palmaire
            $stmt_insert = $pdo->prepare("
                INSERT INTO utilisateurs (nom, email, mot_de_passe, role, statut) 
                VALUES (?, ?, ?, ?, 1)
            ");
            
            try {
                $stmt_insert->execute([$nom, $email, $hashed_password, $role]);
                $success = 'Inscription réussie ! Vous pouvez maintenant vous connecter.';
                // Optionnel : on pourrait connecter l'utilisateur directement ici
            } catch (PDOException $e) {
                $error = 'Une erreur est survenue lors de l\'inscription.';
                // Ligne de débugging à retirer en production
                // error_log($e->getMessage()); 
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — <?= APP_NAME ?></title>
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
                    <i data-feather="user-plus"></i>
                </div>
                <h1 class="login-title">Créer un compte</h1>
                <p class="login-subtitle">Rejoignez le Système <?= APP_NAME ?></p>
            </div>

            <!-- Formulaire -->
            <form method="POST" action="register.php" class="login-form" novalidate>
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                        <i data-feather="alert-circle" style="width:18px;height:18px;flex-shrink:0;"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                        <i data-feather="check-circle" style="width:18px;height:18px;flex-shrink:0;"></i>
                        <div>
                            <?= htmlspecialchars($success) ?><br>
                            <a href="login.php" class="alert-link" style="font-size: 0.9rem;">→ Aller à la page de connexion</a>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group-login">
                    <label class="form-label-login" for="nom">
                        <i data-feather="user" style="width:15px;height:15px;"></i> Nom complet
                    </label>
                    <div class="input-wrap">
                        <input type="text" id="nom" name="nom" class="form-control form-control-login"
                               placeholder="Ex: Anas Dev"
                               value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                               required autocomplete="name">
                    </div>
                </div>

                <div class="form-group-login mt-3">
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
                    <label class="form-label-login" for="role">
                        <i data-feather="shield" style="width:15px;height:15px;"></i> Rôle
                    </label>
                    <div class="input-wrap">
                        <select id="role" name="role" class="form-control form-control-login" required style="appearance: auto; padding-right: 30px;">
                            <option value="rh" <?= (isset($_POST['role']) && $_POST['role'] === 'rh') ? 'selected' : '' ?>>Responsable RH</option>
                            <option value="admin" <?= (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : '' ?>>Administrateur</option>
                        </select>
                    </div>
                </div>

                <div class="form-group-login mt-3">
                    <label class="form-label-login" for="password">
                        <i data-feather="lock" style="width:15px;height:15px;"></i> Mot de passe
                    </label>
                    <div class="input-wrap input-password-wrap">
                        <input type="password" id="password" name="password" class="form-control form-control-login"
                               placeholder="••••••••" required autocomplete="new-password">
                        <button type="button" class="toggle-password" onclick="togglePassword()">
                            <i data-feather="eye" id="eye-icon" style="width:16px;height:16px;"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login mt-4">
                    <i data-feather="user-plus" style="width:16px;height:16px;"></i>
                    S'inscrire
                </button>
                
                <div class="text-center mt-4">
                    <a href="login.php" style="color: var(--slate-400); text-decoration: none; font-size: 0.9rem; transition: color 0.2s;">
                        Déjà un compte ? <span style="color: var(--accent);">Se connecter</span>
                    </a>
                </div>
            </form>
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
    </script>
</body>
</html>
