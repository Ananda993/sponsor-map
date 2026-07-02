<?php
/**
 * SponsorMap - Settings Page
 * Edit application settings (target sponsorship, currency, etc.)
 */

// Include configuration
require_once '../config/database.php';
require_once '../config/auth.php';

// Require authentication and admin role
requireRole([ROLE_SUPERADMIN, ROLE_ADMIN]);

// Set page title
$page_title = 'Pengaturan';

// Include header
include '../includes/header.php';
// Include navbar
include '../includes/navbar.php';

// Function to escape output
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Handle form submission
$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get all settings from form
    $settings = [
        'app_name' => $_POST['app_name'] ?? '',
        'app_version' => $_POST['app_version'] ?? '',
        'target_sponsorship' => $_POST['target_sponsorship'] ?? '',
        'currency_symbol' => $_POST['currency_symbol'] ?? '',
        'currency_position' => $_POST['currency_position'] ?? '',
        'default_latitude' => $_POST['default_latitude'] ?? '',
        'default_longitude' => $_POST['default_longitude'] ?? '',
        'map_zoom' => $_POST['map_zoom'] ?? ''
    ];
    
    // Validate required fields
    if (empty($settings['app_name'])) {
        $errors['app_name'] = 'Nama aplikasi harus diisi';
    }
    
    if (empty($settings['target_sponsorship'])) {
        $errors['target_sponsorship'] = 'Target sponsorship harus diisi';
    } elseif (!is_numeric($settings['target_sponsorship'])) {
        $errors['target_sponsorship'] = 'Target harus berupa angka';
    }
    
    // Validate latitude and longitude
    if (!empty($settings['default_latitude']) && !is_numeric($settings['default_latitude'])) {
        $errors['default_latitude'] = 'Latitude harus berupa angka';
    }
    
    if (!empty($settings['default_longitude']) && !is_numeric($settings['default_longitude'])) {
        $errors['default_longitude'] = 'Longitude harus berupa angka';
    }
    
    if (!empty($settings['map_zoom']) && !is_numeric($settings['map_zoom'])) {
        $errors['map_zoom'] = 'Zoom harus berupa angka';
    }
    
    // If no errors, update settings
    if (empty($errors)) {
        foreach ($settings as $key => $value) {
            updateSetting($key, $value);
        }
        $success = 'Pengaturan berhasil diperbarui';
    }
}

// Get current settings
$current_settings = [];
$setting_keys = ['app_name', 'app_version', 'target_sponsorship', 'currency_symbol', 'currency_position', 
                 'default_latitude', 'default_longitude', 'map_zoom'];

foreach ($setting_keys as $key) {
    $current_settings[$key] = getSetting($key);
}

