<?php
require_once 'includes/bootstrap.php';

$order_id = (int) ($_SESSION['last_order'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$order_id]);
$order = $stmt->fetch();
if (!$order) {
    redirect('home.php');
}
$stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();

$page_title = 'Order confirmed — ' . STORE_NAME;
require 'includes/header.php';
?>

<main class="container container-narrow">
    <ol class="steps" aria-label="Checkout steps">
        <li class="done">Cart</li>
        <li class="done">Delivery</li>
        <li class="current">Confirmation</li>
    </ol>

    <section class="card success-card">
        <div class="success-icon" aria-hidden="true">✓</div>
        <h1 class="page-title">Thank you, <?= e(explode(' ', $order['customer_name'])[0]) ?>!</h1>
        <p class="muted">Your order <strong>#<?= (int) $order['id'] ?></strong> has been received. We will call you on <strong><?= e($order['phone']) ?></strong> to confirm it.</p>

        <ul class="cart-list cart-list-compact">
            <?php foreach ($items as $it): ?>
                <li class="summary-line">
                    <span><?= e($it['product_title']) ?> · <?= $it['chosen_color'] !== '' ? e($it['chosen_color']) . ' · ' : '' ?><?= e($it['chosen_size']) ?> × <?= (int) $it['quantity'] ?></span>
                    <span><?= money($it['unit_price'] * $it['quantity']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="summary">
            <div class="summary-line"><span>Delivery (<?= $order['shipping_type'] === 'home' ? 'home' : 'stop desk' ?>)</span><span><?= (int) $order['shipping_cost'] === 0 ? 'Free' : money($order['shipping_cost']) ?></span></div>
            <div class="summary-line summary-total"><span>Total to pay</span><span><?= money($order['total_price']) ?></span></div>
        </div>

        <a href="home.php" class="btn btn-primary btn-lg">Continue shopping</a>
    </section>
</main>

<?php require 'includes/footer.php'; ?>
