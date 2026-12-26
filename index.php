<?php
require_once 'includes/bootstrap.php';
// Un bouton par catégorie (gérées dans admin > Categories), 4 au maximum
$splash_cats = array_slice(load_categories($pdo), 0, 4);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#111111">
    <title>Welcome to <?= e(STORE_NAME) ?></title>
    <link rel="icon" href="favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="assets/brand/apple-touch-icon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="splash-body">

    <div class="splash">
        <video autoplay loop muted playsinline class="splash-video">
            <source src="assets/videos/intro.mp4" type="video/mp4">
        </video>
        <div class="splash-overlay"></div>

        <div class="splash-content">
            <p class="splash-kicker">New season collection</p>
            <h1 class="splash-logo"><img src="assets/brand/logo-full.webp?v=<?= ASSET_VERSION ?>" alt="<?= e(STORE_NAME) ?>" width="300" height="282"></h1>
            <p class="splash-text">Refresh your look</p>
            <div class="splash-actions">
                <?php foreach ($splash_cats as $i => $c): ?>
                    <a href="home.php?category=<?= e(rawurlencode(cat_slug($c['name']))) ?>" class="btn <?= $i === 0 ? 'btn-primary' : 'btn-light' ?> btn-lg">Shop <?= e($c['name']) ?></a>
                <?php endforeach; ?>
                <?php if (!$splash_cats): ?>
                    <a href="home.php" class="btn btn-primary btn-lg">Enter the shop</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>
</html>
