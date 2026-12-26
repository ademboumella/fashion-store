<?php
// Tests du panier et de la commande avec les prix de livraison enregistrés : php tests/delivery_shop_test.php
// Vraies pages lancées par php-cgi (sans serveur) ; les commandes vont dans la base de TEST seulement (voir _db.php).
require __DIR__ . '/_db.php';
$driver = use_test_db();
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_cgi.php';
echo "database: $driver\n";

$GLOBALS['pid'] = make_product($pdo, ['M' => 99]); // 1000 DZD (make_product)

/** Nouveau client avec 1 article (taille M) dans son panier ; retourne le jeton des formulaires. */
function customer_with_cart(): string
{
    cgi_reset();
    $csrf = csrf_of(cgi('GET', 'product.php?id=' . $GLOBALS['pid'])['body']);
    $r = cgi('POST', 'add_to_cart.php', ['csrf' => $csrf, 'product_id' => $GLOBALS['pid'], 'size' => 'M', 'quantity' => 1]);
    eq($r['status'], 302, 'added to the cart');
    cgi('GET', $r['location']); // lit le message « Added to your cart »
    return $csrf;
}

/** La liste des wilayas du panier : [valeur => ['text', 'desk', 'home', 'communes', 'selected']]. */
function wilaya_options(string $html): array
{
    $out = [];
    foreach (dom($html)->query('//select[@id="wilaya"]/option') as $o) {
        $out[$o->getAttribute('value')] = [
            'text'     => trim($o->textContent),
            'desk'     => $o->getAttribute('data-desk'),
            'home'     => $o->getAttribute('data-home'),
            'communes' => json_decode($o->getAttribute('data-communes') ?: 'null', true),
            'selected' => $o->hasAttribute('selected'),
        ];
    }
    return $out;
}

/** Envoie le formulaire de livraison. La page écrit au journal l'erreur qu'elle affiche (« process_cart_order: … »). */
function order(string $csrf, array $fields): array
{
    $r = cgi_raw('POST', 'process_cart_order.php', $fields + [
        'csrf' => $csrf, 'fullname' => 'Client Test', 'phone' => '0550000000',
        'commune' => 'Test', 'shipping_type' => 'desk', 'address' => '',
    ]);
    foreach (array_filter(explode("\n", str_replace("\r", '', $r['stderr']))) as $line) {
        ok(str_starts_with($line, 'process_cart_order: '), 'PHP wrote to stderr: ' . substr($line, 0, 300));
    }
    return $r;
}

function order_count(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
}

test('cart lists the official wilayas with their prices', function () {
    customer_with_cart();
    $opts = wilaya_options(cgi('GET', 'cart.php')['body']);
    eq(count($opts), 59, 'empty choice + 58 wilayas');
    eq(array_key_first($opts), '', 'the empty choice comes first');
    eq($opts['01']['text'], '01 - Adrar', 'two-digit values');
    eq($opts['57']['text'], "57 - El M'Ghair", 'name of 57');
    eq([$opts['57']['desk'], $opts['57']['home']], ['450', '700'], "El M'Ghair prices");
    eq($opts['57']['communes'], ["El M'Ghair", 'Djamaa'], "El M'Ghair communes");
    eq($opts['53']['home'], '950', 'In Salah home');
});

test('cart shows the saved prices', function () use ($pdo) {
    save_delivery_prices($pdo, [16 => '300'], [16 => '400']);
    customer_with_cart();
    eq(wilaya_options(cgi('GET', 'cart.php')['body'])['16']['desk'], '300', 'Algiers stop desk');
});

test('order uses the saved price', function () use ($pdo) {
    $r = order(customer_with_cart(), ['wilaya' => '16']);
    eq([$r['status'], $r['location']], [302, 'order_success.php'], 'order placed');
    $o = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 1')->fetch();
    eq([$o['wilaya'], (int) $o['shipping_cost'], (int) $o['products_total'], (int) $o['total_price']],
       ['16', 300, 1000, 1300], 'the order');
});

test('free delivery', function () use ($pdo) {
    save_delivery_prices($pdo, [31 => '450'], [31 => '0']);
    $r = order(customer_with_cart(), ['wilaya' => '31', 'shipping_type' => 'home', 'address' => '12 rue Test']);
    eq([$r['status'], $r['location']], [302, 'order_success.php'], 'order placed');
    $o = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 1')->fetch();
    eq([$o['wilaya'], $o['shipping_type'], (int) $o['shipping_cost'], (int) $o['total_price']], ['31', 'home', 0, 1000], 'the order');
    $spans = dom(cgi('GET', 'order_success.php')['body'])->query('//div[contains(@class,"summary-line")]/span');
    eq([trim($spans->item(0)->textContent), trim($spans->item(1)->textContent)], ['Delivery (home)', 'Free'], 'thank-you page');
});

test('unknown wilaya refused', function () use ($pdo) {
    $before = order_count($pdo);
    $r = order(customer_with_cart(), ['wilaya' => '59']);
    eq([$r['status'], $r['location']], [302, 'cart.php'], 'back to the cart');
    eq(toasts(cgi('GET', 'cart.php')['body']), ['error: Please choose your wilaya.'], 'message');
    eq(order_count($pdo), $before, 'no order');
});

test('error keeps the wilaya', function () {
    $r = order(customer_with_cart(), ['fullname' => '', 'wilaya' => '57', 'commune' => 'Djamaa']);
    eq([$r['status'], $r['location']], [302, 'cart.php'], 'back to the cart');
    $html = cgi('GET', 'cart.php')['body'];
    eq(array_keys(array_filter(wilaya_options($html), fn ($o) => $o['selected'])), [57], 'only 57 is selected');
    eq(dom($html)->query('//select[@id="commune"]')->item(0)->getAttribute('data-old'), 'Djamaa', 'commune kept for the page script');
});

done();
