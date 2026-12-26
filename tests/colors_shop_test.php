<?php
// Tests de la boutique avec couleurs : vraies pages lancées par php-cgi (sans serveur) : php tests/colors_shop_test.php
// Les commandes passées ici vont dans la base de TEST seulement (voir _db.php).
require __DIR__ . '/_db.php';
$driver = use_test_db();
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_cgi.php';
echo "database: $driver\n";

$GLOBALS['csrf'] = '';

/**
 * Produit à couleurs : [nom => ['stock' => ['M' => 2], 'image' => '', 'hex' => '#…']], dans l'ordre.
 * Les totaux par taille sont recalculés. Retourne [id du produit, [nom => id de la couleur]].
 */
function colored(PDO $pdo, array $colors): array
{
    $pid = make_product($pdo);
    $ids = [];
    foreach ($colors as $name => $c) {
        $ids[$name] = add_color($pdo, $pid, $name, $c['stock'] ?? [], $c['hex'] ?? '#000000', $c['image'] ?? '');
    }
    sync_size_totals($pdo, $pid);
    return [$pid, $ids];
}

/** Nouveau client : autre « navigateur », panier vide ; garde le jeton des formulaires. */
function new_customer(PDO $pdo): void
{
    static $page = 0;
    if ($page === 0) {
        $page = make_product($pdo, ['M' => 99]);
    }
    cgi_reset();
    $GLOBALS['csrf'] = csrf_of(cgi('GET', "product.php?id=$page")['body']);
}

/** « Add to cart » : suit la redirection ; retourne [adresse, messages affichés]. */
function add(array $fields): array
{
    $r = cgi('POST', 'add_to_cart.php', $fields + ['csrf' => $GLOBALS['csrf'], 'quantity' => 1]);
    eq($r['status'], 302, 'add_to_cart redirects');
    return [$r['location'], toasts(cgi('GET', $r['location'])['body'])];
}

/** Le panier comme la page le montre : ['lines' => [clé => quantité], 'toasts' => […], 'x' => DOMXPath]. */
function cart(): array
{
    $page  = cgi('GET', 'cart.php');
    $x     = dom($page['body']);
    $lines = [];
    foreach ($x->query('//li[contains(@class,"cart-row")]') as $li) {
        $key = $x->query('.//input[@name="key"]', $li)->item(0)->getAttribute('value');
        $lines[$key] = (int) $x->query('.//input[@name="quantity"]', $li)->item(0)->getAttribute('value');
    }
    return ['lines' => $lines, 'toasts' => toasts($page['body']), 'x' => $x];
}

/** Envoie le formulaire de livraison (client de test). La page écrit au journal l'erreur qu'elle affiche. */
function place_order(): array
{
    $r = cgi_raw('POST', 'process_cart_order.php', [
        'csrf' => $GLOBALS['csrf'], 'fullname' => 'Client Test', 'phone' => '0550000000',
        'wilaya' => '16', 'commune' => 'Test', 'shipping_type' => 'desk', 'address' => '',
    ]);
    foreach (array_filter(explode("\n", str_replace("\r", '', $r['stderr']))) as $line) {
        if (!str_starts_with($line, 'process_cart_order: ')) {
            throw new Exception('PHP wrote to stderr: ' . substr($line, 0, 400));
        }
    }
    return $r;
}

function title_of(PDO $pdo, int $pid): string
{
    $stmt = $pdo->prepare('SELECT title FROM products WHERE id = ?');
    $stmt->execute([$pid]);
    return (string) $stmt->fetchColumn();
}

