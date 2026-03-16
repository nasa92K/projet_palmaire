// ============================================================
// P.PALMAIRE — Main JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // --- Sidebar Toggle (Mobile) ---
    const sidebar        = document.getElementById('sidebar');
    const sidebarToggle  = document.getElementById('sidebarToggle');
    const sidebarClose   = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function openSidebar() {
        if (sidebar)        sidebar.classList.add('is-open');
        if (sidebarOverlay) sidebarOverlay.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (sidebar)        sidebar.classList.remove('is-open');
        if (sidebarOverlay) sidebarOverlay.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    if (sidebarToggle)  sidebarToggle.addEventListener('click', openSidebar);
    if (sidebarClose)   sidebarClose.addEventListener('click', closeSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

    // --- Auto-dismiss Alerts ---
    const alerts = document.querySelectorAll('.alert.alert-success, .alert.alert-info');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });

    // --- Recherche en temps réel (tables) ---
    const searchInputs = document.querySelectorAll('[data-search-table]');
    searchInputs.forEach(input => {
        const tableId = input.getAttribute('data-search-table');
        const table   = document.querySelector(tableId);
        if (!table) return;

        input.addEventListener('input', () => {
            const val = input.value.toLowerCase().trim();
            const rows = table.querySelectorAll('tbody tr');
            let count = 0;
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const show = !val || text.includes(val);
                row.style.display = show ? '' : 'none';
                if (show) count++;
            });
            // Afficher message vide
            const empty = table.parentElement.querySelector('.no-results');
            if (empty) empty.style.display = count === 0 ? 'block' : 'none';
        });
    });

    // --- Confirmation Suppression ---
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', e => {
            const msg = btn.getAttribute('data-confirm') || 'Êtes-vous sûr de vouloir effectuer cette action ?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // --- Tooltips Bootstrap ---
    const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltips.forEach(t => new bootstrap.Tooltip(t, { trigger: 'hover' }));

    // --- Feather Icons re-init après AJAX ---
    window.reInitFeather = () => feather.replace();
});

// --- Fonction d'export utilitaire ---
window.triggerExport = function(url) {
    window.open(url, '_blank');
};

// --- Confirmation de suppression stylisée ---
window.confirmDelete = function(url, msg) {
    msg = msg || 'Voulez-vous vraiment supprimer cet élément ?';
    if (confirm(msg)) window.location.href = url;
};
