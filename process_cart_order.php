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
if (!isset(WILAYAS[$wilaya_code]))                          $errors[] = 'Please choose your wilaya.';
if ($data['commune'] === '')                                $errors[] = 'Please choose your commune.';
if ($data['shipping_type'] === 'home' && $data['address'] === '') $errors[] = 'Please enter your address for home delivery.';

if ($errors) {
    foreach ($errors as $msg) flash('error', $msg);
    $_SESSION['checkout_old'] = $data;
    redirect('cart.php');
}

$shipping = shipping_cost($pdo, $wilaya_code, $data['shipping_type']);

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
        // La couleur doit encore exister (elle a pu être supprimée depuis l'ajout au panier)
        $color_id = (int) ($item['color_id'] ?? 0);
        $color    = null;
        if ($color_id > 0) {
            $color = find_color($pdo, (int) $product['id'], $color_id);
            if (!$color) {
                throw new RuntimeException("A color of “{$product['title']}” is no longer available. Please check your cart.");
            }
        } elseif (product_has_colors($pdo, (int) $product['id'])) {
            throw new RuntimeException("Please choose a color for “{$product['title']}”.");
        }
        $qty   = (int) $item['quantity'];
        $stock = stock_for($pdo, (int) $product['id'], $item['size'], $color_id);
        if ($qty > $stock) {
            throw new RuntimeException("Not enough stock for “{$product['title']}” (" . line_label($color['name'] ?? '', $item['size']) . ") — only $stock left.");
        }
        $products_total += (int) $product['price'] * $qty;
        $lines[] = [$product, $color, $item['size'], $qty];
    }

    $order_id = insert_id($pdo,
        'INSERT INTO orders (customer_name, phone, wilaya, commune, address, shipping_type, shipping_cost, products_total, total_price, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $data['fullname'], $data['phone'], sprintf('%02d', $wilaya_code), $data['commune'], $data['address'],
            $data['shipping_type'], $shipping, $products_total, $products_total + $shipping, 'New',
        ]
    );

    $add_item = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_title, chosen_size, chosen_color, quantity, unit_price)
                               VALUES (?, ?, ?, ?, ?, ?, ?)');

    foreach ($lines as [$product, $color, $size, $qty]) {
        $add_item->execute([$order_id, $product['id'], $product['title'], $size, $color['name'] ?? '', $qty, $product['price']]);
        // Retire les pièces de la couleur ET du total par taille ; un stock ne peut pas passer sous 0
        move_stock_line($pdo, (int) $product['id'], $color ? $color['id'] : 0, $size, -$qty);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', error_text($e));
    error_log('process_cart_order: ' . $e->getMessage());
    $_SESSION['checkout_old'] = $data;
    redirect('cart.php');
}

unset($_SESSION['cart']);
$_SESSION['last_order'] = $order_id;
redirect('order_success.php');
