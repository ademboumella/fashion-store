<?php
require_once 'includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('home.php');
}
csrf_check();

$product_id = (int) ($_POST['product_id'] ?? 0);
$size       = trim($_POST['size'] ?? '');
$quantity   = (int) ($_POST['quantity'] ?? 1);
$back       = 'product.php?id=' . $product_id;

if ($product_id <= 0 || !in_array($size, SIZES, true) || $quantity < 1) {
    flash('error', 'Please choose a size and a valid quantity.');
    redirect($back);
}

// Vérifier le stock réel (en comptant ce qui est déjà dans le panier)
$key       = $product_id . '_' . $size;
$in_cart   = (int) ($_SESSION['cart'][$key]['quantity'] ?? 0);
$available = stock_for($pdo, $product_id, $size);

if ($available <= 0) {
    flash('error', "Size $size is sold out.");
    redirect($back);
}
if ($in_cart + $quantity > $available) {
    $quantity = $available - $in_cart;
    if ($quantity <= 0) {
        flash('error', "You already have all the available stock of size $size in your cart.");
        redirect($back);
    }
    flash('info', "Only $available left in size $size — quantity adjusted.");
}

$_SESSION['cart'][$key] = [
    'product_id' => $product_id,
    'size'       => $size,
    'quantity'   => $in_cart + $quantity,
];

if (($_POST['go'] ?? '') === 'cart') {
    redirect('cart.php');
}
flash('success', 'Added to your cart ✓');
redirect($back);
