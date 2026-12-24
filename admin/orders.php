<?php
require_once __DIR__ . '/_auth.php';

$status = $_GET['status'] ?? '';
if ($status !== '' && !in_array($status, ORDER_STATUSES, true)) {
    $status = '';
}
$search = trim($_GET['q'] ?? '');

$sql = "SELECT o.*, (SELECT COALESCE(SUM(quantity),0) FROM order_items WHERE order_id = o.id) AS items
        FROM orders o WHERE 1 = 1";
$params = [];
if ($status !== '') {
    $sql .= ' AND o.status = ?';
    $params[] = $status;
}
if ($search !== '') {
    $sql .= ' AND (LOWER(o.customer_name) LIKE LOWER(?) OR o.phone LIKE ? OR o.id = ?)';
    array_push($params, "%$search%", "%$search%", (int) ltrim($search, '#'));
}
$sql .= ' ORDER BY o.order_date DESC, o.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Nombre de commandes par statut (pour les onglets)
$counts = $pdo->query('SELECT status, COUNT(*) AS n FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

admin_header('Orders', 'orders');
?>

<section class="card">
    <div class="toolbar">
        <nav class="chips">
            <a href="orders.php" class="chip <?= $status === '' ? 'active' : '' ?>">All <span class="chip-count"><?= array_sum($counts) ?></span></a>
            <?php foreach (ORDER_STATUSES as $s): ?>
                <a href="orders.php?status=<?= $s ?>" class="chip <?= $status === $s ? 'active' : '' ?>"><?= $s ?> <span class="chip-count"><?= (int) ($counts[$s] ?? 0) ?></span></a>
            <?php endforeach; ?>
        </nav>
        <form method="GET" class="filters">
            <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($search) ?>" class="input input-search" placeholder="Name, phone or #id">
        </form>
    </div>

    <?php if ($orders): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Date</th><th>Customer</th><th>Location</th><th>Delivery</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr class="row-link" data-href="order_view.php?id=<?= (int) $o['id'] ?>">
                        <td>#<?= (int) $o['id'] ?></td>
                        <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($o['order_date']))) ?></td>
                        <td><strong><?= e($o['customer_name']) ?></strong><br><span class="muted small"><?= e($o['phone']) ?></span></td>
                        <td><?= e($o['wilaya']) ?> · <?= e($o['commune']) ?></td>
                        <td><?= $o['shipping_type'] === 'home' ? '🏠 Home' : '🏪 Desk' ?></td>
                        <td><?= (int) $o['items'] ?></td>
                        <td class="nowrap"><?= money($o['total_price']) ?></td>
                        <td><span class="status <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
                        <td><a href="order_view.php?id=<?= (int) $o['id'] ?>" class="btn btn-ghost btn-sm">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-sm">
            <div class="empty-icon">🧾</div>
            <h3>No orders found</h3>
            <p><?= $search || $status ? 'Try another filter.' : 'Orders from the shop will appear here.' ?></p>
        </div>
    <?php endif; ?>
</section>

<?php admin_footer(); ?>
