<?php require_once 'config/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#111111">
    <title>Welcome to Fashion Store</title>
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
            <h1 class="splash-logo">FASHION STORE</h1>
            <p class="splash-text">Refresh your look</p>
            <div class="splash-actions">
                <a href="home.php?category=men" class="btn btn-primary btn-lg">Shop Men</a>
                <a href="home.php?category=women" class="btn btn-light btn-lg">Shop Women</a>
            </div>
        </div>
    </div>

</body>
</html>
