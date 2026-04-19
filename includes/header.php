<?php
// includes/header.php — Shared header & navigation
// Include config.php before this file in every page
$unread = isLoggedIn() ? countUnreadMessages($conn) : 0;
$currentUser = isLoggedIn() ? getCurrentUser($conn) : null;
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?><?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
    <?= isset($extraHead) ? $extraHead : '' ?>
</head>
<body>

<!-- ===== NAVBAR ===== -->
<header class="navbar">
    <div class="container nav-inner">

        <!-- Logo -->
        <a href="<?= SITE_URL ?>/index.php" class="logo">
            <span class="logo-icon">⚡</span>FreelanceHub
        </a>

        <!-- Search bar -->
        <form class="nav-search" action="<?= SITE_URL ?>/services.php" method="GET">
            <input type="text" name="q" placeholder="Search services…"
                   value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>">
            <button type="submit">🔍</button>
        </form>

        <!-- Nav links -->
        <nav class="nav-links">
            <a href="<?= SITE_URL ?>/services.php" class="<?= $currentPage === 'services.php' ? 'active' : '' ?>">Browse</a>

            <?php if (isLoggedIn()): ?>
                <!-- Messages with badge -->
                <a href="<?= SITE_URL ?>/messages.php" class="nav-msg <?= $currentPage === 'messages.php' ? 'active' : '' ?>">
                    Inbox
                    <?php if ($unread > 0): ?>
                        <span class="badge"><?= $unread ?></span>
                    <?php endif; ?>
                </a>

                <!-- User dropdown -->
                <div class="dropdown">
                    <button class="dropdown-toggle">
                        <img src="<?= SITE_URL ?>/uploads/avatars/<?= e($currentUser['avatar']) ?>"
                             onerror="this.src='<?= SITE_URL ?>/uploads/avatars/default.png'"
                             alt="avatar" class="nav-avatar">
                        <?= e($currentUser['username']) ?> ▾
                    </button>
                    <div class="dropdown-menu">
                        <a href="<?= SITE_URL ?>/dashboard.php">Dashboard</a>
                        <a href="<?= SITE_URL ?>/profile.php">My Profile</a>
                        <a href="<?= SITE_URL ?>/my_services.php">My Services</a>
                        <a href="<?= SITE_URL ?>/create_service.php">+ New Service</a>
                        <div class="divider"></div>
                        <a href="<?= SITE_URL ?>/logout.php" class="text-danger">Logout</a>
                    </div>
                </div>

            <?php else: ?>
                <a href="<?= SITE_URL ?>/login.php"    class="btn btn-outline">Login</a>
                <a href="<?= SITE_URL ?>/register.php" class="btn btn-primary">Join Free</a>
            <?php endif; ?>
        </nav>

        <!-- Mobile hamburger -->
        <button class="hamburger" id="hamburger" aria-label="Toggle menu">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<!-- Mobile nav overlay -->
<div class="mobile-nav" id="mobileNav">
    <a href="<?= SITE_URL ?>/services.php">Browse Services</a>
    <?php if (isLoggedIn()): ?>
        <a href="<?= SITE_URL ?>/dashboard.php">Dashboard</a>
        <a href="<?= SITE_URL ?>/profile.php">My Profile</a>
        <a href="<?= SITE_URL ?>/my_services.php">My Services</a>
        <a href="<?= SITE_URL ?>/create_service.php">+ New Service</a>
        <a href="<?= SITE_URL ?>/messages.php">Inbox <?= $unread > 0 ? "($unread)" : '' ?></a>
        <a href="<?= SITE_URL ?>/logout.php">Logout</a>
    <?php else: ?>
        <a href="<?= SITE_URL ?>/login.php">Login</a>
        <a href="<?= SITE_URL ?>/register.php">Register</a>
    <?php endif; ?>
</div>

<main class="main-content">