// Get users for user management section
try {
    $all_users = query("SELECT id, username, full_name, email, role, status, last_login, created_at FROM users ORDER BY role DESC, full_name");
} catch (PDOException $e) {
    $all_users = [];
}
?>

    <div class="container-fluid main-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="bi bi-gear me-2"></i> Pengaturan</h1>
            <p class="text-muted mb-0">Pengaturan aplikasi dan target sponsorship</p>
        </div>

        <!-- Display success message -->
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss>
                <i class="bi bi-check-circle me-2"></i>
                <?php echo e($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Application Settings Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="bi bi-sliders me-2"></i> Pengaturan Umum
                </h3>
            </div>
            <div class="card-body">
                <form method="POST" action="settings.php" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="app_name" class="form-label">Nama Aplikasi</label>
                            <input type="text" class="form-control <?php echo isset($errors['app_name']) ? 'is-invalid' : ''; ?>"
                                   id="app_name" name="app_name"
                                   value="<?php echo e($current_settings['app_name'] ?? 'SponsorMap'); ?>"
                                   required>
                            <?php if (isset($errors['app_name'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['app_name']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="app_version" class="form-label">Versi Aplikasi</label>
                            <input type="text" class="form-control"
                                   id="app_version" name="app_version"
                                   value="<?php echo e($current_settings['app_version'] ?? '1.0.0'); ?>"
                                   placeholder="Misal: 1.0.0">
                        </div>
                        
                        <div class="col-12">
                            <hr>
                            <h5 class="text-primary mb-3"><i class="bi bi-currency-dollar me-2"></i> Target Sponsorship</h5>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="target_sponsorship" class="form-label">
                                Target Sponsorship <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">Rp.</span>
                                <input type="text" class="form-control <?php echo isset($errors['target_sponsorship']) ? 'is-invalid' : ''; ?>"
                                       id="target_sponsorship" name="target_sponsorship"
                                       value="<?php echo e($current_settings['target_sponsorship'] ?? '100000000'); ?>"
                                       placeholder="Misal: 100000000" required>
                                <?php if (isset($errors['target_sponsorship'])): ?>
                                    <div class="invalid-feedback"><?php echo e($errors['target_sponsorship']); ?></div>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted">Target total sponsorship yang ingin dicapai</small>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="currency_symbol" class="form-label">Simbol Mata Uang</label>
                            <input type="text" class="form-control"
                                   id="currency_symbol" name="currency_symbol"
                                   value="<?php echo e($current_settings['currency_symbol'] ?? 'Rp.'); ?>"
                                   placeholder="Misal: Rp.">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="currency_position" class="form-label">Posisi Simbol</label>
                            <select class="form-select" id="currency_position" name="currency_position">
                                <option value="before" <?php echo ($current_settings['currency_position'] ?? 'before') === 'before' ? 'selected' : ''; ?>>
                                    Sebelum Angka (Rp. 100.000)
                                </option>
                                <option value="after" <?php echo ($current_settings['currency_position'] ?? 'before') === 'after' ? 'selected' : ''; ?>>
                                    Sesudah Angka (100.000 Rp.)
                                </option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <hr>
                            <h5 class="text-primary mb-3"><i class="bi bi-geo-alt me-2"></i> Pengaturan Peta</h5>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="default_latitude" class="form-label">Default Latitude</label>
                            <input type="text" class="form-control <?php echo isset($errors['default_latitude']) ? 'is-invalid' : ''; ?>"
                                   id="default_latitude" name="default_latitude"
                                   value="<?php echo e($current_settings['default_latitude'] ?? '-8.6500'); ?>"
                                   placeholder="Misal: -8.6500">
                            <?php if (isset($errors['default_latitude'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['default_latitude']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="default_longitude" class="form-label">Default Longitude</label>
                            <input type="text" class="form-control <?php echo isset($errors['default_longitude']) ? 'is-invalid' : ''; ?>"
                                   id="default_longitude" name="default_longitude"
                                   value="<?php echo e($current_settings['default_longitude'] ?? '115.2167'); ?>"
                                   placeholder="Misal: 115.2167">
                            <?php if (isset($errors['default_longitude'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['default_longitude']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="map_zoom" class="form-label">Default Zoom Level</label>
                            <input type="number" class="form-control <?php echo isset($errors['map_zoom']) ? 'is-invalid' : ''; ?>"
                                   id="map_zoom" name="map_zoom"
                                   value="<?php echo e($current_settings['map_zoom'] ?? '12'); ?>"
                                   placeholder="Misal: 12" min="1" max="20">
                            <?php if (isset($errors['map_zoom'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['map_zoom']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Pengaturan
                        </button>
                        <a href="dashboard.php" class="btn btn-outline-secondary ms-2">
                            <i class="bi bi-x-circle me-1"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- User Management Card (Superadmin only) -->
        <?php if (isSuperAdmin()): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="bi bi-people me-2"></i> Manajemen User
                    <span class="badge bg-dark ms-2">Hanya Superadmin</span>
                </h3>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <a href="user_add.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle me-1"></i> Tambah User
                        </a>
                    </div>
                </div>
                
                <?php if (empty($all_users)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle me-2"></i>
                        Tidak ada user yang terdaftar.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Terakhir Login</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i = 1; foreach ($all_users as $user): ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td>
                                            <strong><?php echo e($user['full_name']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <i class="bi bi-person me-1"></i> <?php echo e($user['username']); ?><br>
                                                <i class="bi bi-envelope me-1"></i> <?php echo e($user['email'] ?? '-'); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $user['role'] === 'superadmin' ? 'dark' : 
                                                     ($user['role'] === 'admin' ? 'primary' : 'success');
                                            ?>">
                                                <?php echo e(ucfirst($user['role'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo e(ucfirst($user['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $user['last_login'] ? e(date('d M Y H:i', strtotime($user['last_login']))) : '-'(); ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="user_edit.php?id=<?php echo e($user['id']); ?>" 
                                                   class="btn btn-sm btn-warning btn-action" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <a href="user_delete.php?id=<?php echo e($user['id']); ?>" 
                                                       class="btn btn-sm btn-danger btn-action" title="Hapus"
                                                       onclick="return confirmDelete('Anda yakin ingin menghapus user <?php echo e($user['username']); ?>?', this.href)">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Current Sponsorship Progress -->
        <div class="card mt-4">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="bi bi-graph-up me-2"></i> Progress Sponsorship Saat Ini
                </h3>
            </div>
            <div class="card-body">
                <?php
                $target = getTargetSponsorship();
                $total = getTotalSponsorshipValue();
                $progress = getSponsorshipProgress();
                ?>
                
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="card stat-card stat-card-blue h-100">
                            <div class="card-body">
                                <div class="stat-icon">
                                    <i class="bi bi-target"></i>
                                </div>
                                <div class="stat-value"><?php echo formatCurrency($target); ?></div>
                                <div class="stat-label">Target Sponsorship</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card stat-card stat-card-green h-100">
                            <div class="card-body">
                                <div class="stat-icon">
                                    <i class="bi bi-cash-coin"></i>
                                </div>
                                <div class="stat-value"><?php echo formatCurrency($total); ?></div>
                                <div class="stat-label">Total Terkumpul</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card stat-card stat-card-purple h-100">
                            <div class="card-body">
                                <div class="stat-icon">
                                    <i class="bi bi-percent"></i>
                                </div>
                                <div class="stat-value"><?php echo number_format($progress, 2); ?>%</div>
                                <div class="stat-label">Progress Pencapaian</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <div class="progress" style="height: 25px; border-radius: 0.5rem;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated"
                             role="progressbar"
                             style="width: <?php echo $progress; ?>%; border-radius: 0.5rem;"
                             aria-valuenow="<?php echo $progress; ?>"
                             aria-valuemin="0"
                             aria-valuemax="100">
                            <?php echo number_format($progress, 1); ?>%
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <span class="text-muted small">0%</span>
                        <span class="text-muted small">100%</span>
                    </div>
                </div>
                
                <?php if ($progress >= 100): ?>
                    <div class="alert alert-success mt-3 mb-0">
                        <i class="bi bi-check-circle me-2"></i>
                        <strong>Selamat!</strong> Target sponsorship telah tercapai!
                    </div>
                <?php elseif ($progress >= 75): ?>
                    <div class="alert alert-info mt-3 mb-0">
                        <i class="bi bi-info-circle me-2"></i>
                        Hampir mencapai target! Tinggal <?php echo formatCurrency($target - $total); ?> lagi.
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        Perlu <?php echo formatCurrency($target - $total); ?> lagi untuk mencapai target.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php
// Include footer
include '../includes/footer.php';
?>
