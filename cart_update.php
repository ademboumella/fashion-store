<?php
// Modifier la quantité d'un article du panier, ou le retirer
require_once 'includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}
csrf_check();

$key = $_POST['key'] ?? '';
if (!isset($_SESSION['cart'][$key])) {
    redirect('cart.php');
}

if (!empty($_POST['remove'])) {
    unset($_SESSION['cart'][$key]);
    flash('info', 'Item removed from your cart.');
    redirect('cart.php');
}

$item  = $_SESSION['cart'][$key];
$qty   = max(1, (int) ($_POST['quantity'] ?? 1));
$stock = stock_for($pdo, (int) $item['product_id'], $item['size'], (int) ($item['color_id'] ?? 0));

if ($stock <= 0) {
    unset($_SESSION['cart'][$key]);
    flash('error', 'Sorry, this size just sold out and was removed from your cart.');
} elseif ($qty > $stock) {
    $_SESSION['cart'][$key]['quantity'] = $stock;
    flash('info', "Only $stock left — quantity adjusted.");
} else {
    $_SESSION['cart'][$key]['quantity'] = $qty;
}
redirect('cart.php');
