<?php
/**
 * SponsorMap - Logout Page
 * Handles user logout
 */

// Include configuration
require_once 'config/database.php';
require_once 'config/auth.php';

// Logout user
logout();

// Redirect to login page with success message
header('Location: login.php?success=' . urlencode('Anda telah keluar dari sistem'));
exit();
