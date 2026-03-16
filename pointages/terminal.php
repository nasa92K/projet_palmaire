<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = getDB();

$employes = $pdo->query("SELECT id, matricule, nom, prenom, departement, biometric_id FROM employes WHERE statut='actif' ORDER BY nom")->fetchAll();

// Derniers pointages du terminal (aujourd'hui)
$terminalLogs = $pdo->query("
    SELECT p.*, e.nom, e.prenom FROM pointages p
    JOIN employes e ON p.employe_id = e.id
    WHERE p.date_pointage = CURDATE() AND p.source = 'biometrique'
    ORDER BY p.heure_pointage DESC LIMIT 10
")->fetchAll();

$pageTitle  = 'Terminal Biométrique';
$breadcrumb = ['Pointage', 'Terminal Biométrique'];
include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Terminal Biométrique Palmaire</h1>
        <p class="page-subtitle">Simulation du terminal de reconnaissance palmaire</p>
    </div>
    <span class="badge bg-success d-flex align-items-center gap-2 px-3 py-2" style="font-size:.85rem;">
        <span class="status-dot dot-online"></span> Terminal en ligne
    </span>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="terminal-card">
            <div class="palm-scanner" id="palmScanner" onclick="startScan()">
                <div class="scanner-ring"></div>
                <i data-feather="hand" style="width:60px;height:60px;color:rgba(148,163,184,0.6);"></i>
            </div>
            <h4 style="color:white;font-weight:700;margin-bottom:8px;">P.Palmaire Terminal</h4>
            <p style="color:var(--slate-400);font-size:.875rem;margin-bottom:24px;">Placez votre paume sur le lecteur</p>

            <div class="d-flex gap-3 justify-content-center mb-4">
                <select id="biometricSelect" class="form-select" style="max-width:280px;">
                    <option value="">— Sélectionner un employé (simulation) —</option>
                    <?php foreach ($employes as $e): ?>
                        <option value="<?= $e['id'] ?>" data-biometric="<?= htmlspecialchars($e['biometric_id'] ?? 'N/A') ?>">
                            <?= sanitize($e['prenom'].' '.$e['nom']) ?> [<?= sanitize($e['biometric_id'] ?? 'non associé') ?>]
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="d-flex gap-3 justify-content-center">
                <button class="btn btn-success" onclick="registerPointage('entree')">
                    <i data-feather="log-in"></i> Entrée
                </button>
                <button class="btn btn-danger" onclick="registerPointage('sortie')">
                    <i data-feather="log-out"></i> Sortie
                </button>
            </div>

            <div id="scanResult" class="mt-4 p-3 rounded" style="display:none;background:rgba(255,255,255,0.06);"></div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header-custom">
                <span class="card-title-custom"><i data-feather="activity"></i> Journal du terminal — Aujourd'hui</span>
                <span style="font-size:.78rem;color:var(--slate-400);" id="logCount"><?= count($terminalLogs) ?> entrée(s)</span>
            </div>
            <div class="card-body-custom p-0">
                <ul class="activity-feed px-3" id="terminalLog">
                    <?php if (empty($terminalLogs)): ?>
                        <li class="activity-item" id="emptyLog">
                            <div class="empty-state py-4 w-100">
                                <i data-feather="clock"></i>
                                <p>Aucun pointage enregistré via terminal aujourd'hui.</p>
                            </div>
                        </li>
                    <?php else: ?>
                        <?php foreach ($terminalLogs as $l): ?>
                        <li class="activity-item">
                            <div class="activity-dot <?= $l['type']==='entree' ? 'dot-entree' : 'dot-sortie' ?>">
                                <i data-feather="<?= $l['type']==='entree' ? 'log-in' : 'log-out' ?>"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-name"><?= sanitize($l['prenom'].' '.$l['nom']) ?></div>
                                <div class="activity-meta"><?= formatTypePointage($l['type']) ?></div>
                            </div>
                            <div class="activity-time"><?= formatTime($l['heure_pointage']) ?></div>
                        </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = '<script>
function startScan() {
    const scanner = document.getElementById("palmScanner");
    scanner.classList.add("scanning");
    setTimeout(() => scanner.classList.remove("scanning"), 1500);
}

function registerPointage(type) {
    const select = document.getElementById("biometricSelect");
    const empId  = select.value;
    if (!empId) { alert("Sélectionnez un employé pour la simulation."); return; }
    
    const scanner = document.getElementById("palmScanner");
    scanner.classList.add("scanning");
    
    setTimeout(() => {
        scanner.classList.remove("scanning");
        fetch("' . BASE_URL . '/pointages/terminal_register.php", {
            method: "POST",
            headers: {"Content-Type":"application/x-www-form-urlencoded"},
            body: "employe_id=" + empId + "&type=" + type
        })
        .then(r => r.json())
        .then(data => {
            const result = document.getElementById("scanResult");
            result.style.display = "block";
            if (data.success) {
                result.style.color = "#10b981";
                result.innerHTML = \'<strong>✅ \' + data.message + \'</strong><br><small>\' + data.time + \'</small>\';
                addToLog(data.nom, type, data.time);
            } else {
                result.style.color = "#ef4444";
                result.innerHTML = \'<strong>❌ \' + data.message + \'</strong>\';
            }
            feather.replace();
            setTimeout(() => { result.style.display = "none"; }, 4000);
        });
    }, 1500);
}

function addToLog(nom, type, time) {
    const log  = document.getElementById("terminalLog");
    const dot  = type === "entree" ? "dot-entree" : "dot-sortie";
    const icon = type === "entree" ? "log-in" : "log-out";
    const label = type === "entree" ? "Entrée" : "Sortie";
    const badgeClass = type === "entree" ? "badge-entree" : "badge-sortie";
    const empty = document.getElementById("emptyLog");
    if (empty) empty.remove();
    
    const li = document.createElement("li");
    li.className = "activity-item";
    li.style.animation = "fadeInUp 0.3s ease";
    li.innerHTML = \'<div class="activity-dot \' + dot + \'"><i data-feather="\' + icon + \'"></i></div>\' +
        \'<div class="activity-content"><div class="activity-name">\' + nom + \'</div>\' +
        \'<div class="activity-meta"><span class="badge \' + badgeClass + \'">\' + label + \'</span></div></div>\' +
        \'<div class="activity-time">\' + time + \'</div>\';
    log.insertBefore(li, log.firstChild);
    feather.replace();
}
</script>';
include '../includes/footer.php';
?>
