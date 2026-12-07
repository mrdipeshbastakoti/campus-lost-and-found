<?php
require_once __DIR__ . '/bootstrap.php';
$pageTitle = $pageTitle ?? 'Campus Lost & Found';
$activePage = $activePage ?? 'home';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/accounts.css">
    <link rel="stylesheet" href="assets/css/reports.css">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
    <div class="container header-content">
        <a class="site-name" href="index.php">Campus Lost &amp; Found<span>Dong-Eui University</span></a>
        <?php if (AuthService::currentUserId() !== null && isset($_SESSION['name'])): ?>
            <span class="account-name">Hi, <?= escape($_SESSION['name']) ?></span>
        <?php endif; ?>
        <nav aria-label="Main navigation">
            <a href="index.php" <?= $activePage === 'home' ? 'aria-current="page"' : '' ?>>Home</a>
            <a href="search.php" <?= $activePage === 'search' ? 'aria-current="page"' : '' ?>>Search items</a>
            <?php if (AuthService::currentUserId() === null): ?>
                <a href="register.php" <?= $activePage === 'register' ? 'aria-current="page"' : '' ?>>Register</a>
                <a href="login.php" <?= $activePage === 'login' ? 'aria-current="page"' : '' ?>>Log in</a>
            <?php else: ?>
                <a href="report.php" <?= $activePage === 'report' ? 'aria-current="page"' : '' ?>>Report an item</a>
                <a href="my-reports.php" <?= $activePage === 'my-reports' ? 'aria-current="page"' : '' ?>>My Reports</a>
                <a href="my-claims.php" <?= $activePage === 'claims' ? 'aria-current="page"' : '' ?>>My Claims</a>
                <a href="manage-found.php" <?= $activePage === 'manage-found' ? 'aria-current="page"' : '' ?>>Manage found items</a>
                <form class="logout-form" action="logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= escape(Session::csrfToken()) ?>">
                    <button type="submit" class="nav-button">Log out</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main" class="container">
