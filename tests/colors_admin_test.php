<?php
// Tests de l'admin : vraies pages lancées par php-cgi (sans serveur) : php tests/colors_admin_test.php
require __DIR__ . '/_db.php';
putenv('ADMIN_USER=testadmin');   // compte de la base de test seulement
putenv('ADMIN_PASS=TestPass2026');
$driver = use_test_db();
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_cgi.php';
echo "database: $driver\n";

admin_login();

/** Envoie le formulaire produit (ajout si $pid = 0, sinon modification) avec un jeton neuf. */
function post_product(int $pid, array $fields, array $files = []): array
{
    $url  = $pid ? "admin/edit_product.php?id=$pid" : 'admin/add_product.php';
    $page = cgi('GET', $url);
    $fields += ['description' => '', 'price' => '2500', 'stock' => ['S' => 0, 'M' => 0, 'L' => 0, 'XL' => 0]];
    $fields['csrf'] = csrf_of($page['body']);
    $r = cgi_raw('POST', $url, $fields, $files);
    // La page écrit au journal l'erreur qu'elle affiche (« add_product: … ») ; rien d'autre n'est permis
    $own = $pid ? 'edit_product: ' : 'add_product: ';
    foreach (array_filter(explode("\n", str_replace("\r", '', $r['stderr']))) as $line) {
        if (!str_starts_with($line, $own)) {
            throw new Exception("PHP wrote to stderr for POST $url: " . substr($line, 0, 400));
        }
    }
    return $r;
}

/** Titre et type d'un produit (pour renvoyer son formulaire). */
function product_fields(PDO $pdo, int $pid): array
{
    $stmt = $pdo->prepare('SELECT title, sub_category_id FROM products WHERE id = ?');
    $stmt->execute([$pid]);
    return $stmt->fetch();
}

/** Produit à couleurs fait directement en base : Black (avec photo) M=2, Gray L=1. */
function colored_product(PDO $pdo): array
{
    $pid   = make_product($pdo);
    $photo = store_photo($pdo, png_path(), 'png');
    $b = add_color($pdo, $pid, 'Black', ['M' => 2], '#111111', $photo);
    $g = add_color($pdo, $pid, 'Gray', ['L' => 1], '#888888');
    sync_size_totals($pdo, $pid);
    return [$pid, $b, $g, $photo];
}

// ---------------------------------------------------------------- formulaire produit

test('add product with two colors and photos', function () use ($pdo) {
    $title  = 'Compression shirt ' . uniq();
    $photos = qty($pdo, 'SELECT COUNT(*) FROM photos');
    $r = post_product(0, [
        'title' => $title, 'sub_category_id' => make_sub($pdo),
        'stock' => ['S' => 9, 'M' => 9, 'L' => 9, 'XL' => 9], // ignoré : le produit a des couleurs
        'colors' => [
            'n1' => ['name' => 'Black', 'hex' => '#111111', 'stock' => ['S' => 1, 'M' => 2, 'L' => 0, 'XL' => 0]],
            'n2' => ['name' => 'Gray', 'hex' => '#888888', 'stock' => ['S' => 0, 'M' => 3, 'L' => 1, 'XL' => 0]],
        ],
    ], ['product_image' => png_file('main.png'), 'color_image[n1]' => png_file('black.png')]);
    eq([$r['status'], $r['location']], [302, 'manage_products.php']);
    $pid  = qty($pdo, 'SELECT id FROM products WHERE title = ?', [$title]);
    $cols = product_colors($pdo, $pid);
    eq(array_column($cols, 'name'), ['Black', 'Gray']);
    eq(array_column($cols, 'hex'), ['#111111', '#888888']);
    eq($cols[0]['stock'], ['S' => 1, 'M' => 2, 'L' => 0, 'XL' => 0]);
    ok($cols[0]['image'] !== '' && $cols[1]['image'] === '', 'only Black has its own photo');
    eq(sizes_of($pdo, $pid), ['S' => 1, 'M' => 5, 'L' => 1, 'XL' => 0], 'totals are the sums');
    eq(qty($pdo, 'SELECT COUNT(*) FROM photos') - $photos, 2, 'product photo + Black photo');
});

