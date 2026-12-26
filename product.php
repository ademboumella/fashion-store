<?php
require_once 'includes/bootstrap.php';

$product_id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT p.*, sc.name AS sub_name, sc.id AS sub_id, c.name AS cat_name
     FROM products p
     JOIN sub_categories sc ON p.sub_category_id = sc.id
     JOIN categories c      ON sc.category_id   = c.id
     WHERE p.id = ?"
);
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'This product does not exist anymore.');
    redirect('home.php');
}

// Tailles dans l'ordre S, M, L, XL
$stmt = $pdo->prepare("SELECT size, quantity FROM product_sizes WHERE product_id = ?
                       ORDER BY CASE size WHEN 'S' THEN 1 WHEN 'M' THEN 2 WHEN 'L' THEN 3 WHEN 'XL' THEN 4 ELSE 5 END");
$stmt->execute([$product_id]);
$sizes = $stmt->fetchAll();
$total_stock = array_sum(array_column($sizes, 'quantity'));

// Couleurs (facultatives) : chacune a son stock par taille. On propose d'abord la première couleur en stock ;
// les tailles et la photo affichées sont les siennes (script.js les change quand le client choisit une autre couleur).
$colors = product_colors($pdo, $product_id);
$chosen = null;
if ($colors) {
    $total_stock = array_sum(array_column($colors, 'total'));
    foreach ($colors as $c) {
        if ($c['total'] > 0) { $chosen = $c; break; }
    }
    $sizes = [];
    foreach (SIZES as $s) {
        $sizes[] = ['size' => $s, 'quantity' => $chosen['stock'][$s] ?? 0];
    }
}
$main_photo = $chosen && $chosen['image'] !== '' ? $chosen['image'] : $product['image'];

// Produits similaires (même sous-catégorie)
$stmt = $pdo->prepare("SELECT id, title, price, image FROM products WHERE sub_category_id = ? AND id <> ? ORDER BY RANDOM() LIMIT 4");
$stmt->execute([$product['sub_id'], $product_id]);
$related = $stmt->fetchAll();

$cat_slug        = cat_slug($product['cat_name']);
$cat_link        = 'home.php?category=' . rawurlencode($cat_slug);
$page_title      = $product['title'] . ' — Fashion Store';
$active_category = $cat_slug;
require 'includes/header.php';
?>

<main class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e($cat_link) ?>"><?= e($product['cat_name']) ?></a>
        <span>/</span>
        <a href="<?= e($cat_link . '&sub=' . rawurlencode(cat_slug($product['sub_name']))) ?>"><?= e($product['sub_name']) ?></a>
        <span>/</span>
        <span aria-current="page"><?= e($product['title']) ?></span>
    </nav>

    <div class="product-detail">
        <div class="detail-media">
            <img src="<?= e(photo_url($main_photo)) ?>" alt="<?= e($product['title']) ?>">
        </div>

        <div class="detail-info">
            <span class="product-cat"><?= e($product['cat_name']) ?> · <?= e($product['sub_name']) ?></span>
            <h1 class="detail-title"><?= e($product['title']) ?></h1>
            <p class="detail-price"><?= money($product['price']) ?></p>
            <p class="detail-desc"><?= e($product['description'] ?: 'Premium apparel from FASHION. Minimalist design, high quality materials, tailored for a perfect modern fit.') ?></p>

            <?php if ($total_stock <= 0): ?>
                <div class="notice notice-dark">This product is sold out for now. Check back soon!</div>
            <?php else: ?>
                <form action="add_to_cart.php" method="POST" class="buy-form" id="buy-form" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

                    <?php if ($colors): ?>
                        <fieldset class="field">
                            <legend class="label">Color <span class="muted" id="color-hint">— <?= e($chosen['name']) ?></span></legend>
                            <div class="color-picker">
                                <?php foreach ($colors as $c):
                                    $id  = 'color-' . $c['id'];
                                    $out = $c['total'] <= 0;
                                ?>
                                    <input type="radio" name="color_id" value="<?= $c['id'] ?>" id="<?= $id ?>"
                                           data-name="<?= e($c['name']) ?>" data-stock="<?= e(json_encode($c['stock'])) ?>"
                                           data-image="<?= e(photo_url($c['image'] !== '' ? $c['image'] : $product['image'])) ?>"
                                           <?= $out ? 'disabled' : '' ?> <?= $c['id'] === $chosen['id'] ? 'checked' : '' ?> required>
                                    <label for="<?= $id ?>" class="color-option">
                                        <span class="swatch" style="--swatch: <?= e($c['hex']) ?>"></span>
                                        <span class="color-name"><?= e($c['name']) ?></span>
                                        <?php if ($out): ?><small>Sold out</small><?php endif; ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php endif; ?>

                    <fieldset class="field">
                        <legend class="label">Size <span class="muted" id="size-hint">— choose your size</span></legend>
                        <div class="size-picker">
                            <?php foreach ($sizes as $s):
                                $qty = (int) $s['quantity'];
                                $id  = 'size-' . strtolower($s['size']);
                            ?>
                                <input type="radio" name="size" value="<?= e($s['size']) ?>" id="<?= $id ?>" data-stock="<?= $qty ?>" <?= $qty === 0 ? 'disabled' : '' ?> required>
                                <label for="<?= $id ?>" class="size-option">
                                    <strong><?= e($s['size']) ?></strong>
                                    <small><?= $qty === 0 ? 'Out' : ($qty <= 3 ? $qty . ' left' : 'In stock') ?></small>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <div class="field">
                        <label class="label" for="quantity">Quantity</label>
                        <div class="qty-stepper" data-stepper>
                            <button type="button" class="qty-btn" data-step="-1" aria-label="Decrease">−</button>
                            <input type="number" id="quantity" name="quantity" value="1" min="1" max="10" required class="qty-input">
                            <button type="button" class="qty-btn" data-step="1" aria-label="Increase">+</button>
                        </div>
                    </div>

                    <div class="buy-actions">
                        <button type="submit" name="go" value="stay" class="btn btn-primary btn-lg btn-block">Add to cart</button>
                        <button type="submit" name="go" value="cart" class="btn btn-outline btn-lg btn-block">Buy now</button>
                    </div>
                </form>
            <?php endif; ?>

            <ul class="perks">
                <li>🚚 Delivery to all 58 wilayas</li>
                <li>💵 Pay cash when you receive it</li>
                <li>↺ Size exchange within 7 days</li>
            </ul>
        </div>
    </div>

    <?php if ($related): ?>
        <section class="related">
            <h2 class="section-title">You may also like</h2>
            <div class="product-grid product-grid-sm">
                <?php foreach ($related as $r): ?>
                    <a href="product.php?id=<?= (int) $r['id'] ?>" class="product-card">
                        <div class="product-media"><img src="<?= e(photo_url($r['image'])) ?>" alt="<?= e($r['title']) ?>" loading="lazy"></div>
                        <div class="product-body">
                            <h3 class="product-name"><?= e($r['title']) ?></h3>
                            <p class="product-price"><?= money($r['price']) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require 'includes/footer.php'; ?>
