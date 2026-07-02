<?php
/**
 * SponsorMap - Sponsor Detail Page
 * Displays detailed information of a single sponsor
 */

// Set page title
$page_title = 'Detail Sponsor';

// Include configuration
require_once '../config/database.php';

// Include header
include '../includes/header.php';
// Include navbar
include '../includes/navbar.php';

// Function to escape output
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Function to get status badge class
function getStatusBadgeClass($status) {
    $classes = [
        'Belum Dihubungi' => 'badge-status-belum',
        'Sudah Dihubungi' => 'badge-status-sudah',
        'Menunggu Respon' => 'badge-status-menunggu',
        'Tertarik' => 'badge-status-tertarik',
        'Ditolak' => 'badge-status-ditolak',
        'Deal' => 'badge-status-deal'
    ];
    return $classes[$status] ?? 'badge-secondary';
}

// Function to get tier badge class
function getTierBadgeClass($tier) {
    $classes = [
        'Bronze' => 'badge-tier-bronze',
        'Silver' => 'badge-tier-silver',
        'Gold' => 'badge-tier-gold',
        'Platinum' => 'badge-tier-platinum'
    ];
    return $classes[$tier] ?? 'badge-secondary';
}

// Get sponsor data
$sponsor = null;
$error = null;

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        $sponsor = querySingle("SELECT * FROM sponsors WHERE id = ?", [$id]);
        
        if (!$sponsor) {
            $error = 'Sponsor tidak ditemukan';
        }
        
    } catch (PDOException $e) {
        $error = "Error loading sponsor: " . $e->getMessage();
    }
} else {
    $error = 'ID sponsor tidak ditemukan';
}
?>

    <div class="container-fluid main-container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="bi bi-eye me-2"></i> Detail Sponsor</h1>
                    <p class="text-muted mb-0">Informasi lengkap sponsor</p>
                </div>
                <div>
                    <?php if ($sponsor): ?>
                        <a href="sponsor_edit.php?id=<?php echo e($sponsor['id']); ?>" class="btn btn-primary">
                            <i class="bi bi-pencil me-1"></i> Edit
                        </a>
                        <a href="sponsor_map.php" class="btn btn-outline-primary ms-2">
                            <i class="bi bi-map me-1"></i> Lihat Peta
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Display error if any -->
        <?php if ($error): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Display success message -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss>
                <i class="bi bi-check-circle me-2"></i>
                <?php echo e($_GET['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($sponsor): ?>

        <!-- Sponsor Detail Card -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="bi bi-building me-2"></i> <?php echo e($sponsor['nama_perusahaan']); ?>
                </h3>
            </div>
            <div class="card-body">
                <!-- Company Information -->
                <div class="section-header mb-4">
                    <h4><i class="bi bi-building me-2"></i> Informasi Perusahaan</h4>
                    <hr>
                </div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Perusahaan</label>
                            <p class="mb-0"><?php echo e($sponsor['nama_perusahaan']); ?></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tier</label>
                            <p class="mb-0">
                                <span class="badge <?php echo getTierBadgeClass($sponsor['tier']); ?>">
                                    <?php echo e($sponsor['tier']); ?>
                                </span>
                            </p>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Alamat</label>
                            <p class="mb-0"><?php echo nl2br(e($sponsor['alamat'])); ?></p>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Status</label>
                            <p class="mb-0">
                                <span class="badge <?php echo getStatusBadgeClass($sponsor['status']); ?>">
                                    <?php echo e($sponsor['status']); ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Map Section -->
                <div class="section-header mt-4 mb-4">
                    <h4><i class="bi bi-geo-alt me-2"></i> Lokasi</h4>
                    <hr>
                </div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Koordinat</label>
                            <p class="mb-0">
                                <i class="bi bi-geo me-1"></i> 
                                Latitude: <?php echo e($sponsor['latitude']); ?>, 
                                Longitude: <?php echo e($sponsor['longitude']); ?>
                            </p>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="card card-body">
                            <h5 class="mb-3"><i class="bi bi-map me-2"></i> Peta Lokasi</h5>
                            <div class="map-container" id="detailMap" style="height: 400px;"></div>
                            <small class="text-muted mt-2 d-block">
                                Lokasi sponsor di peta interaktif
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="section-header mt-4 mb-4">
                    <h4><i class="bi bi-person me-2"></i> Informasi Kontak</h4>
                    <hr>
                </div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Kontak</label>
                            <p class="mb-0"><?php echo e($sponsor['nama_kontak']); ?></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nomor WhatsApp</label>
                            <p class="mb-0">
                                <?php if ($sponsor['nomor_whatsapp']): ?>
                                    <a href="https://wa.me/62<?php echo preg_replace('/^0/', '', $sponsor['nomor_whatsapp']); ?>" 
                                       class="text-decoration-none" target="_blank">
                                        <i class="bi bi-whatsapp text-success me-1"></i>
                                        <?php echo e($sponsor['nomor_whatsapp']); ?>
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <p class="mb-0">
                                <?php if ($sponsor['email']): ?>
                                    <a href="mailto:<?php echo e($sponsor['email']); ?>" 
                                       class="text-decoration-none">
                                        <i class="bi bi-envelope text-primary me-1"></i>
                                        <?php echo e($sponsor['email']); ?>
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Additional Information -->
                <div class="section-header mt-4 mb-4">
                    <h4><i class="bi bi-sticky me-2"></i> Informasi Tambahan</h4>
                    <hr>
                </div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tanggal Follow Up Terakhir</label>
                            <p class="mb-0">
                                <?php echo $sponsor['tanggal_followup_terakhir'] ? 
                                    e(date('d M Y', strtotime($sponsor['tanggal_followup_terakhir']))) : '-'; ?>
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tanggal Follow Up Berikutnya</label>
                            <p class="mb-0">
                                <?php 
                                if ($sponsor['tanggal_followup_berikutnya']) {
                                    $followup_date = date('d M Y', strtotime($sponsor['tanggal_followup_berikutnya']));
                                    echo e($followup_date);
                                    
                                    // Check if follow up is needed
                                    if (strtotime($sponsor['tanggal_followup_berikutnya']) < strtotime(date('Y-m-d'))) {
                                        echo '<br><span class="badge bg-danger">Terlambat</span>';
                                    } elseif (strtotime($sponsor['tanggal_followup_berikutnya']) === strtotime(date('Y-m-d'))) {
                                        echo '<br><span class="badge bg-warning text-dark">Hari Ini</span>';
                                    }
                                } else {
                                    echo '-';
                                }
                                ?>
                            </p>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Catatan</label>
                            <p class="mb-0"><?php echo nl2br(e($sponsor['catatan'] ?? '-')); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Metadata -->
                <div class="section-header mt-4 mb-4">
                    <h4><i class="bi bi-clock me-2"></i> Informasi Sistem</h4>
                    <hr>
                </div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ID Sponsor</label>
                            <p class="mb-0"><code>#<?php echo e($sponsor['id']); ?></code></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ditambahkan Pada</label>
                            <p class="mb-0">
                                <?php echo e(date('d M Y H:i', strtotime($sponsor['created_at']))); ?>
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Diperbarui Pada</label>
                            <p class="mb-0">
                                <?php echo e(date('d M Y H:i', strtotime($sponsor['updated_at']))); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <div class="d-flex gap-2">
                    <a href="sponsor_edit.php?id=<?php echo e($sponsor['id']); ?>" class="btn btn-primary">
                        <i class="bi bi-pencil me-1"></i> Edit Sponsor
                    </a>
                    <a href="sponsor_delete.php?id=<?php echo e($sponsor['id']); ?>" 
                       class="btn btn-danger" 
                       onclick="return confirmDelete('Anda yakin ingin menghapus sponsor <?php echo e($sponsor["nama_perusahaan"]); ?>?', this.href)">
                        <i class="bi bi-trash me-1"></i> Hapus Sponsor
                    </a>
                    <a href="sponsors.php" class="btn btn-outline-secondary ms-auto">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
                    </a>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>

    <!-- Map Script -->
    <script>
        // Initialize detail map
        function initDetailMap() {
            <?php if ($sponsor): ?>
                const latitude = parseFloat(<?php echo e($sponsor['latitude']); ?>) || -8.6500;
                const longitude = parseFloat(<?php echo e($sponsor['longitude']); ?>) || 115.2167;
                
                const detailMap = L.map('detailMap').setView([latitude, longitude], 15);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                    maxZoom: 18
                }).addTo(detailMap);
                
                // Add marker with custom icon
                const status = '<?php echo e($sponsor['status']); ?>';
                const color = window.SponsorMap ? window.SponsorMap.getStatusColor(status) : '#6c757d';
                
                const customIcon = L.divIcon({
                    html: `<div class="marker-icon" style="background-color: ${color}; border: 2px solid white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="bi bi-geo-alt" style="color: white; font-size: 14px;"></i>
                            </div>`,
                    className: 'marker-custom',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15]
                });
                
                // Create marker
                const marker = L.marker([latitude, longitude], { icon: customIcon }).addTo(detailMap);
                
                // Add popup
                marker.bindPopup(`
                    <strong><?php echo e(addslashes($sponsor['nama_perusahaan'])); ?></strong><br>
                    <?php echo e(addslashes($sponsor['alamat'])); ?><br>
                    <hr>
                    <small>
                        <i class="bi bi-person me-1"></i> <?php echo e(addslashes($sponsor['nama_kontak'])); ?><br>
                        <i class="bi bi-phone me-1"></i> <?php echo e(addslashes($sponsor['nomor_whatsapp'] ?? '-')); ?><br>
                        <i class="bi bi-award me-1"></i> <?php echo e(addslashes($sponsor['tier'])); ?><br>
                        <i class="bi bi-activity me-1"></i> <?php echo e(addslashes($sponsor['status'])); ?>
                    </small>
                `);
                
                // Fit to marker
                detailMap.fitBounds(marker.getBounds(), { padding: [20, 20] });
                
                return detailMap;
            <?php endif; ?>
        }
        
        // Initialize map when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof L !== 'undefined') {
                window.detailMap = initDetailMap();
            }
        });
    </script>

<?php
// Include footer
include '../includes/footer.php';
?>
