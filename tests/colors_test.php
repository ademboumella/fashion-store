<?php
// Tests des couleurs (fonctions, sans page) : php tests/colors_test.php
require __DIR__ . '/_db.php';
$driver = use_test_db();
require __DIR__ . '/../includes/bootstrap.php';
echo "database: $driver\n";

// ---------------------------------------------------------------- base et petites fonctions

test('schema: color tables and order_items.chosen_color', function () use ($pdo) {
    $pid = make_product($pdo, ['M' => 1]);
    $cid = add_color($pdo, $pid, 'Black', ['M' => 2]);
    eq(qty($pdo, 'SELECT quantity FROM color_stock WHERE color_id = ? AND size = ?', [$cid, 'M']), 2);
    $oid = insert_id($pdo, "INSERT INTO orders (customer_name, phone, wilaya, commune, shipping_type) VALUES ('Test', '0555000000', '16', 'Alger', 'desk')", []);
    $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_title, chosen_size, quantity, unit_price) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$oid, $pid, 'T', 'M', 1, 1000]);
    $stmt = $pdo->prepare('SELECT chosen_color FROM order_items WHERE order_id = ?');
    $stmt->execute([$oid]);
    eq($stmt->fetchColumn(), '', 'chosen_color by default');
});

test('clean_hex', function () {
    eq(clean_hex('#A1B2C3'), '#a1b2c3');
    eq(clean_hex('a1b2c3'), '#a1b2c3');
    foreach (['red', '#abc', '#a1b2c3"><x', ''] as $bad) {
        eq(clean_hex($bad), '#000000', var_export($bad, true));
    }
});

test('clean_qty', function () {
    eq(clean_qty('-3'), 0);
    eq(clean_qty('7'), 7);
    eq(clean_qty('1e9'), 99999);
    eq(clean_qty('abc'), 0);
    eq(clean_qty(null), 0);
});

test('cart_key', function () {
    eq(cart_key(12, 0, 'M'), '12_M');
    eq(cart_key(12, 5, 'M'), '12_c5_M');
});

// ---------------------------------------------------------------- lire les couleurs et le stock

test('product_colors: every size, order and total', function () use ($pdo) {
    $pid = make_product($pdo);
    $b = add_color($pdo, $pid, 'Black', ['S' => 1, 'L' => 2], '#111111');
    $g = add_color($pdo, $pid, 'Gray', [], '#888888', 'gray.jpg');
    $cols = product_colors($pdo, $pid);
    eq(array_column($cols, 'name'), ['Black', 'Gray']);
    eq($cols[0]['id'], $b);
    eq($cols[0]['stock'], ['S' => 1, 'M' => 0, 'L' => 2, 'XL' => 0]);
    eq($cols[0]['total'], 3);
    eq([$cols[1]['id'], $cols[1]['hex'], $cols[1]['image'], $cols[1]['total']], [$g, '#888888', 'gray.jpg', 0]);
    $pdo->prepare('UPDATE product_colors SET position = 5 WHERE id = ?')->execute([$b]);
    eq(array_column(product_colors($pdo, $pid), 'name'), ['Gray', 'Black'], 'order follows position');
    eq(product_colors($pdo, make_product($pdo)), [], 'product without colors');
});

test('stock_for: plain product unchanged', function () use ($pdo) {
    $pid = make_product($pdo, ['M' => 4]);
    eq(stock_for($pdo, $pid, 'M'), 4);
    eq(stock_for($pdo, $pid, 'L'), 0);
    eq(product_has_colors($pdo, $pid), false);
});

test('stock_for: color stock; wrong product or no color gives 0', function () use ($pdo) {
    $pid = make_product($pdo, ['M' => 9]);
    $c = add_color($pdo, $pid, 'Black', ['M' => 2]);
    $other = make_product($pdo);
    $oc = add_color($pdo, $other, 'Red', ['M' => 5]);
    eq(product_has_colors($pdo, $pid), true);
    eq(stock_for($pdo, $pid, 'M', $c), 2);
    eq(stock_for($pdo, $pid, 'M', $oc), 0, 'color of another product');
    eq(stock_for($pdo, $pid, 'M'), 0, 'no color chosen');
    eq(find_color($pdo, $pid, $oc), null, 'find_color: another product');
    eq(find_color($pdo, $pid, $c), ['id' => $c, 'name' => 'Black', 'hex' => '#000000', 'image' => '']);
});

test('colors_by_product: order, products without colors absent, empty list', function () use ($pdo) {
    $a = make_product($pdo);
    $b = make_product($pdo);
    $plain = make_product($pdo);
    add_color($pdo, $a, 'Black', [], '#111111');
    add_color($pdo, $a, 'White', [], '#ffffff');
    add_color($pdo, $b, 'Red', [], '#ff0000');
    $map = colors_by_product($pdo, [$a, $b, $plain]);
    eq($map[$a], [['name' => 'Black', 'hex' => '#111111'], ['name' => 'White', 'hex' => '#ffffff']]);
    eq($map[$b], [['name' => 'Red', 'hex' => '#ff0000']]);
    ok(!isset($map[$plain]), 'a product without colors has no entry');
    eq(colors_by_product($pdo, []), []);
});

// ---------------------------------------------------------------- bouger le stock

