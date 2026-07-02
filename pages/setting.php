<?php
/**
 * SponsorMap - Setting Page
 * Halaman pengaturan untuk SuperAdmin
 */

// Require authentication and superadmin role
require_once '../config/database.php';
require_once '../config/auth.php';

// Check if user is superadmin
requireRole(ROLE_SUPERADMIN);

// Set page title
$page_title = 'Pengaturan';

// Include header
include '../includes/header.php';
// Include navbar
include '../includes/navbar.php';

// Get success/error messages from URL
$success = $_GET['success'] ?? null;
$error = $_GET['error'] ?? null;
$tab = $_GET['tab'] ?? 'general';

// Function to escape output
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Get all users for management
try {
    $users = query("SELECT * FROM users ORDER BY role DESC, full_name");
} catch (PDOException $e) {
    $users = [];
    $error = $e->getMessage();
}

// Get settings from database
$app_name = getSetting('app_name', 'SponsorMap');
$app_version = getSetting('app_version', '1.0.0');
$target_sponsorship = getSetting('target_sponsorship', '100000000');
$currency_symbol = getSetting('currency_symbol', 'Rp.');
$currency_position = getSetting('currency_position', 'before');
$default_latitude = getSetting('default_latitude', '-8.6500');
$default_longitude = getSetting('default_longitude', '115.2167');
$map_zoom = getSetting('map_zoom', '12');

// Handle general settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    try {
        updateSetting('app_name', $_POST['app_name']);
        updateSetting('app_version', $_POST['app_version']);
        updateSetting('target_sponsorship', $_POST['target_sponsorship']);
        updateSetting('currency_symbol', $_POST['currency_symbol']);
        updateSetting('currency_position', $_POST['currency_position']);
        updateSetting('default_latitude', $_POST['default_latitude']);
        updateSetting('default_longitude', $_POST['default_longitude']);
        updateSetting('map_zoom', $_POST['map_zoom']);
        
        header('Location: setting.php?tab=general&success=' . urlencode('Pengaturan umum berhasil diperbarui'));
        exit();
    } catch (PDOException $e) {
        $error = 'Error updating settings: ' . $e->getMessage();
    }
}

// Handle add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $email = $_POST['email'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $role = $_POST['role'] ?? 'panitia';
    $status = $_POST['status'] ?? 'active';
    
    // Validate
    $errors = [];
    if (empty($username)) $errors['username'] = 'Username harus diisi';
    if (empty($password)) $errors['password'] = 'Password harus diisi';
    if (empty($full_name)) $errors['full_name'] = 'Nama lengkap harus diisi';
    if (empty($email)) $errors['email'] = 'Email harus diisi';
    
    if (empty($errors)) {
        try {
            // Check if username already exists
            $existing = querySingle("SELECT id FROM users WHERE username = ?", [$username]);
            if ($existing) {
                $errors['username'] = 'Username sudah ada';
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Handle profile photo upload
                $photo_path = null;
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = '../assets/uploads/profiles/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $filename = 'profile_' . time() . '_' . uniqid() . '.' . $ext;
                    $target_path = $upload_dir . $filename;
                    
                    // Check if image
                    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    if (in_array(strtolower($ext), $allowed_ext)) {
                        if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_path)) {
                            $photo_path = 'assets/uploads/profiles/' . $filename;
                        }
                    }
                }
                
                // Insert user
                $sql = "INSERT INTO users (username, password, email, full_name, role, status, photo) 
                        VALUES (:username, :password, :email, :full_name, :role, :status, :photo)";
                $params = [
                    ':username' => $username,
                    ':password' => $hashed_password,
                    ':email' => $email,
                    ':full_name' => $full_name,
                    ':role' => $role,
                    ':status' => $status,
                    ':photo' => $photo_path
                ];
                
                execute($sql, $params);
                
                header('Location: setting.php?tab=users&success=' . urlencode('User berhasil ditambahkan'));
                exit();
            }
        } catch (PDOException $e) {
            $error = 'Error adding user: ' . $e->getMessage();
        }
    }
}

