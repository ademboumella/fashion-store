<?php
// Mise en page commune de l'espace admin (menu latéral + en-tête).
// À inclure APRÈS avoir défini $page_title et $active (dashboard|orders|products|categories|delivery|add).
function admin_header(string $page_title, string $active): void
{ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — Fashion Admin</title>
    <link rel="icon" href="../favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="../assets/brand/apple-touch-icon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="admin">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="dashboard.php" class="logo logo-light logo-mark"><img src="../assets/brand/logo-mark.png?v=<?= ASSET_VERSION ?>" alt="<?= e(STORE_NAME) ?>" width="38" height="38"> <small>Admin</small></a>
        <nav class="admin-nav">
            <a href="dashboard.php" class="<?= $active === 'dashboard' ? 'active' : '' ?>">📊 <span>Dashboard</span></a>
            <a href="orders.php" class="<?= $active === 'orders' ? 'active' : '' ?>">🧾 <span>Orders</span></a>
            <a href="manage_products.php" class="<?= $active === 'products' ? 'active' : '' ?>">📦 <span>Products</span></a>
            <a href="categories.php" class="<?= $active === 'categories' ? 'active' : '' ?>">🗂️ <span>Categories</span></a>
            <a href="delivery.php" class="<?= $active === 'delivery' ? 'active' : '' ?>">🚚 <span>Delivery</span></a>
            <a href="add_product.php" class="<?= $active === 'add' ? 'active' : '' ?>">➕ <span>Add product</span></a>
        </nav>
        <div class="admin-sidebar-foot">
            <a href="../home.php" target="_blank">↗ <span>View shop</span></a>
            <a href="logout.php">⎋ <span>Logout</span></a>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <h1 class="admin-title"><?= e($page_title) ?></h1>
            <span class="muted">Signed in as <strong><?= e($_SESSION['admin_user'] ?? '') ?></strong></span>
        </header>
        <div class="toast-stack" aria-live="polite">
            <?php foreach (take_flashes() as $f): ?>
                <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
        </div>
<?php }

function admin_footer(): void
{ ?>
    </main>
</div>
<script src="../assets/js/script.js?v=<?= ASSET_VERSION ?>"></script>
<script src="../assets/js/admin.js?v=<?= ASSET_VERSION ?>"></script>
</body>
</html>
<?php }
