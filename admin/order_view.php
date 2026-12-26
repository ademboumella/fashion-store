<?php
require_once __DIR__ . '/_auth.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) {
    flash('error', 'Order not found.');
    redirect('orders.php');
}
// La couleur est retrouvée par son nom (elle a pu être renommée ou supprimée depuis : son nom reste affiché)
$stmt = $pdo->prepare('SELECT oi.*, p.image, pc.hex AS color_hex, pc.image AS color_image
                       FROM order_items oi
                       LEFT JOIN products p ON p.id = oi.product_id
                       LEFT JOIN product_colors pc ON pc.product_id = oi.product_id AND pc.name = oi.chosen_color
                       WHERE oi.order_id = ?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();

admin_header('Order #' . $id, 'orders');
?>

<a href="orders.php" class="back-link">← All orders</a>

<div class="admin-grid">
    <section class="card">
        <div class="card-head">
            <h2 class="card-title">Items</h2>
            <span class="status <?= status_class($order['status']) ?>"><?= e($order['status']) ?></span>
        </div>
        <ul class="cart-list">
            <?php foreach ($items as $it): ?>
                <li class="cart-row">
                    <div class="cart-thumb">
                        <?php $img = $it['color_image'] ?: $it['image']; if ($img): ?><img src="<?= e(photo_url($img, '../')) ?>" alt=""><?php endif; ?>
                    </div>
                    <div class="cart-info">
                        <strong><?= e($it['product_title']) ?></strong>
                        <span class="muted cart-variant">
                            <?php if ($it['chosen_color'] !== ''): ?>
                                <?php if ($it['color_hex']): ?><span class="swatch" style="--swatch: <?= e($it['color_hex']) ?>"></span><?php endif; ?>
                                <?= e($it['chosen_color']) ?> ·
                            <?php endif; ?>
                            Size <span class="size-tag"><?= e($it['chosen_size']) ?></span> · <?= (int) $it['quantity'] ?> × <?= money($it['unit_price']) ?>
                        </span>
                        <?php if (!$it['product_id']): ?><span class="muted small">(product deleted)</span><?php endif; ?>
                    </div>
                    <strong class="cart-line-total"><?= money($it['unit_price'] * $it['quantity']) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="summary">
            <div class="summary-line"><span>Products</span><span><?= money($order['products_total']) ?></span></div>
            <div class="summary-line"><span>Delivery (<?= $order['shipping_type'] === 'home' ? 'home' : 'stop desk' ?>)</span><span><?= money($order['shipping_cost']) ?></span></div>
            <div class="summary-line summary-total"><span>Total</span><span><?= money($order['total_price']) ?></span></div>
        </div>
    </section>

    <section class="card">
        <h2 class="card-title">Customer</h2>
        <dl class="details">
            <dt>Name</dt><dd><?= e($order['customer_name']) ?></dd>
            <dt>Phone</dt><dd><a href="tel:<?= e($order['phone']) ?>"><?= e($order['phone']) ?></a></dd>
            <dt>Wilaya</dt><dd><?= e($order['wilaya']) ?></dd>
            <dt>Commune</dt><dd><?= e($order['commune']) ?></dd>
            <?php if ($order['address']): ?><dt>Address</dt><dd><?= e($order['address']) ?></dd><?php endif; ?>
            <dt>Date</dt><dd><?= e(date('d/m/Y H:i', strtotime($order['order_date']))) ?></dd>
        </dl>

        <h2 class="card-title">Update status</h2>
        <form action="manage_order.php" method="POST" class="status-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
            <input type="hidden" name="action" value="status">
            <select name="status" class="input">
                <?php foreach (ORDER_STATUSES as $s): ?>
                    <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary">Save</button>
        </form>
        <p class="muted small">Setting an order to <strong>Cancelled</strong> puts its pieces back in stock.</p>

        <form action="manage_order.php" method="POST" class="danger-zone" data-confirm="Delete order #<?= (int) $order['id'] ?>? This cannot be undone.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
            <input type="hidden" name="action" value="delete">
            <button class="btn btn-danger btn-sm">Delete order</button>
        </form>
    </section>
</div>

<?php admin_footer(); ?>
