<?php
// Tests de la liste des wilayas et des prix de livraison : php tests/delivery_test.php
// Base SQLite neuve et temporaire (voir _db.php).
require __DIR__ . '/_db.php';
$driver = use_test_db();
require __DIR__ . '/../includes/bootstrap.php';
echo "database: $driver\n";

/** Les prix d'avant la page « Delivery », avec les ANCIENS numéros du site (copie de l'ancien shipping_cost). */
function old_rule(int $wilaya): array
{
    if ($wilaya === 16) return ['desk' => 250, 'home' => 400];
    if (in_array($wilaya, [9, 15, 35, 42], true)) return ['desk' => 350, 'home' => 500];
    if (in_array($wilaya, [11, 33, 37, 45, 47, 52, 53, 56, 57, 58], true)) return ['desk' => 700, 'home' => 950];
    return ['desk' => 450, 'home' => 700];
}

/** Ce que la page envoie (les prix actuels, en texte), avec des changements : ['home' => [16 => '0']]. */
function form_values(PDO $pdo, array $changes = []): array
{
    $desk = $home = [];
    foreach (delivery_prices($pdo) as $code => $p) {
        $desk[$code] = (string) $p['desk'];
        $home[$code] = (string) $p['home'];
    }
    foreach ($changes['desk'] ?? [] as $code => $v) $desk[$code] = $v;
    foreach ($changes['home'] ?? [] as $code => $v) $home[$code] = $v;
    return [$desk, $home];
}

test('58 wilayas with official numbers', function () {
    eq(array_keys(WILAYAS), range(1, 58), 'numbers');
    $names = [49 => 'Timimoun', 50 => 'Bordj Badji Mokhtar', 51 => 'Ouled Djellal', 52 => 'Béni Abbès', 53 => 'In Salah',
              54 => 'In Guezzam', 55 => 'Touggourt', 56 => 'Djanet', 57 => "El M'Ghair", 58 => 'El Meniaa',
              1 => 'Adrar', 16 => 'Algiers', 31 => 'Oran', 48 => 'Relizane'];
    foreach ($names as $code => $name) {
        eq(WILAYAS[$code]['name'], $name, "name of $code");
    }
});

test('communes followed their wilaya', function () {
    foreach (WILAYAS as $code => $w) {
        ok(is_array($w['communes']) && $w['communes'] !== [], "wilaya $code has communes");
        foreach ($w['communes'] as $c) {
            ok(is_string($c) && trim($c) !== '', "a commune of $code has a name");
        }
    }
    eq(WILAYAS[53]['communes'], ['In Salah', 'Foggaret Ezzaouia'], 'In Salah');
    eq(WILAYAS[57]['communes'], ["El M'Ghair", 'Djamaa'], "El M'Ghair");
    eq(WILAYAS[49]['communes'], ['Timimoun', 'Aougrout'], 'Timimoun');
    eq(WILAYAS[50]['communes'], ['Bordj Badji Mokhtar'], 'Bordj Badji Mokhtar');
});

test('labels', function () {
    eq(wilaya_label(5), '05 - Batna');
    eq(wilaya_label(57), "57 - El M'Ghair");
});

test('same place, same price as before', function () {
    $old = [49 => 54, 50 => 52, 52 => 53, 53 => 57, 54 => 58, 57 => 49, 58 => 50]; // numéro officiel => ancien numéro du site
    foreach (array_keys(WILAYAS) as $n) {
        eq(default_delivery_price($n), old_rule($old[$n] ?? $n), 'price of ' . wilaya_label($n));
    }
});

test('empty table gives the defaults', function () use ($pdo) {
    $prices = delivery_prices($pdo);
    eq(array_keys($prices), range(1, 58), 'every wilaya');
    foreach ($prices as $n => $p) {
        eq($p, default_delivery_price($n), "price of $n");
    }
    eq(shipping_cost($pdo, 16, 'desk'), 250, 'Alger stop desk');
    eq(shipping_cost($pdo, 16, 'home'), 400, 'Alger home');
});

test('save changes only what changed', function () use ($pdo) {
    [$desk, $home] = form_values($pdo, ['desk' => [16 => '300'], 'home' => [31 => '0']]);
    eq(save_delivery_prices($pdo, $desk, $home), 2, 'wilayas changed');
    $prices = delivery_prices($pdo);
    eq($prices[16], ['desk' => 300, 'home' => 400], 'Alger');
    eq($prices[31], ['desk' => 450, 'home' => 0], 'Oran');
    eq(shipping_cost($pdo, 31, 'home'), 0, 'Oran home delivery is free');
    eq(save_delivery_prices($pdo, $desk, $home), 0, 'same values again');
});

test('bad price saves nothing', function () use ($pdo) {
    $before = delivery_prices($pdo);
    foreach (['', 'abc', '-5', '12.5', '100000', ['450']] as $bad) {
        [$desk, $home] = form_values($pdo, ['desk' => [9 => '999'], 'home' => [16 => $bad]]);
        throws(fn () => save_delivery_prices($pdo, $desk, $home), '16 - Algiers: the home delivery price must be a whole number from 0 to 99999.');
    }
    [$desk, $home] = form_values($pdo, ['desk' => [16 => 'abc']]);
    $e = null;
    try {
        save_delivery_prices($pdo, $desk, $home);
    } catch (Throwable $t) {
        $e = $t;
    }
    ok($e instanceof RuntimeException && !($e instanceof PDOException), 'a message the admin can read (RuntimeException)');
    eq($e->getMessage(), '16 - Algiers: the stop desk price must be a whole number from 0 to 99999.', 'stop desk message');
    eq(delivery_prices($pdo), $before, 'prices unchanged');
    eq(delivery_prices($pdo)[9]['desk'], 350, 'Blida stop desk');
});

test('missing wilaya keeps its price', function () use ($pdo) {
    $before = delivery_prices($pdo);
    eq(save_delivery_prices($pdo, [5 => ' 500 '], [5 => '99999']), 1, 'wilayas changed');
    $after = delivery_prices($pdo);
    eq($after[5], ['desk' => 500, 'home' => 99999], 'Batna');
    unset($before[5], $after[5]);
    eq($after, $before, 'the other wilayas');
});

test('unknown wilaya', function () use ($pdo) {
    throws(fn () => shipping_cost($pdo, 59, 'desk'), 'Unknown wilaya: 59.');
});

done();
