<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$editMode = false;
$employe  = null;
$id = (int)($_GET['id'] ?? 0);

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM employes WHERE id = ?");
    $stmt->execute([$id]);
    $employe = $stmt->fetch();
    if (!$employe) { redirect(BASE_URL . '/employes/index.php'); }
    $editMode = true;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'matricule'     => sanitize($_POST['matricule'] ?? ''),
        'nom'           => sanitize($_POST['nom'] ?? ''),
        'prenom'        => sanitize($_POST['prenom'] ?? ''),
        'departement'   => sanitize($_POST['departement'] ?? ''),
        'poste'         => sanitize($_POST['poste'] ?? ''),
        'date_embauche' => sanitize($_POST['date_embauche'] ?? ''),
        'biometric_id'  => sanitize($_POST['biometric_id'] ?? '') ?: null,
        'telephone'     => sanitize($_POST['telephone'] ?? '') ?: null,
        'email'         => sanitize($_POST['email'] ?? '') ?: null,
        'statut'        => in_array($_POST['statut'] ?? '', ['actif','inactif']) ? $_POST['statut'] : 'actif',
    ];

    if (empty($data['matricule'])) $errors[] = 'Le matricule est requis.';
    if (empty($data['nom']))       $errors[] = 'Le nom est requis.';
    if (empty($data['prenom']))    $errors[] = 'Le prénom est requis.';
    if (empty($data['departement'])) $errors[] = 'Le département est requis.';
    if (empty($data['poste']))     $errors[] = 'Le poste est requis.';
    if (empty($data['date_embauche'])) $errors[] = "La date d'embauche est requise.";

    if (empty($errors)) {
        // Vérif unicité matricule
        $checkStmt = $pdo->prepare("SELECT id FROM employes WHERE matricule=? AND id!=?");
        $checkStmt->execute([$data['matricule'], $id]);
        if ($checkStmt->fetch()) {
            $errors[] = "Ce matricule est déjà utilisé.";
        }
    }

    if (empty($errors)) {
        if ($editMode) {
            $stmt = $pdo->prepare("UPDATE employes SET matricule=?,nom=?,prenom=?,departement=?,poste=?,date_embauche=?,biometric_id=?,telephone=?,email=?,statut=? WHERE id=?");
            $stmt->execute(array_values($data) + [$id]);
            logAction($pdo, 'UPDATE_EMPLOYE', "Modification employé ID $id");
            setFlash('success', 'Employé modifié avec succès.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO employes (matricule,nom,prenom,departement,poste,date_embauche,biometric_id,telephone,email,statut) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute(array_values($data));
            logAction($pdo, 'CREATE_EMPLOYE', "Nouvel employé: " . $data['prenom'] . ' ' . $data['nom']);
            setFlash('success', 'Employé ajouté avec succès.');
        }
        redirect(BASE_URL . '/employes/index.php');
    }
}

$suggestMatricule  = $editMode ? $employe['matricule']  : generateMatricule($pdo);
$suggestBiometric  = $editMode ? $employe['biometric_id'] : generateBiometricId($pdo);
$depts = ['Informatique','Ressources Humaines','Comptabilité','Marketing','Direction','Logistique','Administration','Finance','Commercial','Production'];

