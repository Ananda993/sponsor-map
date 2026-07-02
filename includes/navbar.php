<?php
/**
 * Navbar Include File
 * SponsorMap Application
 * 
 * Berisi navbar Bootstrap 5 untuk navigasi aplikasi
 */

// Include auth functions for role checking
require_once __DIR__ . '/../config/auth.php';

// Get current page name for active state
$current_page = basename($_SERVER['PHP_SELF'] ?? '');

// Determine base URL
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$is_in_pages = strpos($script_name, '/pages/') !== false || strpos($script_name, '\\pages\\') !== false;
$base_url = $is_in_pages ? '../' : '';
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="<?php echo $base_url; ?>index.php">
            <i class="bi bi-geo-alt-fill me-2"></i>
            <span class="fw-bold">SponsorMap</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>pages/dashboard.php">
                        <i class="bi bi-house-door me-1"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page === 'sponsors.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>pages/sponsors.php">
                        <i class="bi bi-people me-1"></i> Daftar Sponsor
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page === 'sponsor_map.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>pages/sponsor_map.php">
                        <i class="bi bi-map me-1"></i> Peta Sponsor
                    </a>
                </li>
            </ul>
            
            <!-- Search bar (optional) -->
            <form class="d-flex ms-auto" action="<?php echo $base_url; ?>pages/sponsors.php" method="get">
                <div class="input-group input-group-sm">
                    <input class="form-control" type="text" name="search" 
                           placeholder="Cari sponsor..." 
                           value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" 
                           aria-label="Search">
                    <button class="btn btn-light" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>
            
            <!-- User/action menu -->
            <ul class="navbar-nav ms-2">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base_url; ?>pages/sponsor_add.php">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Sponsor
                    </a>
                </li>
                <?php if (isSuperAdmin()): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page === 'setting.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_url; ?>pages/setting.php">
                        <img src="<?php echo $base_url; ?>assets/icon/settings.svg" alt="Settings" class="me-1" style="width: 16px; height: 16px;">
                        Setting
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
