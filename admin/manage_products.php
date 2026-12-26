<?php
require_once __DIR__ . '/_auth.php';

// --- Suppression (en POST, avec jeton CSRF) ---------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $p_id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT title, image FROM products WHERE id = ?');
    $stmt->execute([$p_id]);
    $prod = $stmt->fetch();
    if ($prod) {
        // Les tailles et les couleurs sont supprimées en cascade ; les anciennes commandes gardent
        // le nom et le prix du produit (order_items.product_id devient NULL).
        $imgs = $pdo->prepare("SELECT image FROM product_colors WHERE product_id = ? AND image <> ''");
        $imgs->execute([$p_id]);
        $color_images = $imgs->fetchAll(PDO::FETCH_COLUMN);
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$p_id]);
        delete_photo($pdo, $prod['image']);
        foreach ($color_images as $img) {
            delete_photo($pdo, $img); // photos des couleurs
        }
        $pdo->commit();
        flash('success', '“' . $prod['title'] . '” deleted.');
    }
    redirect('manage_products.php');
}

// --- Liste --------------------------------------------------------------------
$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? '';

// Liste "S:3,M:5,…" des tailles : string_agg en PostgreSQL, GROUP_CONCAT en SQLite
$sizes_sql = db_driver() === 'pgsql'
    ? "string_agg(ps.size || ':' || ps.quantity, ',')"
    : "GROUP_CONCAT(ps.size || ':' || ps.quantity)";
$sql = "SELECT p.*, c.name AS cat_name, sc.name AS sub_cat_name, COALESCE(SUM(ps.quantity),0) AS total_stock,
               $sizes_sql AS sizes
        FROM products p
        JOIN sub_categories sc ON p.sub_category_id = sc.id
        JOIN categories c ON sc.category_id = c.id
        LEFT JOIN product_sizes ps ON p.id = ps.product_id";
$params = [];
if ($search !== '') {
    $sql .= ' WHERE LOWER(p.title) LIKE LOWER(?)';
    $params[] = "%$search%";
}
$sql .= ' GROUP BY p.id, c.name, sc.name';
if ($filter === 'out')      $sql .= ' HAVING COALESCE(SUM(ps.quantity),0) = 0';
if ($filter === 'featured') $sql .= ' HAVING p.is_featured = 1';
$sql .= ' ORDER BY p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
$dots_by_product = colors_by_product($pdo, array_column($products, 'id')); // pastilles des couleurs

admin_header('Products', 'products');
?>

<section class="card">
    <div class="toolbar">
        <nav class="chips">
            <a href="manage_products.php" class="chip <?= $filter === '' ? 'active' : '' ?>">All</a>
            <a href="?filter=featured" class="chip <?= $filter === 'featured' ? 'active' : '' ?>">Featured</a>
            <a href="?filter=out" class="chip <?= $filter === 'out' ? 'active' : '' ?>">Out of stock</a>
        </nav>
        <div class="filters">
            <form method="GET"><input type="search" name="q" value="<?= e($search) ?>" class="input input-search" placeholder="Search products…"></form>
            <a href="add_product.php" class="btn btn-primary">+ Add product</a>
        </div>
    </div>

    <?php if ($products): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Photo</th><th>Title</th><th>Category</th><th>Price</th><th>Stock per size</th><th>Featured</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><img src="<?= e(photo_url($p['image'], '../')) ?>" alt="" class="table-thumb"></td>
                        <td>
                            <strong><?= e($p['title']) ?></strong>
                            <?php $dots = $dots_by_product[(int) $p['id']] ?? []; if ($dots): ?>
                                <span class="product-colors" aria-label="<?= count($dots) ?> color<?= count($dots) === 1 ? '' : 's' ?>">
                                    <?php foreach (array_slice($dots, 0, 5) as $d): ?>
                                        <span class="swatch" style="--swatch: <?= e($d['hex']) ?>" title="<?= e($d['name']) ?>"></span>
                                    <?php endforeach; ?>
                                    <?php if (count($dots) > 5): ?><span class="more">+<?= count($dots) - 5 ?></span><?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($p['cat_name']) ?> · <?= e($p['sub_cat_name']) ?></td>
                        <td class="nowrap"><?= money($p['price']) ?></td>
                        <td>
                            <?php if ((int) $p['total_stock'] === 0): ?>
                                <span class="status status-cancelled">Out of stock</span>
                            <?php else: ?>
                                <div class="size-stock">
                                    <?php foreach (explode(',', (string) $p['sizes']) as $pair):
                                        [$sz, $q] = array_pad(explode(':', $pair), 2, 0); ?>
                                        <span class="size-tag <?= (int) $q === 0 ? 'is-zero' : ((int) $q <= 3 ? 'is-low' : '') ?>"><?= e($sz) ?> <b><?= (int) $q ?></b></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?= $p['is_featured'] ? '★' : '—' ?></td>
                        <td class="nowrap">
                            <a href="edit_product.php?id=<?= (int) $p['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                            <form method="POST" class="inline-form" data-confirm="Delete “<?= e($p['title']) ?>”? Its stock will be removed.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button class="btn btn-danger-ghost btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-sm">
            <div class="empty-icon">📦</div>
            <h3>No products found</h3>
            <a href="add_product.php" class="btn btn-primary">Add your first product</a>
        </div>
    <?php endif; ?>
</section>

<?php admin_footer(); ?>
