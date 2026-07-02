<?php
/**
 * SponsorMap - Delete Sponsor Page
 * Handles sponsor deletion with confirmation
 */

// Include configuration
require_once '../config/database.php';

// Check if ID is provided
if (!isset($_GET['id'])) {
    header('Location: sponsors.php?error=' . urlencode('ID sponsor tidak ditemukan'));
    exit();
}

$id = (int)$_GET['id'];

// If this is a POST request (confirmation submitted)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get sponsor name for message
        $sponsor = querySingle("SELECT nama_perusahaan FROM sponsors WHERE id = ?", [$id]);
        
        if (!$sponsor) {
            header('Location: sponsors.php?error=' . urlencode('Sponsor tidak ditemukan'));
            exit();
        }
        
        // Delete the sponsor
        execute("DELETE FROM sponsors WHERE id = ?", [$id]);
        
        // Redirect with success message
        header('Location: sponsors.php?success=' . urlencode('Sponsor "' . $sponsor['nama_perusahaan'] . '" berhasil dihapus'));
        exit();
        
    } catch (PDOException $e) {
        header('Location: sponsors.php?error=' . urlencode('Error menghapus sponsor: ' . $e->getMessage()));
        exit();
    }
}

// If this is a GET request, show confirmation page
$page_title = 'Hapus Sponsor';

// Include header
include '../includes/header.php';
// Include navbar
include '../includes/navbar.php';

// Get sponsor data for display
$sponsor = null;
$error = null;

try {
    $sponsor = querySingle("SELECT * FROM sponsors WHERE id = ?", [$id]);
    
    if (!$sponsor) {
        $error = 'Sponsor tidak ditemukan';
    }
} catch (PDOException $e) {
    $error = "Error loading sponsor: " . $e->getMessage();
}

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
?>

    <div class="container-fluid main-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="bi bi-trash me-2"></i> Hapus Sponsor</h1>
            <p class="text-muted mb-0">Konfirmasi penghapusan sponsor</p>
        </div>

        <!-- Display error if any -->
        <?php if ($error): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <div class="text-center mt-5">
                <a href="sponsors.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Sponsor
                </a>
            </div>
        <?php else: ?>

        <!-- Confirmation Card -->
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h3 class="card-title mb-0">
                    <i class="bi bi-exclamation-triangle me-2"></i> Konfirmasi Penghapusan
                </h3>
            </div>
            <div class="card-body">
                <div class="alert alert-warning">
                    <h5 class="alert-heading"><i class="bi bi-exclamation-triangle me-2"></i> Perhatian!</h5>
                    <p>Anda akan menghapus sponsor berikut. Tindakan ini <strong>tidak dapat dibatalkan</strong>.</p>
                </div>

                <!-- Sponsor Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-building me-2"></i> Data Sponsor</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Nama Perusahaan</label>
                                    <p class="mb-0"><strong><?php echo e($sponsor['nama_perusahaan']); ?></strong></p>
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
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Status</label>
                                    <p class="mb-0">
                                        <span class="badge <?php echo getStatusBadgeClass($sponsor['status']); ?>">
                                            <?php echo e($sponsor['status']); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Kontak</label>
                                    <p class="mb-0"><?php echo e($sponsor['nama_kontak']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Confirmation Form -->
                <form method="POST" action="sponsor_delete.php?id=<?php echo e($id); ?>">
                    <input type="hidden" name="id" value="<?php echo e($id); ?>">
                    
                    <div class="alert alert-danger">
                        <p class="mb-0">
                            Apakah Anda yakin ingin menghapus sponsor <strong><?php echo e($sponsor['nama_perusahaan']); ?></strong>?
                            Semua data terkait akan dihapus secara permanen.
                        </p>
                    </div>
                    
                    <div class="d-flex gap-3">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash me-1"></i> Ya, Hapus Sponsor
                        </button>
                        <a href="sponsor_detail.php?id=<?php echo e($id); ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
                        </a>
                        <a href="sponsors.php" class="btn btn-outline-primary ms-auto">
                            <i class="bi bi-list me-1"></i> Kembali ke Daftar
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <?php endif; ?>
    </div>

<?php
// Include footer
include '../includes/footer.php';
?>