function category_of(PDO $pdo, int $pid): string
{
    $stmt = $pdo->prepare('SELECT c.name FROM products p JOIN sub_categories sc ON sc.id = p.sub_category_id
                           JOIN categories c ON c.id = sc.category_id WHERE p.id = ?');
    $stmt->execute([$pid]);
    return (string) $stmt->fetchColumn();
}

/** Lignes de commande d'un produit : [[couleur, taille, quantité], …] */
function ordered(PDO $pdo, int $pid): array
{
    $stmt = $pdo->prepare('SELECT chosen_color, chosen_size, quantity FROM order_items WHERE product_id = ? ORDER BY id');
    $stmt->execute([$pid]);
    return array_map(fn ($r) => [$r[0], $r[1], (int) $r[2]], $stmt->fetchAll(PDO::FETCH_NUM));
}

$has = fn (array $attrs, string $name): bool => array_key_exists($name, $attrs);

// ---------------------------------------------------------------- page produit

test('product page: colors listed, first color in stock chosen with its photo', function () use ($pdo, $has) {
    $photo = store_photo($pdo, png_path(), 'png');
    [$pid, $ids] = colored($pdo, [
        'Black' => [],                                          // épuisée
        'Gray'  => ['stock' => ['M' => 2], 'image' => $photo, 'hex' => '#888888'],
        'Red'   => ['stock' => ['L' => 1], 'hex' => '#c62828'],
    ]);
    new_customer($pdo);
    $x = dom(cgi('GET', "product.php?id=$pid")['body']);
    $c = inputs($x, 'color_id');
    eq(array_column($c, 'data-name'), ['Black', 'Gray', 'Red']);
    eq(array_column($c, 'value'), [(string) $ids['Black'], (string) $ids['Gray'], (string) $ids['Red']]);
    eq(array_map(fn ($r) => $has($r, 'checked'), $c), [false, true, false], 'Gray chosen');
    eq(json_decode($c[2]['data-stock'], true), ['S' => 0, 'M' => 0, 'L' => 1, 'XL' => 0]);
    eq([$c[1]['data-image'], $c[2]['data-image']], [photo_url($photo), photo_url('test.jpg')], 'own photo, else the product photo');
    eq($x->query('//div[contains(@class,"detail-media")]/img')->item(0)->getAttribute('src'), photo_url($photo), 'Gray photo shown');
    eq(trim($x->query('//*[@id="color-hint"]')->item(0)->textContent), '— Gray');
    $s = inputs($x, 'size');
    eq(array_column($s, 'value'), ['S', 'M', 'L', 'XL']);
    eq(array_column($s, 'data-stock'), ['0', '2', '0', '0'], 'sizes of Gray');
    eq(array_map(fn ($r) => $has($r, 'disabled'), $s), [true, false, true, true]);
});

test('product page: sold-out color disabled', function () use ($pdo, $has) {
    [$pid, $ids] = colored($pdo, ['Black' => [], 'Gray' => ['stock' => ['S' => 1]]]);
    new_customer($pdo);
    $x = dom(cgi('GET', "product.php?id=$pid")['body']);
    $c = inputs($x, 'color_id');
    eq([$has($c[0], 'disabled'), $has($c[1], 'disabled')], [true, false], 'only Black disabled');
    ok(str_contains($x->query('//label[@for="color-' . $ids['Black'] . '"]')->item(0)->textContent, 'Sold out'), 'Black says sold out');
    // toutes les couleurs épuisées : le produit est épuisé
    [$pid2] = colored($pdo, ['Black' => [], 'Gray' => []]);
    $html = cgi('GET', "product.php?id=$pid2")['body'];
    ok(str_contains($html, 'This product is sold out for now.') && !str_contains($html, 'id="buy-form"'), 'sold-out notice');
});

test('plain product page unchanged', function () use ($pdo, $has) {
    $pid = make_product($pdo, ['S' => 0, 'M' => 2, 'L' => 5, 'XL' => 1]);
    new_customer($pdo);
    $x = dom(cgi('GET', "product.php?id=$pid")['body']);
    eq(inputs($x, 'color_id'), [], 'no color choice');
    $s = inputs($x, 'size');
    eq(array_column($s, 'value'), ['S', 'M', 'L', 'XL']);
    eq(array_column($s, 'data-stock'), ['0', '2', '5', '1']);
    eq(array_map(fn ($r) => $has($r, 'disabled'), $s), [true, false, false, false]);
    $small = [];
    foreach ($x->query('//label[contains(@class,"size-option")]/small') as $n) {
        $small[] = trim($n->textContent);
    }
    eq($small, ['Out', '2 left', 'In stock', '1 left']);
    eq($x->query('//div[contains(@class,"detail-media")]/img')->item(0)->getAttribute('src'), photo_url('test.jpg'));
});

// ---------------------------------------------------------------- panier

test('add to cart needs a color', function () use ($pdo) {
    [$pid, $ids] = colored($pdo, ['Black' => ['stock' => ['M' => 3]]]);
    [, $other] = colored($pdo, ['Red' => ['stock' => ['M' => 3]]]);
    new_customer($pdo);
    eq(add(['product_id' => $pid, 'size' => 'M']), ["product.php?id=$pid", ['error: Please choose a color.']]);
    eq(add(['product_id' => $pid, 'color_id' => $other['Red'], 'size' => 'M']), ["product.php?id=$pid", ['error: Please choose a color.']],
        'color of another product');
    eq(cart()['lines'], []);
    // produit sans couleur : une couleur envoyée est ignorée
    $plain = make_product($pdo, ['M' => 3]);
    eq(add(['product_id' => $plain, 'color_id' => $ids['Black'], 'size' => 'M'])[1], ['success: Added to your cart ✓']);
    eq(cart()['lines'], ["{$plain}_M" => 1]);
});

test('add to cart caps at the color stock', function () use ($pdo) {
    [$pid, $ids] = colored($pdo, ['Black' => ['stock' => ['M' => 2]], 'Gray' => ['stock' => ['M' => 5]]]);
    $b = $ids['Black'];
    new_customer($pdo);
    eq(add(['product_id' => $pid, 'color_id' => $b, 'size' => 'M', 'quantity' => 5])[1],
        ['info: Only 2 left in Black, size M — quantity adjusted.', 'success: Added to your cart ✓']);
    eq(add(['product_id' => $pid, 'color_id' => $b, 'size' => 'M'])[1],
        ['error: You already have all the available stock of Black, size M in your cart.']);
    eq(add(['product_id' => $pid, 'color_id' => $b, 'size' => 'S'])[1], ['error: Black, size S is sold out.']);
    eq(cart()['lines'], [cart_key($pid, $b, 'M') => 2]);
    // produit sans couleur : les mêmes messages qu'avant
    $plain = make_product($pdo, ['M' => 1]);
    eq(add(['product_id' => $plain, 'size' => 'M', 'quantity' => 3])[1],
        ['info: Only 1 left in size M — quantity adjusted.', 'success: Added to your cart ✓']);
    eq(add(['product_id' => $plain, 'size' => 'M'])[1], ['error: You already have all the available stock of size M in your cart.']);
    eq(add(['product_id' => $plain, 'size' => 'S'])[1], ['error: Size S is sold out.']);
});

test('two colors of one product are two cart lines', function () use ($pdo) {
    $photo = store_photo($pdo, png_path(), 'png');
    [$pid, $ids] = colored($pdo, ['Black' => ['stock' => ['M' => 2]], 'Gray' => ['stock' => ['M' => 2], 'image' => $photo]]);
    [$kb, $kg] = [cart_key($pid, $ids['Black'], 'M'), cart_key($pid, $ids['Gray'], 'M')];
    new_customer($pdo);
    add(['product_id' => $pid, 'color_id' => $ids['Black'], 'size' => 'M']);
    add(['product_id' => $pid, 'color_id' => $ids['Gray'], 'size' => 'M', 'quantity' => 2]);
    $c = cart();
    eq($c['lines'], [$kb => 1, $kg => 2]);
    $rows = $c['x']->query('//li[contains(@class,"cart-row")]');
    ok(str_contains($rows->item(0)->textContent, 'Black') && str_contains($rows->item(1)->textContent, 'Gray'), 'color names shown');
    eq($c['x']->query('.//img', $rows->item(1))->item(0)->getAttribute('src'), photo_url($photo), 'Gray line shows the Gray photo');
    // la quantité d'une ligne suit le stock de SA couleur
    cgi('POST', 'cart_update.php', ['csrf' => $GLOBALS['csrf'], 'key' => $kg, 'quantity' => 9]);
    $c = cart();
    eq([$c['lines'], $c['toasts']], [[$kb => 1, $kg => 2], ['info: Only 2 left — quantity adjusted.']]);
});

// ---------------------------------------------------------------- commande

test('order saves the color and takes stock from it', function () use ($pdo) {
    [$pid, $ids] = colored($pdo, ['Black' => ['stock' => ['M' => 2]], 'Gray' => ['stock' => ['M' => 3, 'L' => 1]]]);
    new_customer($pdo);
    add(['product_id' => $pid, 'color_id' => $ids['Black'], 'size' => 'M', 'quantity' => 2]);
    add(['product_id' => $pid, 'color_id' => $ids['Gray'], 'size' => 'M']);
    $r = place_order();
    eq([$r['status'], $r['location'], $r['stderr']], [302, 'order_success.php', '']);
    eq(ordered($pdo, $pid), [['Black', 'M', 2], ['Gray', 'M', 1]]);
    $cols = product_colors($pdo, $pid);
    eq([$cols[0]['stock']['M'], $cols[1]['stock']['M'], $cols[1]['stock']['L']], [0, 2, 1], 'color stock taken');
    eq(sizes_of($pdo, $pid), ['S' => 0, 'M' => 2, 'L' => 1, 'XL' => 0], 'totals follow');
    eq(cart()['lines'], [], 'cart emptied');
});

test('order refused when the stock dropped meanwhile', function () use ($pdo) {
    [$pid, $ids] = colored($pdo, ['Black' => ['stock' => ['M' => 2]]]);
    $plain = make_product($pdo, ['L' => 2]);
    new_customer($pdo);
    add(['product_id' => $pid, 'color_id' => $ids['Black'], 'size' => 'M', 'quantity' => 2]);
    move_stock_line($pdo, $pid, $ids['Black'], 'M', -1); // un autre client en a pris une
    eq(place_order()['location'], 'cart.php');
    eq(cart()['toasts'], ['error: Not enough stock for “' . title_of($pdo, $pid) . '” (Black, size M) — only 1 left.']);
    eq(product_colors($pdo, $pid)[0]['stock']['M'], 1, 'nothing taken');

    new_customer($pdo);
    add(['product_id' => $plain, 'size' => 'L', 'quantity' => 2]);
    move_stock_line($pdo, $plain, 0, 'L', -1);
    eq(place_order()['location'], 'cart.php');
    eq(cart()['toasts'], ['error: Not enough stock for “' . title_of($pdo, $plain) . '” (size L) — only 1 left.']);
});

test('order success shows the color', function () use ($pdo) {
    [$pid, $ids] = colored($pdo, ['Navy' => ['stock' => ['L' => 2]]]);
    $plain = make_product($pdo, ['S' => 1]);
    new_customer($pdo);
    add(['product_id' => $pid, 'color_id' => $ids['Navy'], 'size' => 'L', 'quantity' => 2]);
    add(['product_id' => $plain, 'size' => 'S']);
    eq(place_order()['location'], 'order_success.php');
    $list = dom(cgi('GET', 'order_success.php')['body'])->query('//ul[contains(@class,"cart-list")]')->item(0);
    $text = preg_replace('/\s+/u', ' ', $list->textContent);
    ok(str_contains($text, title_of($pdo, $pid) . ' · Navy · L × 2'), "color shown in: $text");
    ok(str_contains($text, title_of($pdo, $plain) . ' · S × 1'), 'plain product as before');
});

// ---------------------------------------------------------------- paniers d'avant (articles sans color_id)

test('old cart item: plain product still orders', function () use ($pdo) {
    $pid = make_product($pdo, ['M' => 3]);
    new_customer($pdo);
    cgi_session_write(['csrf' => $GLOBALS['csrf'], 'cart' => ["{$pid}_M" => ['product_id' => $pid, 'size' => 'M', 'quantity' => 1]]]);
    $c = cart();
    eq([$c['lines'], $c['toasts']], [["{$pid}_M" => 1], []]);
    eq(place_order()['location'], 'order_success.php');
    eq(ordered($pdo, $pid), [['', 'M', 1]]);
    eq(sizes_of($pdo, $pid)['M'], 2);
});

test('old cart item: product that got colors is removed with a message', function () use ($pdo) {
    [$pid] = colored($pdo, ['Black' => ['stock' => ['M' => 3]]]);
    $title = title_of($pdo, $pid);
    $moved = "info: “{$title}” now comes in several colors. Please choose one and add it again.";
    new_customer($pdo);
    $old = ['csrf' => $GLOBALS['csrf'], 'cart' => ["{$pid}_M" => ['product_id' => $pid, 'size' => 'M', 'quantity' => 1]]];
    cgi_session_write($old);
    $c = cart();
    eq([$c['lines'], $c['toasts']], [[], [$moved]]);
    // commande envoyée sans repasser par le panier : refusée, rien n'est pris
    cgi_session_write($old);
    eq(place_order()['location'], 'cart.php');
    eq(cart()['toasts'], ["error: Please choose a color for “{$title}”.", $moved]);
    eq([ordered($pdo, $pid), sizes_of($pdo, $pid)['M']], [[], 3]);
});

test('deleted color is removed from the cart', function () use ($pdo) {
    [$pid, $ids] = colored($pdo, ['Black' => ['stock' => ['M' => 2]], 'Gray' => ['stock' => ['M' => 2]]]);
    $title = title_of($pdo, $pid);
    $gone = "error: “{$title}”: this color is no longer available, so it was removed from your cart.";
    new_customer($pdo);
    add(['product_id' => $pid, 'color_id' => $ids['Black'], 'size' => 'M']);
    add(['product_id' => $pid, 'color_id' => $ids['Gray'], 'size' => 'M']);
    $pdo->prepare('DELETE FROM product_colors WHERE id = ?')->execute([$ids['Black']]);
    sync_size_totals($pdo, $pid);
    $c = cart();
    eq([$c['lines'], $c['toasts']], [[cart_key($pid, $ids['Gray'], 'M') => 1], [$gone]]);
    // supprimée entre le panier et la commande : commande refusée
    $pdo->prepare('DELETE FROM product_colors WHERE id = ?')->execute([$ids['Gray']]);
    eq(place_order()['location'], 'cart.php');
    eq(cart()['toasts'], ["error: A color of “{$title}” is no longer available. Please check your cart.", $gone]);
    eq(ordered($pdo, $pid), []);
});

// ---------------------------------------------------------------- liste des produits

test('home shows color dots, 5 at most then +N', function () use ($pdo) {
    $seven = [];
    foreach (['Black', 'White', 'Gray', 'Navy', 'Red', 'Pink', 'Olive'] as $i => $name) {
        $seven[$name] = ['stock' => ['M' => 1], 'hex' => sprintf('#%02x0000', $i * 30)];
    }
    [$many] = colored($pdo, $seven);
    [$two]  = colored($pdo, ['Black' => ['stock' => ['M' => 1]], 'Gray' => []]);
    $plain  = make_product($pdo, ['M' => 1]);
    foreach ([[$many, 5, '+2'], [$two, 2, null], [$plain, 0, null]] as [$pid, $dots, $more]) {
        $x = dom(cgi('GET', 'home.php?category=' . rawurlencode(cat_slug(category_of($pdo, $pid))))['body']);
        $card = $x->query('//a[@href="product.php?id=' . $pid . '"]')->item(0);
        ok($card !== null, "card of product $pid");
        eq($x->query('.//*[contains(@class,"product-colors")]//*[contains(@class,"swatch")]', $card)->length, $dots, 'dots');
        $m = $x->query('.//*[contains(@class,"product-colors")]//*[contains(@class,"more")]', $card)->item(0);
        eq($m ? trim($m->textContent) : null, $more, 'more');
    }
});

done();
