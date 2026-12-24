<?php
// Enregistrer la commande : 1 ligne dans `orders` + 1 ligne par article dans `order_items`
require_once 'includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['cart'])) {
    redirect('home.php');
}
csrf_check();

$data = [
    'fullname'      => trim($_POST['fullname'] ?? ''),
    'phone'         => preg_replace('/\s+/', '', $_POST['phone'] ?? ''),
    'wilaya'        => trim($_POST['wilaya'] ?? ''),
    'commune'       => trim($_POST['commune'] ?? ''),
    'shipping_type' => ($_POST['shipping_type'] ?? '') === 'home' ? 'home' : 'desk',
    'address'       => trim($_POST['address'] ?? ''),
];

// --- Validation côté serveur -------------------------------------------
$errors = [];
if (mb_strlen($data['fullname']) < 3)                       $errors[] = 'Please enter your full name.';
if (!preg_match('/^0[5-7][0-9]{8}$/', $data['phone']))      $errors[] = 'Please enter a valid phone number (05/06/07 + 8 digits).';
$wilaya_code = (int) $data['wilaya'];
if ($wilaya_code < 1 || $wilaya_code > 58)                  $errors[] = 'Please choose your wilaya.';
if ($data['commune'] === '')                                $errors[] = 'Please choose your commune.';
if ($data['shipping_type'] === 'home' && $data['address'] === '') $errors[] = 'Please enter your address for home delivery.';

if ($errors) {
    foreach ($errors as $msg) flash('error', $msg);
    $_SESSION['checkout_old'] = $data;
    redirect('cart.php');
}

$shipping = shipping_cost($wilaya_code, $data['shipping_type']);

try {
    // Transaction : soit TOUT est enregistré, soit RIEN (pas de commande à moitié)
    $pdo->beginTransaction();

    $lines = [];
    $products_total = 0;
    $get_product = $pdo->prepare('SELECT id, title, price FROM products WHERE id = ?');

    foreach ($_SESSION['cart'] as $item) {
        $get_product->execute([$item['product_id']]);
        $product = $get_product->fetch();
        if (!$product) {
            throw new RuntimeException('A product in your cart is no longer available.');
        }
        $qty   = (int) $item['quantity'];
        $stock = stock_for($pdo, (int) $product['id'], $item['size']);
        if ($qty > $stock) {
            throw new RuntimeException("Not enough stock for “{$product['title']}” size {$item['size']} (only $stock left).");
        }
        $products_total += (int) $product['price'] * $qty;
        $lines[] = [$product, $item['size'], $qty];
    }

    $stmt = $pdo->prepare(
        'INSERT INTO orders (customer_name, phone, wilaya, commune, address, shipping_type, shipping_cost, products_total, total_price, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $data['fullname'], $data['phone'], sprintf('%02d', $wilaya_code), $data['commune'], $data['address'],
        $data['shipping_type'], $shipping, $products_total, $products_total + $shipping, 'New',
    ]);
    $order_id = (int) $pdo->lastInsertId();

    $add_item = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_title, chosen_size, quantity, unit_price) VALUES (?, ?, ?, ?, ?, ?)');
    $dec_stock = $pdo->prepare('UPDATE product_sizes SET quantity = quantity - ? WHERE product_id = ? AND size = ?');

    foreach ($lines as [$product, $size, $qty]) {
        $add_item->execute([$order_id, $product['id'], $product['title'], $size, $qty, $product['price']]);
        $dec_stock->execute([$qty, $product['id'], $size]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Something went wrong. Please try again.');
    $_SESSION['checkout_old'] = $data;
    redirect('cart.php');
}

unset($_SESSION['cart']);
$_SESSION['last_order'] = $order_id;
redirect('order_success.php');
