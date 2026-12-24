<?php
require_once 'includes/bootstrap.php';

// --- Filtres lus dans l'URL ---------------------------------------------
$category = strtolower($_GET['category'] ?? 'men');
if (!in_array($category, ['men', 'women'], true)) {
    $category = 'men';
}
$sub    = strtolower(trim($_GET['sub'] ?? ''));
$search = trim($_GET['q'] ?? '');
$sort   = $_GET['sort'] ?? 'new';

$sub_categories = ['t-shirts' => 'T-Shirts', 'pants' => 'Pants', 'shoes' => 'Shoes'];
if ($sub !== '' && !isset($sub_categories[$sub])) {
    $sub = '';
}

// --- Construction de la requête SQL (toujours avec des paramètres « ? ») ---
$sql = "SELECT p.*, sc.name AS sub_name, COALESCE(SUM(ps.quantity), 0) AS total_stock
        FROM products p
        JOIN sub_categories sc ON p.sub_category_id = sc.id
        JOIN categories c      ON sc.category_id   = c.id
        LEFT JOIN product_sizes ps ON ps.product_id = p.id
        WHERE LOWER(c.name) = ?";
$params = [$category];

if ($sub !== '') {
    $sql .= ' AND LOWER(sc.name) = ?';
    $params[] = $sub;
} elseif ($search === '') {
    // Page d'accueil d'une catégorie : produits mis en avant
    $sql .= ' AND p.is_featured = 1';
}
if ($search !== '') {
    $sql .= ' AND p.title LIKE ?';
    $params[] = '%' . $search . '%';
}

$sql .= ' GROUP BY p.id';
$orders_by = [
    'new'        => 'p.id DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
];
$sql .= ' ORDER BY (COALESCE(SUM(ps.quantity),0) = 0), ' . ($orders_by[$sort] ?? $orders_by['new']);

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Titre de la section
if ($search !== '') {
    $section_title = 'Results for “' . $search . '”';
} elseif ($sub !== '') {
    $section_title = ucfirst($category) . ' · ' . $sub_categories[$sub];
} else {
    $section_title = 'Featured for ' . ucfirst($category);
}

$page_title      = ucfirst($category) . ' — Fashion Store';
$active_category = $category;
require 'includes/header.php';
?>

<section class="hero hero-<?= e($category) ?>">
    <div class="hero-inner">
        <p class="hero-kicker"><?= $category === 'men' ? 'Men collection' : 'Women collection' ?></p>
        <h1 class="hero-title"><?= $category === 'men' ? 'Effortless everyday style' : 'Elegance in every detail' ?></h1>
        <p class="hero-text">Premium pieces, delivered to your wilaya. Pay cash on delivery.</p>
    </div>
</section>

<main class="container">

    <div class="toolbar">
        <nav class="chips" aria-label="Sub categories">
            <a href="?category=<?= e($category) ?>" class="chip <?= $sub === '' && $search === '' ? 'active' : '' ?>">Featured</a>
            <?php foreach ($sub_categories as $slug => $label): ?>
                <a href="?category=<?= e($category) ?>&sub=<?= $slug ?>" class="chip <?= $sub === $slug ? 'active' : '' ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>

        <form class="filters" method="GET">
            <input type="hidden" name="category" value="<?= e($category) ?>">
            <?php if ($sub !== ''): ?><input type="hidden" name="sub" value="<?= e($sub) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search products…" class="input input-search" aria-label="Search">
            <select name="sort" class="input" aria-label="Sort" onchange="this.form.submit()">
                <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Newest</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
            </select>
        </form>
    </div>

    <div class="section-head">
        <h2 class="section-title"><?= e($section_title) ?></h2>
        <span class="muted"><?= count($products) ?> item<?= count($products) === 1 ? '' : 's' ?></span>
    </div>

    <?php if ($products): ?>
        <div class="product-grid">
            <?php foreach ($products as $p):
                $stock  = (int) $p['total_stock'];
                $is_out = $stock <= 0;
                $is_low = !$is_out && $stock <= 5;
            ?>
                <a href="product.php?id=<?= (int) $p['id'] ?>" class="product-card <?= $is_out ? 'is-out' : '' ?>">
                    <div class="product-media">
                        <img src="assets/images/<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                        <?php if ($is_out): ?>
                            <span class="badge badge-dark">Sold out</span>
                        <?php elseif ($is_low): ?>
                            <span class="badge badge-warn">Only <?= $stock ?> left</span>
                        <?php elseif ($p['is_featured']): ?>
                            <span class="badge badge-accent">Featured</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-body">
                        <span class="product-cat"><?= e($p['sub_name']) ?></span>
                        <h3 class="product-name"><?= e($p['title']) ?></h3>
                        <p class="product-price"><?= money($p['price']) ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">🧥</div>
            <h3>No products here yet</h3>
            <p>Try another category or clear your search.</p>
            <a href="?category=<?= e($category) ?>" class="btn btn-primary">See featured products</a>
        </div>
    <?php endif; ?>
</main>

<?php require 'includes/footer.php'; ?>
