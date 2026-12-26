<?php
// Tests de la page admin « Delivery » : vraies pages lancées par php-cgi (sans serveur) : php tests/delivery_admin_test.php
require __DIR__ . '/_db.php';
putenv('ADMIN_USER=testadmin');   // compte de la base de test seulement
putenv('ADMIN_PASS=TestPass2026');
$driver = use_test_db();
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_cgi.php';
echo "database: $driver\n";

/** La page « Delivery » : [DOMXPath, html]. */
function delivery_page(): array
{
    $r = cgi('GET', 'admin/delivery.php');
    eq($r['status'], 200, 'delivery page');
    return [dom($r['body']), $r['body']];
}

/** Valeur du champ $name (ex. 'desk[16]') ; il doit y en avoir un seul. */
function field(DOMXPath $x, string $name): string
{
    $found = inputs($x, $name);
    eq(count($found), 1, "fields named $name");
    return $found[0]['value'] ?? '';
}

/** Tous les champs du formulaire de la page, avec des changements : ['desk[16]' => '300']. */
function form_of(string $html, array $changes = []): array
{
    $fields = [];
    foreach (dom($html)->query('//form[@id="delivery-form"]//input[@name]') as $input) {
        $fields[$input->getAttribute('name')] = $input->getAttribute('value');
    }
    ok(count($fields) === 117, 'the form has the token and 2 prices per wilaya');
    return array_merge($fields, $changes);
}

/** La page a seulement écrit au journal ses propres lignes (« delivery: … »), aucun avertissement PHP. */
function only_logged(array $r, string $prefix): void
{
    foreach (array_filter(explode("\n", str_replace("\r", '', $r['stderr']))) as $line) {
        ok(str_starts_with($line, $prefix), 'PHP wrote to stderr: ' . substr($line, 0, 300));
    }
}

test('guest is sent to login', function () use ($pdo) {
    cgi_reset();
    $r = cgi('GET', 'admin/delivery.php');
    eq([$r['status'], $r['location']], [302, 'login.php'], 'page');
    $r = cgi('POST', 'admin/delivery.php', ['desk' => [16 => '1'], 'home' => [16 => '1']]);
    eq([$r['status'], $r['location']], [302, 'login.php'], 'save');
    eq(delivery_prices($pdo)[16], ['desk' => 250, 'home' => 400], 'nothing saved');
});

admin_login();

test('page lists every wilaya with its price', function () {
    [$x] = delivery_page();
    eq($x->query('//input[starts-with(@name,"desk[")]')->length, 58, 'stop desk fields');
    eq($x->query('//input[starts-with(@name,"home[")]')->length, 58, 'home fields');
    eq(field($x, 'desk[16]'), '250', 'Algiers stop desk');
    eq(field($x, 'home[16]'), '400', 'Algiers home');
    eq(field($x, 'home[53]'), '950', 'In Salah home');
    $f = inputs($x, 'desk[16]')[0];
    eq([$f['type'] ?? '', $f['min'] ?? '', $f['max'] ?? '', $f['step'] ?? '', isset($f['required'])],
       ['number', '0', '99999', '1', true], 'what the browser checks');
    $names = [];
    foreach ($x->query('//*[contains(@class,"delivery-name")]') as $n) {
        $names[] = trim($n->textContent);
    }
    eq(count($names), 58, 'one name per wilaya');
    eq([$names[15], $names[56]], ['16 - Algiers', "57 - El M'Ghair"], 'names');
    eq($x->query('//nav[contains(@class,"admin-nav")]//a[@href="delivery.php" and contains(@class,"active")]')->length, 1,
       'Delivery is the active menu link');
});

test('save shows the new prices', function () use ($pdo) {
    [, $html] = delivery_page();
    $r = cgi('POST', 'admin/delivery.php', form_of($html, ['desk[16]' => '300', 'home[57]' => '0']));
    eq([$r['status'], $r['location']], [302, 'delivery.php'], 'back to the page');
    [$x, $html] = delivery_page();
    eq(toasts($html), ['success: Delivery prices saved: 2 wilayas changed.'], 'message');
    eq(field($x, 'desk[16]'), '300', 'Algiers stop desk');
    eq(field($x, 'home[57]'), '0', "El M'Ghair home");
    eq(delivery_prices($pdo)[57], ['desk' => 450, 'home' => 0], 'in the database');
    cgi('POST', 'admin/delivery.php', form_of($html));
    eq(toasts(delivery_page()[1]), ['success: No price changed.'], 'same prices again');
});

test('bad value shows an error', function () use ($pdo) {
    $before = delivery_prices($pdo);
    [, $html] = delivery_page();
    $r = cgi_raw('POST', 'admin/delivery.php', form_of($html, ['desk[16]' => 'abc', 'home[9]' => '1']));
    eq([$r['status'], $r['location']], [302, 'delivery.php'], 'back to the page');
    only_logged($r, 'delivery: ');
    eq(toasts(delivery_page()[1]), ['error: 16 - Algiers: the stop desk price must be a whole number from 0 to 99999.'], 'message');
    eq(delivery_prices($pdo), $before, 'nothing saved');
});

test('no token, no change', function () use ($pdo) {
    $before = delivery_prices($pdo);
    [, $html] = delivery_page();
    $fields = form_of($html, ['desk[16]' => '123']);
    unset($fields['csrf']);
    eq(cgi_raw('POST', 'admin/delivery.php', $fields)['status'], 400, 'refused');
    eq(delivery_prices($pdo), $before, 'nothing saved');
});

done();
