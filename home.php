<?php
require_once 'includes/bootstrap.php';

// --- Catégorie et type choisis (les catégories viennent de la base : admin > Categories) ---
$cats = load_categories($pdo);
$wanted = cat_slug($_GET['category'] ?? '');
$cur = null;
foreach ($cats as $c) {
    if (cat_slug($c['name']) === $wanted) { $cur = $c; break; }
}
if (!$cur && $cats) {
    $cur = $cats[0]; // catégorie inconnue ou absente : la première
}
$category = $cur ? cat_slug($cur['name']) : '';
$cat_name = $cur['name'] ?? '';

$wanted_sub = cat_slug($_GET['sub'] ?? '');
$cur_sub = null;
foreach ($cur['subs'] ?? [] as $s) {
    if (cat_slug($s['name']) === $wanted_sub) { $cur_sub = $s; break; }
}
$sub    = $cur_sub ? cat_slug($cur_sub['name']) : '';
$search = trim($_GET['q'] ?? '');
$sort   = $_GET['sort'] ?? 'new';

// --- Construction de la requête SQL (toujours avec des paramètres « ? ») ---
$sql = "SELECT p.*, sc.name AS sub_name, COALESCE(SUM(ps.quantity), 0) AS total_stock
        FROM products p
        JOIN sub_categories sc ON p.sub_category_id = sc.id
        LEFT JOIN product_sizes ps ON ps.product_id = p.id
        WHERE sc.category_id = ?";
$params = [$cur['id'] ?? 0];

if ($cur_sub) {
    $sql .= ' AND sc.id = ?';
    $params[] = $cur_sub['id'];
} elseif ($search === '') {
    // Page d'accueil d'une catégorie : produits mis en avant
    $sql .= ' AND p.is_featured = 1';
}
if ($search !== '') {
    $sql .= ' AND LOWER(p.title) LIKE LOWER(?)'; // recherche sans tenir compte des majuscules
    $params[] = '%' . $search . '%';
}

$sql .= ' GROUP BY p.id, sc.name';
$orders_by = [
    'new'        => 'p.id DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
];
$sql .= ' ORDER BY (COALESCE(SUM(ps.quantity),0) = 0), ' . ($orders_by[$sort] ?? $orders_by['new']);

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Pastilles des couleurs sous chaque produit (une seule requête pour toute la liste)
$dots_by_product = colors_by_product($pdo, array_column($products, 'id'));

// Titre de la section
if ($search !== '') {
    $section_title = 'Results for “' . $search . '”';
} elseif ($cur_sub) {
    $section_title = $cat_name . ' · ' . $cur_sub['name'];
} else {
    $section_title = $cat_name !== '' ? 'Featured for ' . $cat_name : 'Our collection';
}

// Textes du bandeau : Men / Women ont les leurs, les nouvelles catégories un texte général
$hero = [
    'men'   => ['Men collection', 'Effortless everyday style'],
    'women' => ['Women collection', 'Elegance in every detail'],
][$category] ?? [$cat_name !== '' ? $cat_name . ' collection' : 'Fashion Store', 'New pieces, chosen for you'];

$cat_link = 'home.php?category=' . rawurlencode($category);

$page_title      = ($cat_name !== '' ? $cat_name : 'Shop') . ' — Fashion Store';
$active_category = $category;
require 'includes/header.php';
?>

<section class="hero hero-<?= $category === 'women' ? 'women' : 'default' ?>">
    <div class="hero-inner">
        <p class="hero-kicker"><?= e($hero[0]) ?></p>
        <h1 class="hero-title"><?= e($hero[1]) ?></h1>
        <p class="hero-text">Premium pieces, delivered to your wilaya. Pay cash on delivery.</p>
    </div>
</section>

<main class="container">

    <div class="toolbar">
        <nav class="chips" aria-label="Sub categories">
            <a href="<?= e($cat_link) ?>" class="chip <?= $sub === '' && $search === '' ? 'active' : '' ?>">Featured</a>
            <?php foreach ($cur['subs'] ?? [] as $s): $s_slug = cat_slug($s['name']); ?>
                <a href="<?= e($cat_link . '&sub=' . rawurlencode($s_slug)) ?>" class="chip <?= $sub === $s_slug ? 'active' : '' ?>"><?= e($s['name']) ?></a>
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
                        <img src="<?= e(photo_url($p['image'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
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
                        <?php $dots = $dots_by_product[(int) $p['id']] ?? []; if ($dots): ?>
                            <span class="product-colors" aria-label="<?= count($dots) ?> color<?= count($dots) === 1 ? '' : 's' ?>">
                                <?php foreach (array_slice($dots, 0, 5) as $d): ?>
                                    <span class="swatch" style="--swatch: <?= e($d['hex']) ?>" title="<?= e($d['name']) ?>"></span>
                                <?php endforeach; ?>
                                <?php if (count($dots) > 5): ?><span class="more">+<?= count($dots) - 5 ?></span><?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">🧥</div>
            <h3>No products here yet</h3>
            <p>Try another category or clear your search.</p>
            <a href="<?= e($cat_link) ?>" class="btn btn-primary">See featured products</a>
        </div>
    <?php endif; ?>
</main>

<?php require 'includes/footer.php'; ?>
