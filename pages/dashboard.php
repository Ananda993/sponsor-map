<?php
/**
 * SponsorMap - Dashboard Page
 * This page displays the dashboard statistics and information
 */

// Set page title
$page_title = 'Dashboard';

// Include configuration
require_once '../config/database.php';

// Include header
include '../includes/header.php';
// Include navbar
include '../includes/navbar.php';

// Get dashboard statistics
try {
    // Total sponsors
    $total_sponsors = getCount("SELECT COUNT(*) FROM sponsors");
    
    // Sponsors by status
    $status_query = query("SELECT status, COUNT(*) as count FROM sponsors GROUP BY status");
    $status_counts = [];
    foreach ($status_query as $row) {
        $status_counts[$row['status']] = $row['count'];
    }
    
    // Sponsors by tier
    $tier_query = query("SELECT tier, COUNT(*) as count FROM sponsors GROUP BY tier");
    $tier_counts = [];
    foreach ($tier_query as $row) {
        $tier_counts[$row['tier']] = $row['count'];
    }
    
    // Follow up needed (today or past dates)
    $today = date('Y-m-d');
    $followup_query = query(
        "SELECT * FROM sponsors WHERE tanggal_followup_berikutnya IS NOT NULL 
         AND tanggal_followup_berikutnya <= ? 
         AND status != 'Deal' 
         ORDER BY tanggal_followup_berikutnya ASC",
        [$today]
    );
    
    // Recent sponsors
    $recent_query = query("SELECT * FROM sponsors ORDER BY created_at DESC LIMIT 5");
    
} catch (PDOException $e) {
    $error = "Error loading dashboard data: " . $e->getMessage();
}

// Define status and tier options
$status_options = [
    'Belum Dihubungi',
    'Sudah Dihubungi', 
    'Menunggu Respon',
    'Tertarik',
    'Ditolak',
    'Deal'
];

$tier_options = ['Bronze', 'Silver', 'Gold', 'Platinum'];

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

// Function to get status icon
function getStatusIcon($status) {
    $icons = [
        'Belum Dihubungi' => 'person-x',
        'Sudah Dihubungi' => 'person-check',
        'Menunggu Respon' => 'clock',
        'Tertarik' => 'hand-thumbs-up',
        'Ditolak' => 'hand-thumbs-down',
        'Deal' => 'award'
    ];
    return $icons[$status] ?? 'geo-alt';
}

// Function to escape output
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}
?>

    <div class="container-fluid main-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="bi bi-speedometer2 me-2"></i> Dashboard</h1>
            <p class="text-muted mb-0">Ringkasan data sponsor</p>
        </div>

        <!-- Display error if any -->
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Row -->
        <div class="row mb-4">
            <!-- Total Sponsors -->
            <div class="col-lg-3 col-md-6 col-12 mb-4">
                <div class="card stat-card stat-card-blue h-100">
                    <div class="card-body">
                        <div class="stat-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div class="stat-value"><?php echo e($total_sponsors ?? '0'); ?></div>
                        <div class="stat-label">Total Sponsor</div>
                    </div>
                </div>
            </div>

            <!-- Sponsors by Status -->
            <?php foreach ($status_options as $status): ?>
                <div class="col-lg-3 col-md-6 col-12 mb-4">
                    <div class="card stat-card stat-card-yellow h-100">
                        <div class="card-body">
                            <div class="stat-icon">
                                <i class="bi bi-<?php echo getStatusIcon($status); ?>"></i>
                            </div>
                            <div class="stat-value"><?php echo e($status_counts[$status] ?? '0'); ?></div>
                            <div class="stat-label"><?php echo e($status); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Tier Statistics Row -->
        <div class="row mb-4">
            <div class="col-12 mb-3">
                <h3 class="dashboard-section">
                    <i class="bi bi-award me-2"></i> Sponsor berdasarkan Tier
                </h3>
            </div>
            <?php foreach ($tier_options as $tier): ?>
                <div class="col-lg-3 col-md-6 col-12 mb-4">
                    <div class="card stat-card stat-card-purple h-100">
                        <div class="card-body">
                            <div class="stat-icon">
                                <i class="bi bi-gem"></i>
                            </div>
                            <div class="stat-value"><?php echo e($tier_counts[$tier] ?? '0'); ?></div>
                            <div class="stat-label">Tier <?php echo e($tier); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Follow Up Section -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0">
                            <i class="bi bi-bell me-2"></i> Perlu Follow Up Hari Ini
                            <span class="badge bg-danger ms-2"><?php echo count($followup_query ?? []); ?></span>
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($followup_query)): ?>
                            <div class="alert alert-info mb-0">
                                <i class="bi bi-check-circle me-2"></i>
                                Tidak ada sponsor yang perlu follow up hari ini.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive followup-table">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Perusahaan</th>
                                            <th>Kontak</th>
                                            <th>Tier</th>
                                            <th>Status</th>
                                            <th>Tgl. Follow Up</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($followup_query as $sponsor): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo e($sponsor['nama_perusahaan']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo e($sponsor['alamat']); ?></small>
                                                </td>
                                                <td><?php echo e($sponsor['nama_kontak']); ?></td>
                                                <td>
                                                    <span class="badge <?php echo getTierBadgeClass($sponsor['tier']); ?>">
                                                        <?php echo e($sponsor['tier']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo getStatusBadgeClass($sponsor['status']); ?>">
                                                        <?php echo e($sponsor['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $followup_date = new DateTime($sponsor['tanggal_followup_berikutnya']);
                                                    echo e($followup_date->format('d M Y'));
                                                    ?>
                                                    <?php if (strtotime($sponsor['tanggal_followup_berikutnya']) < strtotime(date('Y-m-d'))): ?>
                                                        <br><span class="badge bg-danger">Terlambat</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="sponsor_detail.php?id=<?php echo e($sponsor['id']); ?>" 
                                                       class="btn btn-sm btn-primary">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="sponsor_edit.php?id=<?php echo e($sponsor['id']); ?>" 
                                                       class="btn btn-sm btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Sponsors Section -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0">
                            <i class="bi bi-clock-history me-2"></i> Sponsor Terbaru
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_query)): ?>
                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle me-2"></i>
                                Belum ada sponsor yang ditambahkan.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Perusahaan</th>
                                            <th>Kontak</th>
                                            <th>Tier</th>
                                            <th>Status</th>
                                            <th>Ditambahkan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_query as $sponsor): ?>
                                            <tr>
                                                <td><?php echo e($sponsor['nama_perusahaan']); ?></td>
                                                <td><?php echo e($sponsor['nama_kontak']); ?></td>
                                                <td>
                                                    <span class="badge <?php echo getTierBadgeClass($sponsor['tier']); ?>">
                                                        <?php echo e($sponsor['tier']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo getStatusBadgeClass($sponsor['status']); ?>">
                                                        <?php echo e($sponsor['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $created_date = new DateTime($sponsor['created_at']);
                                                    echo e($created_date->format('d M Y H:i'));
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3">
                                <a href="sponsors.php" class="btn btn-primary">
                                    <i class="bi bi-list me-1"></i> Lihat Semua Sponsor
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
// Include footer
include '../includes/footer.php';
?>
