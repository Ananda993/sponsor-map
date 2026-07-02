<?php
/**
 * SponsorMap - Map View Page
 * Displays all sponsors on an interactive map using Leaflet.js
 */

// Set page title
$page_title = 'Peta Sponsor';

// Include configuration
require_once '../config/database.php';

// Include header
include '../includes/header.php';
// Include navbar
include '../includes/navbar.php';

// Get all sponsors for the map
try {
    $sponsors = query("SELECT * FROM sponsors ORDER BY tier DESC");
} catch (PDOException $e) {
    $error = "Error loading sponsors: " . $e->getMessage();
}

// Function to escape output
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}
?>

    <div class="container-fluid main-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="bi bi-map me-2"></i> Peta Sponsor</h1>
            <p class="text-muted mb-0">Lokasi semua sponsor yang terdaftar</p>
        </div>

        <!-- Display error if any -->
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Map Container -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="bi bi-geo-alt me-2"></i> Peta Interaktif
                    <span class="badge bg-primary ms-2"><?php echo count($sponsors ?? []); ?> Sponsor</span>
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="map-container map-fullscreen" id="sponsorMap"></div>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted">
                            <i class="bi bi-geo me-1"></i> Default: Denpasar, Bali
                        </span>
                    </div>
                    <div>
                        <button class="btn btn-outline-primary btn-sm" onclick="resetMapView()">
                            <i class="bi bi-arrow-clockwise me-1"></i> Reset View
                        </button>
                        <a href="sponsors.php" class="btn btn-primary btn-sm ms-2">
                            <i class="bi bi-list me-1"></i> Daftar Sponsor
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Legend -->
        <div class="card mt-4">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="bi bi-info-circle me-2"></i> Legenda Warna
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5 class="text-primary mb-3">Status Sponsor</h5>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="d-flex align-items-center">
                                <div class="marker-legend" style="background-color: #6c757d;"></div>
                                <span class="ms-2">Belum Dihubungi</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="marker-legend" style="background-color: #0dcaf0;"></div>
                                <span class="ms-2">Sudah Dihubungi</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="marker-legend" style="background-color: #ffc107;"></div>
                                <span class="ms-2">Menunggu Respon</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="marker-legend" style="background-color: #198754;"></div>
                                <span class="ms-2">Tertarik</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="marker-legend" style="background-color: #dc3545;"></div>
                                <span class="ms-2">Ditolak</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="marker-legend" style="background-color: #6f42c1;"></div>
                                <span class="ms-2">Deal</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h5 class="text-primary mb-3">Tier Sponsor</h5>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="d-flex align-items-center">
                                <span class="badge badge-tier-bronze fs-6">Bronze</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="badge badge-tier-silver fs-6">Silver</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="badge badge-tier-gold fs-6">Gold</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="badge badge-tier-platinum fs-6">Platinum</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Map Scripts -->
    <script>
        // Sponsor data for JavaScript
        window.sponsorData = <?php echo json_encode($sponsors ?? []); ?>;
        
        // Reset map view to default
        function resetMapView() {
            if (typeof window.SponsorMap !== 'undefined') {
                window.SponsorMap.fitToMarkers();
            }
        }
        
        // Additional Leaflet plugins (if needed)
        // These need to be loaded before map initialization
        function loadLeafletPlugins() {
            // Leaflet.locate plugin
            if (!L.control.locate) {
                var link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = 'https://cdn.jsdelivr.net/npm/leaflet.locatecontrol@0.79.0/dist/L.Control.Locate.min.css';
                document.head.appendChild(link);
                
                var script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/leaflet.locatecontrol@0.79.0/dist/L.Control.Locate.min.js';
                script.onload = function() {
                    if (typeof window.SponsorMap !== 'undefined') {
                        window.SponsorMap.init('sponsorMap', window.sponsorData);
                    }
                };
                document.head.appendChild(script);
            }
            
            // Leaflet.fullscreen plugin
            if (!L.control.fullscreen) {
                var script2 = document.createElement('script');
                script2.src = 'https://cdn.jsdelivr.net/npm/leaflet-fullscreen@3.0.0/Control.FullScreen.min.js';
                document.head.appendChild(script2);
            }
        }
        
        // Load plugins and initialize map
        document.addEventListener('DOMContentLoaded', function() {
            loadLeafletPlugins();
        });
        
        // Fallback initialization
        setTimeout(function() {
            if (typeof L !== 'undefined' && typeof window.SponsorMap !== 'undefined') {
                window.SponsorMap.init('sponsorMap', window.sponsorData);
            }
        }, 2000);
    </script>

<?php
// Include footer
include '../includes/footer.php';
?>
