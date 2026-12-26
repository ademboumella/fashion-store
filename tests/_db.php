<?php
// ============================================================
//  Base de données des tests + petites aides pour créer des produits.
//  À inclure AVANT includes/bootstrap.php.
//  - Par défaut : une base SQLite neuve dans le dossier temporaire.
//  - TEST_PG_SCHEMA=fashion_colors_test (+ DATABASE_URL) : la copie de test
//    PostgreSQL. Jamais le schéma « fashion » du site en ligne.
// ============================================================
if (PHP_SAPI !== 'cli') { // les tests ne s'ouvrent jamais depuis un navigateur
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/_lib.php';

/** Choisit la base des tests et retourne 'sqlite' ou 'pgsql'. */
function use_test_db(): string
{
    $schema = (string) getenv('TEST_PG_SCHEMA');
    if ($schema !== '') {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/', $schema) || !str_contains($schema, 'test') || !getenv('DATABASE_URL')) {
            fwrite(STDERR, "TEST_PG_SCHEMA must name a test schema (containing \"test\") and DATABASE_URL must be set.\n");
            exit(2);
        }
        putenv('DB_SCHEMA=' . $schema);
        return 'pgsql';
    }
    putenv('DATABASE_URL'); // jamais la vraie base pendant les tests
    putenv('DB_SCHEMA');
    use_temp_db();
    return 'sqlite';
}

/** Un nombre au hasard pour des noms uniques (catégories, produits). */
function uniq(): string
{
    return bin2hex(random_bytes(4));
}

/** Crée une catégorie et un type ; retourne l'id du type. */
function make_sub(PDO $pdo): int
{
    $u   = uniq();
    $cat = insert_id($pdo, 'INSERT INTO categories (name) VALUES (?)', ['Cat ' . $u]);
    return insert_id($pdo, 'INSERT INTO sub_categories (category_id, name) VALUES (?, ?)', [$cat, 'Type ' . $u]);
}

/** Crée un type et un produit avec ce stock par taille ; retourne l'id du produit. */
function make_product(PDO $pdo, array $stock = [], string $title = ''): int
{
    $pid = insert_id($pdo,
        'INSERT INTO products (sub_category_id, title, description, price, image, is_featured) VALUES (?, ?, ?, ?, ?, ?)',
        [make_sub($pdo), $title !== '' ? $title : 'Product ' . uniq(), '', 1000, 'test.jpg', 1]);
    $add = $pdo->prepare('INSERT INTO product_sizes (product_id, size, quantity) VALUES (?, ?, ?)');
    foreach (SIZES as $s) {
        $add->execute([$pid, $s, (int) ($stock[$s] ?? 0)]);
    }
    return $pid;
}

/** Ajoute une couleur (à la fin) avec son stock par taille ; ne touche pas aux totaux. */
function add_color(PDO $pdo, int $productId, string $name, array $stock = [], string $hex = '#000000', string $image = ''): int
{
    $pos = qty($pdo, 'SELECT COUNT(*) FROM product_colors WHERE product_id = ?', [$productId]);
    $cid = insert_id($pdo, 'INSERT INTO product_colors (product_id, name, hex, image, position) VALUES (?, ?, ?, ?, ?)',
        [$productId, $name, $hex, $image, $pos]);
    $add = $pdo->prepare('INSERT INTO color_stock (color_id, size, quantity) VALUES (?, ?, ?)');
    foreach (SIZES as $s) {
        $add->execute([$cid, $s, (int) ($stock[$s] ?? 0)]);
    }
    return $cid;
}

/** Premier nombre renvoyé par une requête. */
function qty(PDO $pdo, string $sql, array $params = []): int
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/** Vérifie que $fn lève une exception avec exactement ce message. */
function throws(callable $fn, string $message): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        eq($e->getMessage(), $message, 'exception message');
        return;
    }
    throw new Exception("expected an exception: $message");
}

/** Petite image PNG de test (créée une seule fois). */
function png_path(): string
{
    static $file = null;
    if ($file === null) {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fashion-test-' . getmypid() . '.png';
        $img = imagecreatetruecolor(30, 40);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 30, 30));
        imagepng($img, $file);
        register_shutdown_function(function () use ($file) { @unlink($file); });
    }
    return $file;
}

/** Une photo « envoyée » comme dans $_FILES (copie neuve de l'image de test). */
function png_upload(): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'up');
    copy(png_path(), $tmp);
    register_shutdown_function(function () use ($tmp) { @unlink($tmp); });
    return ['name' => 'photo.png', 'type' => 'image/png', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)];
}

/** Une photo pour cgi() (envoi multipart). */
function png_file(string $name = 'photo.png'): array
{
    return ['name' => $name, 'type' => 'image/png', 'content' => file_get_contents(png_path())];
}

/** Stock total par taille d'un produit (table product_sizes), dans l'ordre S, M, L, XL. */
function sizes_of(PDO $pdo, int $productId): array
{
    $out = array_fill_keys(SIZES, 0);
    $stmt = $pdo->prepare('SELECT size, quantity FROM product_sizes WHERE product_id = ?');
    $stmt->execute([$productId]);
    foreach ($stmt->fetchAll() as $r) {
        $out[$r['size']] = (int) $r['quantity'];
    }
    return $out;
}