test('plain product: add and edit work as before', function () use ($pdo) {
    $title = 'Plain ' . uniq();
    $sub   = make_sub($pdo);
    $r = post_product(0, ['title' => $title, 'sub_category_id' => $sub, 'stock' => ['S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4]],
        ['product_image' => png_file()]);
    eq([$r['status'], $r['location']], [302, 'manage_products.php']);
    $pid = qty($pdo, 'SELECT id FROM products WHERE title = ?', [$title]);
    eq([product_has_colors($pdo, $pid), sizes_of($pdo, $pid)], [false, ['S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4]]);
    $r = post_product($pid, ['title' => $title, 'sub_category_id' => $sub, 'stock' => ['S' => 0, 'M' => 5, 'L' => 3, 'XL' => 4]]);
    eq([$r['status'], $r['location']], [302, 'manage_products.php']);
    eq(sizes_of($pdo, $pid), ['S' => 0, 'M' => 5, 'L' => 3, 'XL' => 4]);
});

test('edit form shows the colors and hides stock per size', function () use ($pdo) {
    [$pid, $b, $g] = colored_product($pdo);
    $html = cgi('GET', "admin/edit_product.php?id=$pid")['body'];
    ok(preg_match('/name="colors\[c' . $b . '\]\[name\]"[^>]*value="Black"/', $html) === 1, 'Black row');
    ok(preg_match('/name="colors\[c' . $g . '\]\[name\]"[^>]*value="Gray"/', $html) === 1, 'Gray row');
    ok(preg_match('/name="colors\[c' . $b . '\]\[stock\]\[M\]"[^>]*value="2"/', $html) === 1, 'Black M stock');
    ok(preg_match('/id="size-stock"[^>]*hidden/', $html) === 1, 'stock per size hidden');
    ok(str_contains($html, 'id="color-row-template"'), 'template for new rows');
    $html = cgi('GET', 'admin/edit_product.php?id=' . make_product($pdo))['body'];
    ok(preg_match('/id="size-stock"[^>]*hidden/', $html) === 0, 'plain product: stock per size shown');
});

test('edit: rename, new stock, remove a color and its photo', function () use ($pdo) {
    [$pid, $b, $g, $photo] = colored_product($pdo);
    $r = post_product($pid, product_fields($pdo, $pid) + ['colors' => [
        "c$b" => ['name' => 'Black', 'hex' => '#111111', 'remove' => '1', 'stock' => ['S' => 0, 'M' => 2, 'L' => 0, 'XL' => 0]],
        "c$g" => ['name' => 'Grey', 'hex' => '#999999', 'stock' => ['S' => 0, 'M' => 7, 'L' => 1, 'XL' => 0]],
    ]]);
    eq([$r['status'], $r['location']], [302, 'manage_products.php']);
    $cols = product_colors($pdo, $pid);
    eq(array_column($cols, 'name'), ['Grey']);
    eq([$cols[0]['hex'], $cols[0]['stock']], ['#999999', ['S' => 0, 'M' => 7, 'L' => 1, 'XL' => 0]]);
    eq(sizes_of($pdo, $pid), ['S' => 0, 'M' => 7, 'L' => 1, 'XL' => 0], 'totals follow');
    eq(qty($pdo, 'SELECT COUNT(*) FROM photos WHERE name = ?', [$photo]), 0, 'photo of the removed color deleted');
});

test('edit: removing every color goes back to stock per size', function () use ($pdo) {
    [$pid, $b, $g] = colored_product($pdo);
    $r = post_product($pid, product_fields($pdo, $pid) + [
        'stock'  => ['S' => 4, 'M' => 5, 'L' => 6, 'XL' => 7],
        'colors' => ["c$b" => ['name' => 'Black', 'remove' => '1'], "c$g" => ['name' => 'Gray', 'remove' => '1']],
    ]);
    eq([$r['status'], $r['location']], [302, 'manage_products.php']);
    eq([product_has_colors($pdo, $pid), sizes_of($pdo, $pid)], [false, ['S' => 4, 'M' => 5, 'L' => 6, 'XL' => 7]]);
});

test('validation error keeps the typed colors', function () use ($pdo) {
    $count = qty($pdo, 'SELECT COUNT(*) FROM products');
    $r = post_product(0, ['title' => 'Dup ' . uniq(), 'sub_category_id' => make_sub($pdo), 'colors' => [
        'n1' => ['name' => 'Black', 'hex' => '#111111', 'stock' => ['S' => 0, 'M' => 3, 'L' => 0, 'XL' => 0]],
        'n2' => ['name' => 'black', 'hex' => '#222222'],
    ]], ['product_image' => png_file()]);
    eq($r['status'], 200, 'the form is shown again');
    eq(toasts($r['body']), ['error: Two colors have the same name (“black”). Please use different names.']);
    eq($r['stderr'], 'add_product: Two colors have the same name (“black”). Please use different names.', 'log line');
    ok(preg_match('/name="colors\[n1\]\[name\]"[^>]*value="Black"/', $r['body']) === 1, 'first row kept');
    ok(preg_match('/name="colors\[n1\]\[stock\]\[M\]"[^>]*value="3"/', $r['body']) === 1, 'its stock kept');
    ok(preg_match('/name="colors\[n2\]\[name\]"[^>]*value="black"/', $r['body']) === 1, 'second row kept');
    eq(qty($pdo, 'SELECT COUNT(*) FROM products'), $count, 'nothing saved');
});

test('delete product deletes the color photos', function () use ($pdo) {
    [$pid, $b, $g, $photo] = colored_product($pdo);
    $main = store_photo($pdo, png_path(), 'png');
    $pdo->prepare('UPDATE products SET image = ? WHERE id = ?')->execute([$main, $pid]);
    $title = product_fields($pdo, $pid)['title'];
    $page = cgi('GET', 'admin/manage_products.php');
    $r = cgi('POST', 'admin/manage_products.php', ['csrf' => csrf_of($page['body']), 'action' => 'delete', 'id' => $pid]);
    eq([$r['status'], $r['location']], [302, 'manage_products.php']);
    eq(toasts(cgi('GET', 'admin/manage_products.php')['body']), ["success: “{$title}” deleted."]);
    eq(qty($pdo, 'SELECT COUNT(*) FROM products WHERE id = ?', [$pid]), 0);
    eq(qty($pdo, 'SELECT COUNT(*) FROM product_colors WHERE product_id = ?', [$pid]), 0);
    eq(qty($pdo, 'SELECT COUNT(*) FROM photos WHERE name IN (?, ?)', [$photo, $main]), 0, 'product and color photos deleted');
});

test('post too big shows a clear message', function () use ($pdo) {
    $msg = 'error: The photos are too big all together (64 MB at most per save). Save with fewer new photos, then add the others.';
    $big = ['csrf' => 'x', 'title' => str_repeat('a', 3000)];
    $r = cgi_raw('POST', 'admin/add_product.php', $big, [], ['post_max_size' => '1K']);
    eq([$r['status'], $r['location']], [302, 'add_product.php']);
    ok(str_contains($r['stderr'], 'exceeds the limit'), 'PHP refused the form');
    eq(toasts(cgi('GET', 'admin/add_product.php')['body']), [$msg]);

    $pid = make_product($pdo, ['M' => 3]);
    $r = cgi_raw('POST', "admin/edit_product.php?id=$pid", $big, [], ['post_max_size' => '1K']);
    eq([$r['status'], $r['location']], [302, "edit_product.php?id=$pid"]);
    eq(toasts(cgi('GET', "admin/edit_product.php?id=$pid")['body']), [$msg]);
    eq(sizes_of($pdo, $pid)['M'], 3, 'nothing changed');
});

done();
