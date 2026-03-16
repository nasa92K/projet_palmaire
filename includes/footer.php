    </main><!-- /.main-content -->
</div><!-- /.main-wrapper -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
    // Initialiser Feather Icons
    feather.replace();

    // Horloge en temps réel
    function updateClock() {
        const el = document.getElementById('live-datetime');
        if (el) {
            const now = new Date();
            const d = now.toLocaleDateString('fr-FR', {day:'2-digit',month:'2-digit',year:'numeric'});
            const t = now.toLocaleTimeString('fr-FR', {hour:'2-digit',minute:'2-digit'});
            el.textContent = d + ' ' + t;
        }
    }
    setInterval(updateClock, 1000);
</script>
<?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
