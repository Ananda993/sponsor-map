<?php
/**
 * Authentication Configuration and Functions
 * SponsorMap Application
 * 
 * Fungsi-fungsi autentikasi dan otorisasi
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * User roles
 */
define('ROLE_SUPERADMIN', 'superadmin');
define('ROLE_ADMIN', 'admin');
define('ROLE_PANITIA', 'panitia');

/**
 * Check if user is logged in
 * 
 * @return bool True if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check if user has specific role
 * 
 * @param string|array $role Role or array of roles to check
 * @return bool True if user has the role
 */
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $user_role = $_SESSION['role'] ?? '';
    
    if (is_array($role)) {
        return in_array($user_role, $role);
    }
    
    return $user_role === $role;
}

/**
 * Check if user is superadmin
 * 
 * @return bool True if user is superadmin
 */
function isSuperAdmin() {
    return hasRole(ROLE_SUPERADMIN);
}

/**
 * Check if user is admin or superadmin
 * 
 * @return bool True if user is admin or superadmin
 */
function isAdmin() {
    return hasRole([ROLE_SUPERADMIN, ROLE_ADMIN]);
}

/**
 * Get current user info
 * 
 * @return array User information
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'role' => $_SESSION['role'] ?? null
    ];
}

/**
 * Login user
 * 
 * @param string $username Username
 * @param string $password Password
 * @return bool|array True if login successful, or error message
 */
function login($username, $password) {
    try {
        $user = querySingle(
            "SELECT * FROM users WHERE username = ? AND status = 'active' LIMIT 1",
            [$username]
        );
        
        if (!$user) {
            return ['error' => 'Username tidak ditemukan atau tidak aktif'];
        }
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Update last login
            execute(
                "UPDATE users SET last_login = NOW() WHERE id = ?",
                [$user['id']]
            );
            
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            $_SESSION['last_activity'] = time();
            
            return true;
        }
        
        return ['error' => 'Password salah'];
        
    } catch (PDOException $e) {
        return ['error' => 'Error: ' . $e->getMessage()];
    }
}

/**
 * Logout user
 */
function logout() {
    // Unset all session variables
    $_SESSION = [];
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, 
            $params["path"], $params["domain"], 
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
}

/**
 * Check session timeout (30 minutes)
 * 
 * @return bool True if session is still valid
 */
function checkSessionTimeout() {
    if (!isLoggedIn()) {
        return false;
    }
    
    $timeout = 1800; // 30 minutes
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        logout();
        return false;
    }
    
    // Update last activity
    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * Require authentication
 * Redirect to login if not logged in
 */
function requireAuth() {
    if (!isLoggedIn() || !checkSessionTimeout()) {
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit();
    }
}

/**
 * Require specific role
 * 
 * @param string|array $role Role or array of roles
 */
function requireRole($role) {
    requireAuth();
    
    if (!hasRole($role)) {
        header('Location: index.php?error=' . urlencode('Anda tidak memiliki hak akses'));
        exit();
    }
}

/**
 * Get setting value from database
 * 
 * @param string $key Setting key
 * @param mixed $default Default value if not found
 * @return mixed Setting value
 */
function getSetting($key, $default = null) {
    try {
        $setting = querySingle(
            "SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1",
            [$key]
        );
        
        return $setting ? $setting['setting_value'] : $default;
    } catch (PDOException $e) {
        return $default;
    }
}

/**
 * Update setting value
 * 
 * @param string $key Setting key
 * @param mixed $value Setting value
 * @return bool True if successful
 */
function updateSetting($key, $value) {
    try {
        $existing = querySingle(
            "SELECT id FROM settings WHERE setting_key = ? LIMIT 1",
            [$key]
        );
        
        if ($existing) {
            execute(
                "UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?",
                [$value, $key]
            );
        } else {
            execute(
                "INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())",
                [$key, $value]
            );
        }
        
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Format currency based on settings
 * 
 * @param float $amount Amount
 * @return string Formatted currency
 */
function formatCurrency($amount) {
    if ($amount === null) {
        return '-';
    }
    
    $symbol = getSetting('currency_symbol', 'Rp.');
    $position = getSetting('currency_position', 'before');
    
    $formatted_amount = number_format($amount, 2, ',', '.');
    
    if ($position === 'before') {
        return $symbol . ' ' . $formatted_amount;
    } else {
        return $formatted_amount . ' ' . $symbol;
    }
}

/**
 * Get target sponsorship value
 * 
 * @return float Target value
 */
function getTargetSponsorship() {
    $target = getSetting('target_sponsorship', 0);
    return (float) $target;
}

/**
 * Calculate total sponsorship value
 * 
 * @return float Total value
 */
function getTotalSponsorshipValue() {
    try {
        $result = querySingle(
            "SELECT SUM(nilai_pemberian) as total FROM sponsors WHERE nilai_pemberian IS NOT NULL"
        );
        return (float) ($result['total'] ?? 0);
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Calculate sponsorship progress percentage
 * 
 * @return float Percentage (0-100)
 */
function getSponsorshipProgress() {
    $target = getTargetSponsorship();
    $total = getTotalSponsorshipValue();
    
    if ($target <= 0) {
        return 0;
    }
    
    return min(100, ($total / $target) * 100);
}

/**
 * Get tier options
 * 
 * @return array Tier options
 */
function getTierOptions() {
    return ['Bronze', 'Silver', 'Gold', 'Platinum', 'Menyusul'];
}

/**
 * Get jenis pemberian options
 * 
 * @return array Jenis pemberian options
 */
function getJenisPemberianOptions() {
    return ['Uang', 'Barang', 'Voucher', 'Lainnya'];
}

/**
 * Get status options
 * 
 * @return array Status options
 */
function getStatusOptions() {
    return [
        'Belum Dihubungi',
        'Sudah Dihubungi',
        'Menunggu Respon',
        'Tertarik',
        'Ditolak',
        'Deal'
    ];
}

/**
 * Redirect to dashboard or specified URL
 * 
 * @param string $url URL to redirect to
 */
function redirect($url = null) {
    $redirect_url = $url ?? 'index.php';
    header('Location: ' . $redirect_url);
    exit();
}
