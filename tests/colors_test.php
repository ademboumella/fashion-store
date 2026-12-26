<?php
// Tests des couleurs (fonctions, sans page) : php tests/colors_test.php
require __DIR__ . '/_db.php';
$driver = use_test_db();
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../admin/_product_form.php'; // lecture et enregistrement du formulaire produit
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

// ---------------------------------------------------------------- formulaire produit : lignes « couleur »

/** Lit puis valide des lignes comme le formulaire de l'admin. */
function rows(array $posted, array $files = []): array
{
    return validate_color_rows(parse_color_rows($posted, $files));
}

test('rows: blank new row ignored', function () {
    eq(rows(['n1' => ['name' => '  ', 'hex' => '#000000', 'stock' => ['S' => '', 'M' => '0']]]), []);
});

test('rows: name required when stock or photo', function () {
    $msg = 'Please give each color a name (for example Black).';
    throws(fn () => rows(['n1' => ['name' => '', 'stock' => ['M' => '2']]]), $msg);
    throws(fn () => rows(['n1' => ['name' => ' ']], ['n1' => png_upload()]), $msg);
    throws(fn () => rows(['c5' => ['name' => '']]), $msg); // couleur déjà enregistrée
});

test('rows: 40 characters at most', function () {
    eq(rows(['n1' => ['name' => str_repeat('é', 40)]])[0]['name'], str_repeat('é', 40));
    throws(fn () => rows(['n1' => ['name' => str_repeat('a', 41)]]), 'Color names must be 40 characters or less.');
});

test('rows: duplicate names, any case', function () {
    throws(fn () => rows(['n1' => ['name' => 'Black'], 'n2' => ['name' => ' black ']]),
        'Two colors have the same name (“black”). Please use different names.');
    // une couleur retirée libère son nom
    eq(array_column(rows(['c5' => ['name' => 'Black', 'remove' => '1'], 'n1' => ['name' => 'Black']]), 'key'), ['c5', 'n1']);
});

test('rows: removed old row kept for deletion, removed new row dropped', function () {
    $r = rows(['c5' => ['name' => 'Black', 'remove' => '1'], 'n1' => ['name' => 'Gray', 'remove' => '1'], 'n2' => ['name' => 'Red']]);
    eq(array_column($r, 'key'), ['c5', 'n2']);
    eq([$r[0]['id'], $r[0]['remove'], $r[1]['id'], $r[1]['remove']], [5, true, 0, false]);
});

test('rows: bad keys skipped, hex and quantities cleaned', function () {
    $r = rows([
        'x1' => ['name' => 'A'], '5' => ['name' => 'B'], 'n' => ['name' => 'C'], 'c0' => ['name' => 'D'], 'n3' => 'not a row',
        'n2' => ['name' => "Dark \t  blue", 'hex' => 'red', 'stock' => ['S' => '-4', 'M' => '12', 'L' => ['x'], 'XL' => '1e9']],
        'c7' => ['name' => 'Navy', 'hex' => '#ABCDEF', 'stock' => 'oops'],
    ]);
    eq(array_column($r, 'key'), ['n2', 'c7']);
    eq([$r[0]['id'], $r[0]['name'], $r[0]['hex'], $r[0]['stock']], [0, 'Dark blue', '#000000', ['S' => 0, 'M' => 12, 'L' => 0, 'XL' => 99999]]);
    eq([$r[1]['id'], $r[1]['hex'], $r[1]['stock']], [7, '#abcdef', ['S' => 0, 'M' => 0, 'L' => 0, 'XL' => 0]]);
    throws(fn () => rows(['c8' => ['name' => ['array']]]), 'Please give each color a name (for example Black).');
});

// ---------------------------------------------------------------- enregistrer les couleurs

