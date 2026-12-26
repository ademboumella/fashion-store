<?php
// En-tête commun de la boutique.
// Variables attendues (facultatives) : $page_title, $active_category
$page_title      = $page_title ?? STORE_NAME;
$active_category = $active_category ?? '';
$count           = cart_count();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#111111">
    <title><?= e($page_title) ?></title>
    <link rel="icon" href="favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="assets/brand/apple-touch-icon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="shop">

<header class="site-header">
    <div class="header-inner">
        <a href="home.php" class="logo logo-mark"><img src="assets/brand/logo-mark.png?v=<?= ASSET_VERSION ?>" alt="<?= e(STORE_NAME) ?>" width="46" height="46"></a>

        <nav class="main-nav" aria-label="Categories">
            <?php foreach (load_categories($pdo) as $nav_cat): $slug = cat_slug($nav_cat['name']); ?>
                <a href="home.php?category=<?= e(rawurlencode($slug)) ?>" class="nav-link <?= $active_category === $slug ? 'active' : '' ?>"><?= e($nav_cat['name']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="header-actions">
            <a href="cart.php" class="cart-link" aria-label="Shopping cart">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l-1 13H7L6 7Zm3 0a3 3 0 0 1 6 0"/></svg>
                <span>Cart</span>
                <span class="cart-badge <?= $count ? '' : 'is-empty' ?>"><?= $count ?></span>
            </a>
            <a href="admin/login.php" class="btn btn-ghost btn-sm admin-entry">Admin</a>
        </div>
    </div>
</header>

<div class="toast-stack" aria-live="polite">
    <?php foreach (take_flashes() as $f): ?>
        <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
</div>
