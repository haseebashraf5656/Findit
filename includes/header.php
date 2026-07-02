<?php
// Initialize authentication checks and session
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

// Detect if executing within the admin directory to resolve paths
$path_prefix = '';
if (basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin') {
    $path_prefix = '../';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FINDIT – University Lost & Found</title>
    <!-- Stylesheet -->
    <link rel="stylesheet" href="<?php echo $path_prefix; ?>css/style.css">
</head>
<body>
    <div class="page-container">
        <!-- Navigation Bar -->
        <header class="navbar-container">
            <div class="navbar">
                <div class="logo">
                    <a href="<?php echo $path_prefix; ?>index.php">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search" style="color: var(--primary);"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        FIND<span>IT</span>
                    </a>
                </div>
                
                <button class="menu-toggle" aria-label="Toggle Menu">☰</button>
                
                <nav class="nav-links">
                    <?php if (is_admin_logged_in()): ?>
                        <!-- Admin Navigation -->
                        <a href="<?php echo $path_prefix; ?>admin/dashboard.php" class="<?php echo basename($_SERVER['SCRIPT_NAME']) == 'dashboard.php' ? 'active' : ''; ?>">Admin Dashboard</a>
                        <a href="<?php echo $path_prefix; ?>admin/users.php" class="<?php echo basename($_SERVER['SCRIPT_NAME']) == 'users.php' ? 'active' : ''; ?>">Manage Users</a>
                        <a href="<?php echo $path_prefix; ?>admin/posts.php" class="<?php echo basename($_SERVER['SCRIPT_NAME']) == 'posts.php' ? 'active' : ''; ?>">Manage Posts</a>
                        <div class="nav-buttons">
                            <a href="<?php echo $path_prefix; ?>login.php?logout=admin" class="btn btn-secondary btn-sm">Admin Logout</a>
                        </div>
                    <?php else: ?>
                        <!-- Standard/Student Navigation -->
                        <a href="<?php echo $path_prefix; ?>index.php" class="<?php echo basename($_SERVER['SCRIPT_NAME']) == 'index.php' ? 'active' : ''; ?>">Home</a>
                        <a href="<?php echo $path_prefix; ?>search.php" class="<?php echo basename($_SERVER['SCRIPT_NAME']) == 'search.php' ? 'active' : ''; ?>">Browse Items</a>
                        
                        <?php if (is_logged_in()): ?>
                            <a href="<?php echo $path_prefix; ?>dashboard.php" class="<?php echo basename($_SERVER['SCRIPT_NAME']) == 'dashboard.php' ? 'active' : ''; ?>">My Dashboard</a>
                            <a href="<?php echo $path_prefix; ?>profile.php" class="<?php echo basename($_SERVER['SCRIPT_NAME']) == 'profile.php' ? 'active' : ''; ?>">My Profile</a>
                            <div class="nav-buttons">
                                <a href="<?php echo $path_prefix; ?>create-lost.php" class="btn btn-outline btn-sm">Report Lost</a>
                                <a href="<?php echo $path_prefix; ?>create-found.php" class="btn btn-primary btn-sm">Report Found</a>
                                <a href="<?php echo $path_prefix; ?>login.php?logout=user" class="btn btn-secondary btn-sm">Logout</a>
                            </div>
                        <?php else: ?>
                            <a href="<?php echo $path_prefix; ?>admin/login.php" class="<?php echo basename($_SERVER['SCRIPT_NAME']) == 'login.php' && $path_prefix != '' ? 'active' : ''; ?>">Admin Area</a>
                            <div class="nav-buttons">
                                <a href="<?php echo $path_prefix; ?>login.php" class="btn btn-outline btn-sm">Log In</a>
                                <a href="<?php echo $path_prefix; ?>register.php" class="btn btn-primary btn-sm">Register</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </nav>
            </div>
        </header>

        <!-- Flash Messages Display -->
        <div class="flash-messages-container" style="max-width: 1280px; margin: 1.5rem auto 0 auto; width: 100%; padding: 0 1rem;">
            <?php if ($msg = get_flash_message('success')): ?>
                <div class="alert alert-success">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    <span><?php echo htmlspecialchars($msg); ?></span>
                </div>
            <?php endif; ?>
            <?php if ($msg = get_flash_message('error')): ?>
                <div class="alert alert-danger">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span><?php echo htmlspecialchars($msg); ?></span>
                </div>
            <?php endif; ?>
            <?php if ($msg = get_flash_message('warning')): ?>
                <div class="alert alert-warning">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    <span><?php echo htmlspecialchars($msg); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <main class="main-content">
