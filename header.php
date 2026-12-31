<?php
$pageTitle = $pageTitle ?? 'Subscription & Utility Tracker';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$flashMessage = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | HearthLedger</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Lora:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= !empty($_SESSION['user_id']) ? 'dashboard.php' : 'login.php' ?>">
        <span class="brand-mark">H</span><span>HearthLedger</span>
    </a>
    <?php if (!empty($_SESSION['user_id'])): ?>
    <nav class="main-nav" aria-label="Main navigation">
        <a class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
        <a class="<?= in_array($currentPage, ['subscriptions.php','add_subscription.php','edit_subscription.php'], true) ? 'active' : '' ?>" href="subscriptions.php">Subscriptions</a>
        <a class="<?= in_array($currentPage, ['bills.php','add_bill.php','edit_bill.php'], true) ? 'active' : '' ?>" href="bills.php">Utility bills</a>
        <a class="<?= $currentPage === 'history.php' ? 'active' : '' ?>" href="history.php">Payment history</a>
        <a class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>" href="profile.php">Profile</a>
        <a class="nav-logout" href="logout.php">Log out</a>
    </nav>
    <?php endif; ?>
</header>
<main class="page-shell">
<?php if ($flashMessage): ?>
    <div class="alert <?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>
