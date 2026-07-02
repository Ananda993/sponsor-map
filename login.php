<?php
/**
 * SponsorMap - Login Page
 * Authentication page for users
 */

// Include configuration
require_once 'config/database.php';
require_once 'config/auth.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Function to escape output
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Handle login form submission
$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username)) {
        $errors['username'] = 'Username harus diisi';
    }
    
    if (empty($password)) {
        $errors['password'] = 'Password harus diisi';
    }
    
    if (empty($errors)) {
        $result = login($username, $password);
        
        if ($result === true) {
            // Get redirect URL
            $redirect = $_GET['redirect'] ?? 'index.php';
            header('Location: ' . $redirect);
            exit();
        } elseif (is_array($result) && isset($result['error'])) {
            $errors['login'] = $result['error'];
        }
    }
}

// Get all active users for demo info (optional)
try {
    $users = query("SELECT id, username, full_name, role FROM users WHERE status = 'active' ORDER BY role DESC, full_name");
} catch (PDOException $e) {
    $users = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login - SponsorMap">
    <title>Login | SponsorMap</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        body {
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            max-width: 450px;
            width: 100%;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            padding: 2rem;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }
        
        .login-logo i {
            font-size: 2.5rem;
            color: white;
        }
        
        .login-title {
            font-weight: 700;
            color: #212529;
            margin-bottom: 0.5rem;
        }
        
        .login-subtitle {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .form-control {
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
        }
        
        .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
            border-color: #0d6efd;
        }
        
        .btn-login {
            width: 100%;
            padding: 0.75rem;
            border-radius: 0.5rem;
            font-weight: 600;
        }
        
        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.15);
        }
        
        .login-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .user-info {
            background: #f8f9fa;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-top: 1rem;
            font-size: 0.875rem;
        }
        
        .user-info-title {
            font-weight: 600;
            color: #212529;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
        
        .user-item {
            display: flex;
            justify-content: space-between;
            padding: 0.25rem 0;
            color: #495057;
        }
        
        .alert {
            border-radius: 0.5rem;
            border: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Header -->
        <div class="login-header">
            <div class="login-logo">
                <i class="bi bi-geo-alt-fill"></i>
            </div>
            <h1 class="login-title">SponsorMap</h1>
            <p class="login-subtitle">Silakan masuk untuk melanjutkan</p>
        </div>

        <!-- Display error if any -->
        <?php if (isset($errors['login'])): ?>
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo e($errors['login']); ?>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="login.php?<?php echo isset($_GET['redirect']) ? 'redirect=' . e($_GET['redirect']) : ''; ?>" novalidate>
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-person"></i>
                    </span>
                    <input type="text" class="form-control <?php echo isset($errors['username']) ? 'is-invalid' : ''; ?>"
                           id="username" name="username"
                           value="<?php echo e($username); ?>"
                           placeholder="Masukkan username" required>
                    <?php if (isset($errors['username'])): ?>
                        <div class="invalid-feedback"><?php echo e($errors['username']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-lock"></i>
                    </span>
                    <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>"
                           id="password" name="password"
                           placeholder="Masukkan password" required>
                    <?php if (isset($errors['password'])): ?>
                        <div class="invalid-feedback"><?php echo e($errors['password']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="showPassword">
                <label class="form-check-label" for="showPassword">
                    Tampilkan password
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary btn-login">
                <i class="bi bi-box-arrow-in-right me-2"></i> Masuk
            </button>
        </form>

        <!-- User Info for Demo -->
        <?php if (!empty($users)): ?>
            <div class="user-info">
                <div class="user-info-title">
                    <i class="bi bi-info-circle me-1"></i> Akun Demo
                </div>
                <?php foreach ($users as $user): ?>
                    <div class="user-item">
                        <span><strong><?php echo e($user['username']); ?></strong></span>
                        <span class="text-muted">
                            <span class="badge bg-<?php echo $user['role'] === 'superadmin' ? 'dark' : ($user['role'] === 'admin' ? 'primary' : 'success'); ?>">
                                <?php echo e(ucfirst($user['role'])); ?>
                            </span>
                        </span>
                    </div>
                <?php endforeach; ?>
                <small class="text-muted mt-2 d-block">Password default: admin123</small>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="login-footer">
            <p class="mb-0 text-muted small">
                &copy; <?php echo date('Y'); ?> SponsorMap
            </p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Toggle password visibility -->
    <script>
        document.getElementById('showPassword').addEventListener('change', function() {
            var passwordInput = document.getElementById('password');
            passwordInput.type = this.checked ? 'text' : 'password';
        });
        
        // Focus on username input
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
        });
    </script>
</body>
</html>