$pageTitle  = $editMode ? 'Modifier l\'employé' : 'Ajouter un employé';
$breadcrumb = ['Employés', $editMode ? 'Modifier' : 'Ajouter'];
include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $editMode ? 'Modifier l\'employé' : 'Ajouter un employé' ?></h1>
        <p class="page-subtitle"><?= $editMode ? sanitize($employe['prenom'] . ' ' . $employe['nom']) : 'Remplissez le formulaire ci-dessous' ?></p>
    </div>
    <a href="<?= BASE_URL ?>/employes/index.php" class="btn btn-outline-secondary">
        <i data-feather="arrow-left"></i> Retour
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-4">
        <i data-feather="alert-circle"></i>
        <ul class="mb-0 ps-2">
            <?php foreach ($errors as $er): ?>
                <li><?= htmlspecialchars($er) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header-custom">
                    <span class="card-title-custom"><i data-feather="user"></i> Informations personnelles</span>
                </div>
                <div class="card-body-custom">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Prénom <span class="text-danger">*</span></label>
                            <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($editMode ? $employe['prenom'] : ($_POST['prenom'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($editMode ? $employe['nom'] : ($_POST['nom'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($editMode ? $employe['telephone'] : ($_POST['telephone'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">E-mail professionnel</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editMode ? $employe['email'] : ($_POST['email'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="section-divider">Informations professionnelles</div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Département <span class="text-danger">*</span></label>
                            <select name="departement" class="form-select" required>
                                <option value="">— Choisir —</option>
                                <?php foreach ($depts as $d): ?>
                                    <option value="<?= $d ?>" <?= ($editMode ? $employe['departement'] : ($_POST['departement'] ?? '')) === $d ? 'selected' : '' ?>><?= $d ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Poste / Fonction <span class="text-danger">*</span></label>
                            <input type="text" name="poste" class="form-control" value="<?= htmlspecialchars($editMode ? $employe['poste'] : ($_POST['poste'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date d'embauche <span class="text-danger">*</span></label>
                            <input type="date" name="date_embauche" class="form-control" value="<?= htmlspecialchars($editMode ? $employe['date_embauche'] : ($_POST['date_embauche'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Statut</label>
                            <select name="statut" class="form-select">
                                <option value="actif"   <?= ($editMode ? $employe['statut'] : 'actif') === 'actif'   ? 'selected' : '' ?>>Actif</option>
                                <option value="inactif" <?= ($editMode ? $employe['statut'] : 'actif') === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header-custom">
                    <span class="card-title-custom"><i data-feather="hash"></i> Identifiants</span>
                </div>
                <div class="card-body-custom">
                    <div class="mb-3">
                        <label class="form-label">Matricule <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" name="matricule" id="matriculeInput" class="form-control" value="<?= htmlspecialchars($suggestMatricule) ?>" required>
                            <?php if (!$editMode): ?>
                            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('matriculeInput').value='<?= $suggestMatricule ?>'" title="Génération auto">
                                <i data-feather="refresh-cw" style="width:14px;height:14px;"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ID Biométrique</label>
                        <div class="input-group">
                            <input type="text" name="biometric_id" id="biometricInput" class="form-control" placeholder="ex: BIO001" value="<?= htmlspecialchars($suggestBiometric ?? '') ?>">
                            <button type="button" class="btn btn-primary" onclick="simulateScan()" title="Simuler scan palmaire">
                                <i data-feather="zap" style="width:14px;height:14px;"></i> Scanner
                            </button>
                        </div>
                        <div id="scanStatus" class="mt-2" style="font-size:.78rem;color:var(--slate-400);display:none;">
                            <i data-feather="loader" style="width:12px;height:12px;"></i> Scan en cours...
                        </div>
                        <div class="form-text">Laissez vide si non encore associé.</div>
                    </div>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-body-custom d-flex flex-column gap-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i data-feather="save"></i>
                        <?= $editMode ? 'Enregistrer les modifications' : 'Ajouter l\'employé' ?>
                    </button>
                    <a href="<?= BASE_URL ?>/employes/index.php" class="btn btn-outline-secondary w-100">
                        <i data-feather="x"></i> Annuler
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
$extraScripts = '<script>
function simulateScan() {
    const status = document.getElementById("scanStatus");
    const input  = document.getElementById("biometricInput");
    status.style.display = "block";
    feather.replace();
    setTimeout(() => {
        input.value = "BIO" + String(Math.floor(Math.random() * 999) + 1).padStart(3,"0");
        status.innerHTML = \'<span style="color:var(--success)"><i data-feather="check-circle" style="width:12px;height:12px;"></i> Scan réussi !</span>\';
        feather.replace();
        setTimeout(() => { status.style.display = "none"; }, 2000);
    }, 1500);
}
</script>';
include '../includes/footer.php';
?>
