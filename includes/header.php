<?php
/**
 * Header Include File
 * SponsorMap Application
 * 
 * Berisi meta tags, title, dan CSS links
 */

// Set default page title
$page_title = isset($page_title) ? $page_title : 'SponsorMap';

// Determine base URL for assets
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$is_in_pages = strpos($script_name, '/pages/') !== false || strpos($script_name, '\\pages\\') !== false;
$base_url = $is_in_pages ? '../' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Aplikasi manajemen dan pemetaan sponsor untuk event">
    <meta name="author" content="SponsorMap">
    
    <title><?php echo htmlspecialchars($page_title); ?> | SponsorMap</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Leaflet.js CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Custom CSS -->
    <link href="<?php echo $base_url; ?>assets/css/style.css" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo $base_url; ?>assets/images/favicon.ico">
    
    <!-- HTML5 Shiv and Respond.js for IE8 support (optional) -->
    <!--[if lt IE 9]>
        <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
        <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
</head>
<body>