// Handle edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $user_id = $_POST['user_id'];
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $role = $_POST['role'] ?? 'panitia';
    $status = $_POST['status'] ?? 'active';
    $password = $_POST['password'] ?? '';
    
    try {
        // Check if username changed and already exists
        $existing = querySingle("SELECT id FROM users WHERE username = ? AND id != ?", [$username, $user_id]);
        if ($existing) {
            $error = 'Username sudah digunakan user lain';
        } else {
            // Get current user data
            $current_user = querySingle("SELECT * FROM users WHERE id = ?", [$user_id]);
            
            // Handle profile photo upload
            $photo_path = $current_user['photo'] ?? null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../assets/uploads/profiles/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . time() . '_' . uniqid() . '.' . $ext;
                $target_path = $upload_dir . $filename;
                
                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (in_array(strtolower($ext), $allowed_ext)) {
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_path)) {
                        // Delete old photo if exists
                        if ($current_user['photo'] && file_exists('../' . $current_user['photo'])) {
                            unlink('../' . $current_user['photo']);
                        }
                        $photo_path = 'assets/uploads/profiles/' . $filename;
                    }
                }
            }
            
            // Build update query
            $sql = "UPDATE users SET username = :username, email = :email, full_name = :full_name, 
                    role = :role, status = :status, photo = :photo";
            $params = [
                ':username' => $username,
                ':email' => $email,
                ':full_name' => $full_name,
                ':role' => $role,
                ':status' => $status,
                ':photo' => $photo_path
            ];
            
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql .= ", password = :password";
                $params[':password'] = $hashed_password;
            }
            
            $sql .= " WHERE id = :user_id";
            $params[':user_id'] = $user_id;
            
            execute($sql, $params);
            
            header('Location: setting.php?tab=users&success=' . urlencode('User berhasil diperbarui'));
            exit();
        }
    } catch (PDOException $e) {
        $error = 'Error updating user: ' . $e->getMessage();
    }
}

// Handle delete user
if (isset($_GET['action']) && $_GET['action'] === 'delete_user' && isset($_GET['user_id'])) {
    $user_id = $_GET['user_id'];
    
    // Prevent deleting self
    if ($user_id == ($_SESSION['user_id'] ?? null)) {
        header('Location: setting.php?tab=users&error=' . urlencode('Tidak bisa menghapus akun sendiri'));
        exit();
    }
    
    try {
        // Get user photo to delete
        $user = querySingle("SELECT photo FROM users WHERE id = ?", [$user_id]);
        
        // Delete user
        execute("DELETE FROM users WHERE id = ?", [$user_id]);
        
        // Delete photo if exists
        if ($user['photo'] && file_exists('../' . $user['photo'])) {
            unlink('../' . $user['photo']);
        }
        
        header('Location: setting.php?tab=users&success=' . urlencode('User berhasil dihapus'));
        exit();
    } catch (PDOException $e) {
        header('Location: setting.php?tab=users&error=' . urlencode('Error: ' . $e->getMessage()));
        exit();
    }
}

