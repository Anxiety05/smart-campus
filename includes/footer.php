<?php
// ============================================================
// File: includes/footer.php
// Deskripsi: Template footer (dipakai admin & mahasiswa)
// ============================================================
?>
</div><!-- end main-wrapper -->

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Auto close alert setelah 4 detik
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert-auto-close');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 4000);
</script>

</body>
</html>