test('save colors: insert with photo, update, remove deletes the photo', function () use ($pdo) {
    $pid = make_product($pdo);
    save_product_colors($pdo, $pid, rows([
        'n1' => ['name' => 'Black', 'hex' => '#111111', 'stock' => ['M' => '2']],
        'n2' => ['name' => 'Gray', 'stock' => ['L' => '1']],
    ], ['n1' => png_upload()]));
    $cols = product_colors($pdo, $pid);
    eq(array_column($cols, 'name'), ['Black', 'Gray']);
    eq([$cols[0]['hex'], $cols[0]['stock']['M'], $cols[1]['image'], $cols[1]['stock']['L']], ['#111111', 2, '', 1]);
    $photo = $cols[0]['image'];
    ok($photo !== '' && qty($pdo, 'SELECT COUNT(*) FROM photos WHERE name = ?', [$photo]) === 1, 'Black photo saved');
    [$b, $g] = [$cols[0]['id'], $cols[1]['id']];

    save_product_colors($pdo, $pid, rows([
        "c$b" => ['name' => 'Black', 'remove' => '1'],
        "c$g" => ['name' => 'Grey', 'hex' => '#999999', 'stock' => ['S' => '3']],
    ]));
    $cols = product_colors($pdo, $pid);
    eq(count($cols), 1);
    eq([$cols[0]['id'], $cols[0]['name'], $cols[0]['hex'], $cols[0]['stock']], [$g, 'Grey', '#999999', ['S' => 3, 'M' => 0, 'L' => 0, 'XL' => 0]]);
    eq(qty($pdo, 'SELECT COUNT(*) FROM photos WHERE name = ?', [$photo]), 0, 'Black photo deleted');
    eq(qty($pdo, 'SELECT COUNT(*) FROM color_stock WHERE color_id = ?', [$b]), 0, 'Black stock deleted');
});

test('save colors: color of another product refused', function () use ($pdo) {
    $other = make_product($pdo);
    $oc = add_color($pdo, $other, 'Red');
    $pid = make_product($pdo);
    $mine = add_color($pdo, $pid, 'Blue');
    throws(fn () => save_product_colors($pdo, $pid, rows(["c$mine" => ['name' => 'Navy'], "c$oc" => ['name' => 'Mine']])),
        'A color was changed in the meantime. Please reload the page and try again.');
    eq(find_color($pdo, $other, $oc)['name'], 'Red', 'the other product keeps its color');
    eq(find_color($pdo, $pid, $mine)['name'], 'Blue', 'nothing saved before the check');
});

test('save colors: new photo replaces and deletes the old one', function () use ($pdo) {
    $pid = make_product($pdo);
    $old = store_photo($pdo, png_path(), 'png');
    $c = add_color($pdo, $pid, 'Black', [], '#000000', $old);
    save_product_colors($pdo, $pid, rows(["c$c" => ['name' => 'Black']]));
    eq(find_color($pdo, $pid, $c)['image'], $old, 'no new photo: the photo stays');
    save_product_colors($pdo, $pid, rows(["c$c" => ['name' => 'Black']], ["c$c" => png_upload()]));
    $new = find_color($pdo, $pid, $c)['image'];
    ok($new !== '' && $new !== $old, 'new photo name');
    eq(qty($pdo, 'SELECT COUNT(*) FROM photos WHERE name = ?', [$old]), 0, 'old photo deleted');
    eq(qty($pdo, 'SELECT COUNT(*) FROM photos WHERE name = ?', [$new]), 1, 'new photo saved');
});

test('save colors: two names can be swapped', function () use ($pdo) {
    $pid = make_product($pdo);
    $a = add_color($pdo, $pid, 'Black');
    $b = add_color($pdo, $pid, 'Gray');
    save_product_colors($pdo, $pid, rows(["c$a" => ['name' => 'Gray'], "c$b" => ['name' => 'Black']]));
    eq([find_color($pdo, $pid, $a)['name'], find_color($pdo, $pid, $b)['name']], ['Gray', 'Black']);
});

test('save_product_stock: totals from the colors, else the stock per size', function () use ($pdo) {
    $pid = make_product($pdo, ['S' => 5]);
    $stock = ['S' => 9, 'M' => 9, 'L' => 9, 'XL' => 9];
    save_product_stock($pdo, $pid, ['stock' => $stock, 'colors' => rows([
        'n1' => ['name' => 'Black', 'stock' => ['S' => '1', 'M' => '2']],
        'n2' => ['name' => 'Gray', 'stock' => ['M' => '3']],
    ])]);
    eq(sizes_of($pdo, $pid), ['S' => 1, 'M' => 5, 'L' => 0, 'XL' => 0], 'sums of the colors');
    $remove = [];
    foreach (product_colors($pdo, $pid) as $c) {
        $remove['c' . $c['id']] = ['name' => $c['name'], 'remove' => '1'];
    }
    save_product_stock($pdo, $pid, ['stock' => $stock, 'colors' => rows($remove)]);
    eq(sizes_of($pdo, $pid), $stock, 'no color left: stock per size of the form');
});

done();
