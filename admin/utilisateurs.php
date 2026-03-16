<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole(ROLE_ADMIN);
$pdo = getDB();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id       = (int)($_POST['id'] ?? 0);
        $nom      = sanitize($_POST['nom'] ?? '');
        $email    = sanitize($_POST['email'] ?? '');
        $role     = in_array($_POST['role']??'',['admin','rh']) ? $_POST['role'] : 'rh';
        $statut   = (int)($_POST['statut'] ?? 1);
        $password = trim($_POST['password'] ?? '');

        if (empty($nom))   $errors[] = 'Le nom est requis.';
        if (empty($email)) $errors[] = "L'email est requis.";

        // Unicité email
        if (empty($errors)) {
            $ck = $pdo->prepare("SELECT id FROM utilisateurs WHERE email=? AND id!=?");
            $ck->execute([$email, $id]);
            if ($ck->fetch()) $errors[] = 'Cet email est déjà utilisé.';
        }

        if (empty($errors)) {
            if ($id) {
                if (!empty($password)) {
                    $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,role=?,statut=?,mot_de_passe=? WHERE id=?")->execute([$nom,$email,$role,$statut,password_hash($password,PASSWORD_BCRYPT),$id]);
                } else {
                    $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,role=?,statut=? WHERE id=?")->execute([$nom,$email,$role,$statut,$id]);
                }
            } else {
                if (empty($password)) $errors[] = 'Le mot de passe est requis pour un nouvel utilisateur.';
                else $pdo->prepare("INSERT INTO utilisateurs (nom,email,mot_de_passe,role,statut) VALUES (?,?,?,?,?)")->execute([$nom,$email,password_hash($password,PASSWORD_BCRYPT),$role,$statut]);
            }
            if (empty($errors)) {
                setFlash('success', 'Utilisateur sauvegardé.');
                redirect(BASE_URL.'/admin/utilisateurs.php');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id !== (int)$_SESSION['user_id']) {
            $pdo->prepare("DELETE FROM utilisateurs WHERE id=?")->execute([$id]);
            setFlash('success', 'Utilisateur supprimé.');
        } else {
            setFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }
        redirect(BASE_URL.'/admin/utilisateurs.php');
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$editUser = null;
if ($editId) {
    $s = $pdo->prepare("SELECT * FROM utilisateurs WHERE id=?"); $s->execute([$editId]);
    $editUser = $s->fetch();
}

$utilisateurs = $pdo->query("SELECT * FROM utilisateurs ORDER BY nom")->fetchAll();

$pageTitle  = 'Gestion des Utilisateurs';
$breadcrumb = ['Administration', 'Utilisateurs'];
include '../includes/header.php';
?>
<div class="page-header">
    <div><h1 class="page-title">Gestion des Utilisateurs</h1>
    <p class="page-subtitle">Comptes Admin & RH</p></div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-3">
        <i data-feather="alert-circle"></i>
        <ul class="mb-0 ps-2"><?php foreach($errors as $e): ?><li><?=htmlspecialchars($e)?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header-custom"><span class="card-title-custom"><i data-feather="users"></i> Utilisateurs du système</span></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th style="text-align:center;">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($utilisateurs as $u): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <div class="user-avatar" style="width:32px;height:32px;font-size:.75rem;"><?=strtoupper(substr($u['nom'],0,1))?></div>
                                    <strong><?=sanitize($u['nom'])?></strong>
                                </div>
                            </td>
                            <td style="font-size:.83rem;"><?=sanitize($u['email'])?></td>
                            <td><?=$u['role']==='admin' ? '<span class="badge" style="background:rgba(139,92,246,.12);color:#7c3aed;">Admin</span>' : '<span class="badge badge-entree">RH</span>'?></td>
                            <td><?=$u['statut'] ? '<span class="badge badge-actif">Actif</span>' : '<span class="badge badge-inactif">Inactif</span>'?></td>
                            <td>
                                <div style="display:flex;justify-content:center;gap:5px;">
                                    <a href="?edit=<?=$u['id']?>" class="btn btn-icon btn-outline-primary" title="Modifier"><i data-feather="edit-2"></i></a>
                                    <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?=$u['id']?>">
                                        <button type="submit" class="btn btn-icon btn-danger" onclick="return confirm('Supprimer cet utilisateur ?')"><i data-feather="trash-2"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header-custom"><span class="card-title-custom"><i data-feather="user-plus"></i> <?=$editUser?'Modifier':'Ajouter'?> un utilisateur</span></div>
            <div class="card-body-custom">
                <form method="POST">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?=$editUser?$editUser['id']:0?>">
                    <div class="mb-3"><label class="form-label">Nom complet</label>
                        <input type="text" name="nom" class="form-control" value="<?=htmlspecialchars($editUser?$editUser['nom']:'')?>" required></div>
                    <div class="mb-3"><label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?=htmlspecialchars($editUser?$editUser['email']:'')?>" required></div>
                    <div class="mb-3"><label class="form-label">Rôle</label>
                        <select name="role" class="form-select">
                            <option value="rh"    <?=$editUser&&$editUser['role']==='rh'   ?'selected':''?>>Responsable RH</option>
                            <option value="admin" <?=$editUser&&$editUser['role']==='admin'?'selected':''?>>Administrateur</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">Statut</label>
                        <select name="statut" class="form-select">
                            <option value="1" <?=$editUser&&$editUser['statut']?'selected':''?>>Actif</option>
                            <option value="0" <?=$editUser&&!$editUser['statut']?'selected':''?>>Inactif</option>
                        </select>
                    </div>
                    <div class="mb-4"><label class="form-label">Mot de passe <?=$editUser?'(laisser vide pour ne pas changer)':''?></label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" <?=$editUser?'':'required'?> autocomplete="new-password"></div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1"><i data-feather="save"></i> <?=$editUser?'Modifier':'Créer'?></button>
                        <?php if ($editUser): ?><a href="<?=BASE_URL?>/admin/utilisateurs.php" class="btn btn-outline-secondary">Annuler</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
