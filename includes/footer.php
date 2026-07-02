<?php
/**
 * Footer Include File
 * SponsorMap Application
 * 
 * Berisi footer Bootstrap 5 dan JavaScript scripts
 */

// Determine base URL for assets
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$is_in_pages = strpos($script_name, '/pages/') !== false || strpos($script_name, '\\pages\\') !== false;
$base_url = $is_in_pages ? '../' : '';
?>

    <!-- Main Footer -->
    <footer class="bg-light py-4 mt-5">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0 text-muted">
                        <i class="bi bi-geo-alt-fill me-1"></i>
                        SponsorMap - Aplikasi Manajemen Sponsor
                    </p>
                    <p class="mb-0 text-muted small">
                        Built with PHP, MySQL, Bootstrap 5 & Leaflet.js
                    </p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="mb-0 text-muted small">
                        &copy; <?php echo date('Y'); ?> SponsorMap. All rights reserved.
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle (includes Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Leaflet.js -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="<?php echo $base_url; ?>assets/js/map.js"></script>
    
    <!-- Confirmation for delete actions -->
    <script>
        function confirmDelete(message = 'Anda yakin ingin menghapus data ini?', url) {
            if (confirm(message)) {
                window.location.href = url;
            }
            return false;
        }
        
        // Auto-dismiss alert after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert[data-auto-dismiss]');
            alerts.forEach(function(alert) {
                var bootstrapAlert = bootstrap.Alert.getInstance(alert);
                if (bootstrapAlert) {
                    bootstrapAlert.close();
                }
            });
        }, 5000);
    </script>
    
    <!-- Additional page-specific scripts can be added here -->
    <?php if (isset($page_scripts)): echo $page_scripts; endif; ?>

</body>
</html>