// Get user for edit
$edit_user = null;
if (isset($_GET['edit_user_id'])) {
    try {
        $edit_user = querySingle("SELECT * FROM users WHERE id = ?", [$_GET['edit_user_id']]);
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}

// Create uploads directory if not exists
$upload_dir = '../assets/uploads/profiles/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}
?>

<div class="container-fluid main-container">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="bi bi-gear me-2"></i> Pengaturan</h1>
        <p class="text-muted mb-0">Halaman pengaturan untuk SuperAdmin</p>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            <?php echo e($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?php echo e($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Settings Tabs -->
    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" id="settingsTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?php echo ($tab === 'general') ? 'active' : ''; ?>" 
                       href="setting.php?tab=general" 
                       aria-selected="<?php echo ($tab === 'general') ? 'true' : 'false'; ?>">
                        <i class="bi bi-sliders me-1"></i> Umum
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?php echo ($tab === 'users') ? 'active' : ''; ?>" 
                       href="setting.php?tab=users" 
                       aria-selected="<?php echo ($tab === 'users') ? 'true' : 'false'; ?>">
                        <i class="bi bi-people me-1"></i> Manajemen User
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?php echo ($tab === 'profile') ? 'active' : ''; ?>" 
                       href="setting.php?tab=profile" 
                       aria-selected="<?php echo ($tab === 'profile') ? 'true' : 'false'; ?>">
                        <i class="bi bi-person me-1"></i> Profil Saya
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="card-body">
            <!-- General Settings Tab -->
            <div class="tab-content" id="settingsTabContent">
                <?php if ($tab === 'general'): ?>
                    <form method="POST" action="setting.php?tab=general" novalidate>
                        <input type="hidden" name="update_settings" value="1">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="app_name" class="form-label">Nama Aplikasi</label>
                                <input type="text" class="form-control" id="app_name" name="app_name"
                                       value="<?php echo e($app_name); ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="app_version" class="form-label">Versi Aplikasi</label>
                                <input type="text" class="form-control" id="app_version" name="app_version"
                                       value="<?php echo e($app_version); ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="target_sponsorship" class="form-label">Target Sponsorship (Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp.</span>
                                    <input type="number" class="form-control" id="target_sponsorship" 
                                           name="target_sponsorship"
                                           value="<?php echo e($target_sponsorship); ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="currency_symbol" class="form-label">Simbol Mata Uang</label>
                                <input type="text" class="form-control" id="currency_symbol" name="currency_symbol"
                                       value="<?php echo e($currency_symbol); ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="currency_position" class="form-label">Posisi Simbol</label>
                                <select class="form-select" id="currency_position" name="currency_position" required>
                                    <option value="before" <?php echo ($currency_position === 'before') ? 'selected' : ''; ?>>Sebelum (Rp. 1000)</option>
                                    <option value="after" <?php echo ($currency_position === 'after') ? 'selected' : ''; ?>>Sesudah (1000 Rp.)</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="map_zoom" class="form-label">Default Zoom Peta</label>
                                <input type="number" class="form-control" id="map_zoom" name="map_zoom"
                                       value="<?php echo e($map_zoom); ?>" min="1" max="20" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="default_latitude" class="form-label">Default Latitude</label>
                                <input type="text" class="form-control" id="default_latitude" name="default_latitude"
                                       value="<?php echo e($default_latitude); ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="default_longitude" class="form-label">Default Longitude</label>
                                <input type="text" class="form-control" id="default_longitude" name="default_longitude"
                                       value="<?php echo e($default_longitude); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Simpan Pengaturan
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Users Management Tab -->
                <?php if ($tab === 'users'): ?>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4><i class="bi bi-people me-2"></i> Manajemen User</h4>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <i class="bi bi-plus-circle me-1"></i> Tambah User
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Foto</th>
                                    <th>Username</th>
                                    <th>Nama Lengkap</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">Tidak ada user</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $index => $user): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td>
                                                <?php if ($user['photo']): ?>
                                                    <img src="<?php echo e($user['photo']); ?>" 
                                                         alt="<?php echo e($user['full_name']); ?>" 
                                                         class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="rounded-circle bg-secondary d-inline-flex align-items-center justify-content-center" 
                                                         style="width: 32px; height: 32px;">
                                                        <i class="bi bi-person-fill text-white" style="font-size: 16px;"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo e($user['username']); ?></td>
                                            <td><?php echo e($user['full_name']); ?></td>
                                            <td><?php echo e($user['email'] ?? '-'); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo ($user['role'] === 'superadmin') ? 'dark' : 
                                                        (($user['role'] === 'admin') ? 'primary' : 'success');
                                                ?>">
                                                    <?php echo e(ucfirst($user['role'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo ($user['status'] === 'active') ? 'success' : 'secondary'; ?>">
                                                    <?php echo e(ucfirst($user['status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <a href="setting.php?tab=users&edit_user_id=<?php echo $user['id']; ?>#editUserModal" 
                                                       class="btn btn-sm btn-warning" 
                                                       data-bs-toggle="modal" data-bs-target="#editUserModal">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <?php if ($user['id'] != ($_SESSION['user_id'] ?? null)): ?>
                                                        <a href="setting.php?action=delete_user&user_id=<?php echo $user['id']; ?>" 
                                                           class="btn btn-sm btn-danger" 
                                                           onclick="return confirm('Apakah Anda yakin ingin menghapus user ini?')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Add User Modal -->
                    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <form method="POST" action="setting.php?tab=users" enctype="multipart/form-data" novalidate>
                                    <input type="hidden" name="add_user" value="1">
                                    
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="addUserModalLabel">
                                            <i class="bi bi-person-plus me-2"></i> Tambah User
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control <?php echo isset($errors['username']) ? 'is-invalid' : ''; ?>" 
                                                       id="username" name="username" required>
                                                <?php if (isset($errors['username'])): ?>
                                                    <div class="invalid-feedback"><?php echo e($errors['username']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label for="full_name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>" 
                                                       id="full_name" name="full_name" required>
                                                <?php if (isset($errors['full_name'])): ?>
                                                    <div class="invalid-feedback"><?php echo e($errors['full_name']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                                <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" 
                                                       id="email" name="email" required>
                                                <?php if (isset($errors['email'])): ?>
                                                    <div class="invalid-feedback"><?php echo e($errors['email']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                                <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" 
                                                       id="password" name="password" required>
                                                <?php if (isset($errors['password'])): ?>
                                                    <div class="invalid-feedback"><?php echo e($errors['password']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                                                <select class="form-select" id="role" name="role" required>
                                                    <option value="superadmin">SuperAdmin</option>
                                                    <option value="admin" selected>Admin</option>
                                                    <option value="panitia">Panitia</option>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                                <select class="form-select" id="status" name="status" required>
                                                    <option value="active" selected>Aktif</option>
                                                    <option value="inactive">Non-Aktif</option>
                                                </select>
                                            </div>
                                            
                                            <div class="col-12">
                                                <label for="photo" class="form-label">Foto Profil</label>
                                                <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                                                <small class="text-muted">Format: JPG, PNG, GIF, WebP. Max: 2MB</small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                            <i class="bi bi-x-circle me-1"></i> Batal
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-save me-1"></i> Simpan User
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Edit User Modal -->
                    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <?php if ($edit_user): ?>
                                    <form method="POST" action="setting.php?tab=users" enctype="multipart/form-data" novalidate>
                                        <input type="hidden" name="edit_user" value="1">
                                        <input type="hidden" name="user_id" value="<?php echo e($edit_user['id']); ?>">
                                        
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="editUserModalLabel">
                                                <i class="bi bi-pencil me-2"></i> Edit User
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-12 text-center mb-3">
                                                    <?php if ($edit_user['photo']): ?>
                                                        <img src="<?php echo e($edit_user['photo']); ?>" 
                                                             alt="<?php echo e($edit_user['full_name']); ?>" 
                                                             class="rounded-circle" style="width: 80px; height: 80px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="rounded-circle bg-secondary d-inline-flex align-items-center justify-content-center" 
                                                             style="width: 80px; height: 80px; margin: 0 auto;">
                                                            <i class="bi bi-person-fill text-white" style="font-size: 32px;"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label for="edit_username" class="form-label">Username <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" 
                                                           id="edit_username" name="username"
                                                           value="<?php echo e($edit_user['username']); ?>" required>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label for="edit_full_name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" 
                                                           id="edit_full_name" name="full_name"
                                                           value="<?php echo e($edit_user['full_name']); ?>" required>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label for="edit_email" class="form-label">Email <span class="text-danger">*</span></label>
                                                    <input type="email" class="form-control" 
                                                           id="edit_email" name="email"
                                                           value="<?php echo e($edit_user['email'] ?? ''); ?>" required>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label for="edit_password" class="form-label">Password Baru</label>
                                                    <input type="password" class="form-control" 
                                                           id="edit_password" name="password"
                                                           placeholder="Kosongkan jika tidak ingin ubah">
                                                    <small class="text-muted">Kosongkan jika tidak ingin ubah password</small>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label for="edit_role" class="form-label">Role <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="edit_role" name="role" required>
                                                        <option value="superadmin" <?php echo ($edit_user['role'] === 'superadmin') ? 'selected' : ''; ?>>SuperAdmin</option>
                                                        <option value="admin" <?php echo ($edit_user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                                                        <option value="panitia" <?php echo ($edit_user['role'] === 'panitia') ? 'selected' : ''; ?>>Panitia</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <label for="edit_status" class="form-label">Status <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="edit_status" name="status" required>
                                                        <option value="active" <?php echo ($edit_user['status'] === 'active') ? 'selected' : ''; ?>>Aktif</option>
                                                        <option value="inactive" <?php echo ($edit_user['status'] === 'inactive') ? 'selected' : ''; ?>>Non-Aktif</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="col-12">
                                                    <label for="edit_photo" class="form-label">Foto Profil</label>
                                                    <input type="file" class="form-control" id="edit_photo" name="photo" accept="image/*">
                                                    <small class="text-muted">Format: JPG, PNG, GIF, WebP. Max: 2MB</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                <i class="bi bi-x-circle me-1"></i> Batal
                                            </button>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-save me-1"></i> Simpan Perubahan
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Profile Tab -->
                <?php if ($tab === 'profile'): ?>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <?php $current_user = getCurrentUser(); ?>
                                    <?php if ($current_user && $current_user['photo']): ?>
                                        <img src="<?php echo e($current_user['photo']); ?>" 
                                             alt="<?php echo e($current_user['full_name']); ?>" 
                                             class="rounded-circle mb-3" style="width: 120px; height: 120px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="rounded-circle bg-primary d-inline-flex align-items-center justify-content-center mb-3" 
                                             style="width: 120px; height: 120px;">
                                            <i class="bi bi-person-fill text-white" style="font-size: 48px;"></i>
                                        </div>
                                    <?php endif; ?>
                                    <h4 class="card-title"><?php echo e($current_user['full_name'] ?? 'N/A'); ?></h4>
                                    <p class="card-text text-muted">
                                        <span class="badge bg-<?php 
                                            echo ($current_user['role'] === 'superadmin') ? 'dark' : 
                                                (($current_user['role'] === 'admin') ? 'primary' : 'success');
                                        ?>">
                                            <?php echo e(ucfirst($current_user['role'] ?? 'N/A')); ?>
                                        </span>
                                    </p>
                                    <p class="card-text"><?php echo e($current_user['email'] ?? 'N/A'); ?></p>
                                    <p class="card-text small text-muted">
                                        Bergabung: <?php echo date('d M Y', strtotime($current_user['created_at'] ?? 'now')); ?>
                                    </p>
                                    <a href="setting.php?tab=users&edit_user_id=<?php echo $_SESSION['user_id']; ?>" 
                                       class="btn btn-warning w-100">
                                        <i class="bi bi-pencil me-1"></i> Edit Profil
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Informasi Akun</h5>
                                </div>
                                <div class="card-body">
                                    <dl class="row">
                                        <dt class="col-sm-4">Username</dt>
                                        <dd class="col-sm-8"><?php echo e($current_user['username'] ?? 'N/A'); ?></dd>
                                        
                                        <dt class="col-sm-4">Nama Lengkap</dt>
                                        <dd class="col-sm-8"><?php echo e($current_user['full_name'] ?? 'N/A'); ?></dd>
                                        
                                        <dt class="col-sm-4">Email</dt>
                                        <dd class="col-sm-8"><?php echo e($current_user['email'] ?? 'N/A'); ?></dd>
                                        
                                        <dt class="col-sm-4">Role</dt>
                                        <dd class="col-sm-8">
                                            <span class="badge bg-<?php 
                                                echo ($current_user['role'] === 'superadmin') ? 'dark' : 
                                                    (($current_user['role'] === 'admin') ? 'primary' : 'success');
                                            ?>">
                                                <?php echo e(ucfirst($current_user['role'] ?? 'N/A')); ?>
                                            </span>
                                        </dd>
                                        
                                        <dt class="col-sm-4">Status</dt>
                                        <dd class="col-sm-8">
                                            <span class="badge bg-<?php echo (($current_user['status'] ?? 'active') === 'active') ? 'success' : 'secondary'; ?>">
                                                <?php echo e(ucfirst($current_user['status'] ?? 'N/A')); ?>
                                            </span>
                                        </dd>
                                        
                                        <dt class="col-sm-4">Terakhir Login</dt>
                                        <dd class="col-sm-8">
                                            <?php echo ($current_user['last_login'] ?? null) ? date('d M Y H:i', strtotime($current_user['last_login'])) : 'Belum pernah'; ?>
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include '../includes/footer.php';
?>

<script>
// Auto-open edit modal if edit_user_id is in URL
<?php if (isset($_GET['edit_user_id']) && $edit_user): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var modal = new bootstrap.Modal(document.getElementById('editUserModal'));
        modal.show();
    });
<?php endif; ?>
</script>
