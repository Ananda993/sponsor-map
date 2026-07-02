<?php
/**
 * SponsorMap - Sponsors List Page
 * Displays all sponsors with search and filter functionality
 */

// Set page title
$page_title = 'Daftar Sponsor';

// Include configuration
require_once '../config/database.php';

// Include header
include '../includes/header.php';
// Include navbar
include '../includes/navbar.php';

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

// Function to escape output
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Handle filter and search
$search = $_GET['search'] ?? '';
$filter_tier = $_GET['tier'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_followup = $_GET['followup'] ?? '';

// Build query
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(nama_perusahaan LIKE :search OR alamat LIKE :search OR nama_kontak LIKE :search OR email LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($filter_tier)) {
    $where[] = "tier = :tier";
    $params[':tier'] = $filter_tier;
}

if (!empty($filter_status)) {
    $where[] = "status = :status";
    $params[':status'] = $filter_status;
}

if (!empty($filter_followup)) {
    $where[] = "tanggal_followup_berikutnya = :followup";
    $params[':followup'] = $filter_followup;
}

// Add follow up status (if today or past)
$today = date('Y-m-d');
$where[] = "(tanggal_followup_berikutnya IS NULL OR tanggal_followup_berikutnya >= :today OR status = 'Deal')";
$params[':today'] = $today;

// Build WHERE clause
$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get sponsors
try {
    $query = "SELECT * FROM sponsors $where_clause ORDER BY 
              CASE tier 
                  WHEN 'Platinum' THEN 1 
                  WHEN 'Gold' THEN 2 
                  WHEN 'Silver' THEN 3 
                  WHEN 'Bronze' THEN 4 
                  ELSE 5 
              END,
              nama_perusahaan ASC";
    
    $sponsors = query($query, $params);
    
    // Get total sponsors for pagination info
    $count_query = "SELECT COUNT(*) FROM sponsors $where_clause";
    $total_sponsors = getCount($count_query, $params);
    
    // Get sponsors that need follow up
    $followup_query = query(
        "SELECT COUNT(*) as count FROM sponsors WHERE tanggal_followup_berikutnya IS NOT NULL 
         AND tanggal_followup_berikutnya <= ? AND status != 'Deal'",
        [$today]
    );
    $followup_needed = $followup_query[0]['count'] ?? 0;
    
} catch (PDOException $e) {
    $error = "Error loading sponsors: " . $e->getMessage();
}

// Handle delete action confirmation
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    // This is just for confirmation, actual delete will be in sponsor_delete.php
}
?>

    <div class="container-fluid main-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="bi bi-people me-2"></i> Daftar Sponsor</h1>
            <p class="text-muted mb-0">
                <span class="text-primary fw-semibold"><?php echo e($total_sponsors ?? '0'); ?></span> 
                sponsor terdaftar
                <?php if ($followup_needed > 0): ?>
                    <span class="ms-3">
                        <i class="bi bi-bell text-warning me-1"></i>
                        <span class="text-warning"><?php echo e($followup_needed); ?> perlu follow up</span>
                    </span>
                <?php endif; ?>
            </p>
        </div>

        <!-- Display success/error messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss>
                <i class="bi bi-check-circle me-2"></i>
                <?php echo e($_GET['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Filter Panel -->
        <div class="filter-panel">
            <form method="get" action="sponsors.php">
                <div class="row">
                    <div class="col-lg-6 col-md-12 mb-3">
                        <h4><i class="bi bi-funnel me-2"></i> Filter & Pencarian</h4>
                    </div>
                </div>
                
                <div class="row g-3">
                    <div class="col-lg-6 col-md-12">
                        <label for="search" class="form-label">Pencarian</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="search" name="search"
                                   placeholder="Cari berdasarkan nama perusahaan, alamat, kontak, atau email..."
                                   value="<?php echo e($search); ?>">
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-search"></i> Cari
                            </button>
                        </div>
                    </div>
                    
                    <div class="col-lg-2 col-md-4">
                        <label for="tier" class="form-label">Tier</label>
                        <select class="form-select" id="tier" name="tier">
                            <option value="">Semua Tier</option>
                            <?php foreach ($tier_options as $tier): ?>
                                <option value="<?php echo e($tier); ?>" 
                                    <?php echo ($filter_tier === $tier) ? 'selected' : ''; ?>>
                                    <?php echo e($tier); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-lg-2 col-md-4">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Semua Status</option>
                            <?php foreach ($status_options as $status): ?>
                                <option value="<?php echo e($status); ?>" 
                                    <?php echo ($filter_status === $status) ? 'selected' : ''; ?>>
                                    <?php echo e($status); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-lg-2 col-md-4">
                        <label for="followup" class="form-label">Follow Up</label>
                        <select class="form-select" id="followup" name="followup">
                            <option value="">Semua Tanggal</option>
                            <option value="<?php echo e($today); ?>" 
                                <?php echo ($filter_followup === $today) ? 'selected' : ''; ?>>
                                Hari Ini
                            </option>
                            <option value="<?php echo e(date('Y-m-d', strtotime('+1 day'))); ?>" 
                                <?php echo ($filter_followup === date('Y-m-d', strtotime('+1 day'))) ? 'selected' : ''; ?>>
                                Besok
                            </option>
                            <option value="<?php echo e(date('Y-m-d', strtotime('+7 days'))); ?>" 
                                <?php echo ($filter_followup === date('Y-m-d', strtotime('+7 days'))) ? 'selected' : ''; ?>>
                                7 Hari Lagip
                            </option>
                        </select>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel-fill me-1"></i> Terapkan Filter
                            </button>
                            <a href="sponsors.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle me-1"></i> Reset Filter
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Sponsors Table -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">
                        <i class="bi bi-list me-2"></i> Daftar Sponsor
                    </h3>
                    <a href="sponsor_add.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Sponsor
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($sponsors)): ?>
                    <div class="p-5 text-center">
                        <div class="mb-4">
                            <i class="bi bi-people text-muted" style="font-size: 4rem;"></i>
                        </div>
                        <h4 class="text-muted mb-2">Tidak Ada Sponsor</h4>
                        <p class="text-muted mb-4">Belum ada sponsor yang terdaftar.</p>
                        <a href="sponsor_add.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Sponsor Baru
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Perusahaan</th>
                                    <th>Kontak</th>
                                    <th>Tier</th>
                                    <th>Status</th>
                                    <th>Follow Up</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i = 1; foreach ($sponsors as $sponsor): ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td>
                                            <strong><?php echo e($sponsor['nama_perusahaan']); ?></strong>
                                            <br>
                                            <small class="text-muted truncate max-width-200 d-inline-block">
                                                <?php echo e($sponsor['alamat']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php echo e($sponsor['nama_kontak']); ?>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo e($sponsor['nomor_whatsapp'] ?? '-'); ?>
                                            </small>
                                            <br>
                                            <small class="text-muted">
                                                <i class="bi bi-envelope"></i> 
                                                <?php echo e($sponsor['email'] ?? '-'); ?>
                                            </small>
                                        </td>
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
                                            <?php if ($sponsor['tanggal_followup_berikutnya']): ?>
                                                <?php 
                                                $followup_date = new DateTime($sponsor['tanggal_followup_berikutnya']);
                                                echo e($followup_date->format('d M Y'));
                                                ?>
                                                <?php if (strtotime($sponsor['tanggal_followup_berikutnya']) < strtotime(date('Y-m-d'))): ?>
                                                    <br><span class="badge bg-danger">Terlambat</span>
                                                <?php elseif (strtotime($sponsor['tanggal_followup_berikutnya']) === strtotime(date('Y-m-d'))): ?>
                                                    <br><span class="badge bg-warning text-dark">Hari Ini</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="sponsor_detail.php?id=<?php echo e($sponsor['id']); ?>" 
                                                   class="btn btn-sm btn-info btn-action" title="Lihat Detail">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="sponsor_edit.php?id=<?php echo e($sponsor['id']); ?>" 
                                                   class="btn btn-sm btn-warning btn-action" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="sponsor_delete.php?id=<?php echo e($sponsor['id']); ?>" 
                                                   class="btn btn-sm btn-danger btn-action" title="Hapus"
                                                   onclick="return confirmDelete('Anda yakin ingin menghapus sponsor <?php echo e($sponsor["nama_perusahaan"]); ?>?', this.href)">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-muted">
                        Menampilkan <strong><?php echo e(count($sponsors)); ?></strong> dari <strong><?php echo e($total_sponsors ?? count($sponsors)); ?></strong> sponsor
                    </div>
                    <div>
                        <a href="sponsor_map.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-map me-1"></i> Lihat Peta
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
// Include footer
include '../includes/footer.php';
?>
