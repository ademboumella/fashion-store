<?php
require_once __DIR__ . '/_auth.php';

// --- Statistiques ---------------------------------------------------------
$total_orders = (int) $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$new_orders   = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'New'")->fetchColumn();
$revenue      = (int) $pdo->query("SELECT COALESCE(SUM(products_total),0) FROM orders WHERE status IN ('Confirmed','Shipped','Delivered')")->fetchColumn();
$out_of_stock = (int) $pdo->query(
    "SELECT COUNT(*) FROM (SELECT p.id FROM products p LEFT JOIN product_sizes ps ON ps.product_id = p.id
                           GROUP BY p.id HAVING COALESCE(SUM(ps.quantity),0) = 0) AS empty_products"
)->fetchColumn();

// Tailles presque épuisées (1 à 3 pièces) : par taille pour un produit sans couleur,
// par couleur ET taille pour un produit à couleurs (son total par taille n'est pas répété)
$low_stock = $pdo->query(
    "SELECT p.id, p.title, '' AS color, '' AS hex, ps.size, ps.quantity
     FROM product_sizes ps JOIN products p ON p.id = ps.product_id
     WHERE ps.quantity BETWEEN 1 AND 3
       AND NOT EXISTS (SELECT 1 FROM product_colors pc WHERE pc.product_id = p.id)
     UNION ALL
     SELECT p.id, p.title, pc.name AS color, pc.hex AS hex, cs.size, cs.quantity
     FROM color_stock cs JOIN product_colors pc ON pc.id = cs.color_id JOIN products p ON p.id = pc.product_id
     WHERE cs.quantity BETWEEN 1 AND 3
     ORDER BY quantity, title LIMIT 6"
)->fetchAll();

// Dernières commandes
$recent = $pdo->query(
    "SELECT o.*, (SELECT COALESCE(SUM(quantity),0) FROM order_items WHERE order_id = o.id) AS items
     FROM orders o ORDER BY o.order_date DESC, o.id DESC LIMIT 8"
)->fetchAll();

admin_header('Dashboard', 'dashboard');
?>

<div class="stats">
    <div class="stat"><span class="stat-label">Total orders</span><span class="stat-value"><?= $total_orders ?></span><span class="muted small">All time</span></div>
    <a href="orders.php?status=New" class="stat stat-link"><span class="stat-label">New orders</span><span class="stat-value text-warn"><?= $new_orders ?></span><span class="muted small">Waiting for a call →</span></a>
    <div class="stat"><span class="stat-label">Revenue</span><span class="stat-value"><?= money($revenue) ?></span><span class="muted small">Confirmed + shipped + delivered</span></div>
    <a href="manage_products.php?filter=out" class="stat stat-link"><span class="stat-label">Out of stock</span><span class="stat-value text-danger"><?= $out_of_stock ?></span><span class="muted small">Products with 0 pieces →</span></a>
</div>

<div class="admin-grid">
    <section class="card">
        <div class="card-head">
            <h2 class="card-title">Recent orders</h2>
            <a href="orders.php" class="btn btn-ghost btn-sm">See all</a>
        </div>
        <?php if ($recent): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>#</th><th>Customer</th><th>Wilaya</th><th>Items</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $o): ?>
                        <tr class="row-link" data-href="order_view.php?id=<?= (int) $o['id'] ?>">
                            <td><a href="order_view.php?id=<?= (int) $o['id'] ?>">#<?= (int) $o['id'] ?></a></td>
                            <td><strong><?= e($o['customer_name']) ?></strong><br><span class="muted small"><?= e($o['phone']) ?></span></td>
                            <td><?= e($o['wilaya']) ?> · <?= e($o['commune']) ?></td>
                            <td><?= (int) $o['items'] ?></td>
                            <td><?= money($o['total_price']) ?></td>
                            <td><span class="status <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">No orders yet. They will appear here as soon as a customer orders.</p>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h2 class="card-title">Low stock</h2>
            <a href="add_product.php" class="btn btn-primary btn-sm">+ Add product</a>
        </div>
        <?php if ($low_stock): ?>
            <ul class="low-list">
                <?php foreach ($low_stock as $l): ?>
                    <li>
                        <a href="edit_product.php?id=<?= (int) $l['id'] ?>"><?= e($l['title']) ?></a>
                        <?php if ($l['color'] !== ''): ?>
                            <span class="low-color"><span class="swatch" style="--swatch: <?= e($l['hex']) ?>"></span> <?= e($l['color']) ?></span>
                        <?php endif; ?>
                        <span class="size-tag"><?= e($l['size']) ?></span>
                        <span class="text-warn"><?= (int) $l['quantity'] ?> left</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">All sizes have enough stock 👍</p>
        <?php endif; ?>
    </section>
</div>

<?php admin_footer(); ?>