test('sync_size_totals: totals are the sums; plain product untouched', function () use ($pdo) {
    $pid = make_product($pdo, ['S' => 7, 'M' => 7]);
    add_color($pdo, $pid, 'Black', ['S' => 1, 'M' => 2]);
    add_color($pdo, $pid, 'Gray', ['M' => 3, 'XL' => 4]);
    $pdo->prepare("DELETE FROM product_sizes WHERE product_id = ? AND size = 'XL'")->execute([$pid]); // ligne absente : recréée
    sync_size_totals($pdo, $pid);
    eq(sizes_of($pdo, $pid), ['S' => 1, 'M' => 5, 'L' => 0, 'XL' => 4]);
    $plain = make_product($pdo, ['S' => 7]);
    sync_size_totals($pdo, $plain);
    eq(sizes_of($pdo, $plain), ['S' => 7, 'M' => 0, 'L' => 0, 'XL' => 0]);
});

test('move_stock_line: color and total move together', function () use ($pdo) {
    $pid = make_product($pdo);
    $c = add_color($pdo, $pid, 'Black', ['M' => 3]);
    add_color($pdo, $pid, 'Gray', ['M' => 2]);
    sync_size_totals($pdo, $pid); // M = 5
    move_stock_line($pdo, $pid, $c, 'M', -2);
    eq([stock_for($pdo, $pid, 'M', $c), sizes_of($pdo, $pid)['M']], [1, 3]);
    move_stock_line($pdo, $pid, $c, 'M', 1);
    eq([stock_for($pdo, $pid, 'M', $c), sizes_of($pdo, $pid)['M']], [2, 4]);
    $plain = make_product($pdo, ['L' => 2]);
    move_stock_line($pdo, $plain, 0, 'L', -1);
    eq(sizes_of($pdo, $plain)['L'], 1, 'plain product');
});

test('move_stock_line: below zero throws and changes nothing', function () use ($pdo) {
    $pid = make_product($pdo);
    $c = add_color($pdo, $pid, 'Black', ['M' => 1]);
    add_color($pdo, $pid, 'Gray', ['M' => 4]);
    sync_size_totals($pdo, $pid); // M = 5, dont Black = 1
    $pdo->beginTransaction();
    $threw = false;
    try {
        move_stock_line($pdo, $pid, $c, 'M', -2);
    } catch (PDOException $e) {
        $threw = true;
    }
    $pdo->rollBack();
    ok($threw, 'a negative stock must be refused');
    eq([stock_for($pdo, $pid, 'M', $c), sizes_of($pdo, $pid)['M']], [1, 5]);
});

test('move_item_stock: the color is found by its name', function () use ($pdo) {
    $pid = make_product($pdo);
    $c = add_color($pdo, $pid, 'Black', ['M' => 1]);
    sync_size_totals($pdo, $pid);
    $item = ['product_id' => $pid, 'product_title' => 'T', 'chosen_color' => 'Black', 'chosen_size' => 'M', 'quantity' => 2];
    eq(move_item_stock($pdo, $item, 1), true);
    eq([stock_for($pdo, $pid, 'M', $c), sizes_of($pdo, $pid)['M']], [3, 3]);
    eq(move_item_stock($pdo, $item, -1), true);
    eq([stock_for($pdo, $pid, 'M', $c), sizes_of($pdo, $pid)['M']], [1, 1]);
});

test('move_item_stock: unknown color on a product with colors changes nothing', function () use ($pdo) {
    $pid = make_product($pdo);
    add_color($pdo, $pid, 'Black', ['M' => 1]);
    sync_size_totals($pdo, $pid);
    foreach (['Grey', ''] as $name) {
        $item = ['product_id' => $pid, 'product_title' => 'T', 'chosen_color' => $name, 'chosen_size' => 'M', 'quantity' => 2];
        eq(move_item_stock($pdo, $item, 1), false, "color '$name'");
    }
    eq(sizes_of($pdo, $pid)['M'], 1);
});

test('move_item_stock: product without colors moves the size total', function () use ($pdo) {
    $pid = make_product($pdo, ['L' => 1]);
    foreach (['', 'Black'] as $name) { // 'Black' : couleur supprimée depuis la commande
        $item = ['product_id' => $pid, 'product_title' => 'T', 'chosen_color' => $name, 'chosen_size' => 'L', 'quantity' => 2];
        eq(move_item_stock($pdo, $item, 1), true, "color '$name'");
    }
    eq(sizes_of($pdo, $pid)['L'], 5);
});

test('move_item_stock: deleted product changes nothing', function () use ($pdo) {
    $item = ['product_id' => null, 'product_title' => 'T', 'chosen_color' => 'Black', 'chosen_size' => 'M', 'quantity' => 2];
    eq(move_item_stock($pdo, $item, 1), true);
});

test('post_too_big', function () {
    $saved = [$_SERVER, $_POST, $_FILES];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['CONTENT_LENGTH'] = '99999999';
    $_POST = [];
    $_FILES = [];
    eq(post_too_big(), true);
    $_POST = ['csrf' => 'x'];
    eq(post_too_big(), false, 'form received');
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    eq(post_too_big(), false, 'GET');
    [$_SERVER, $_POST, $_FILES] = $saved;
});

done();
