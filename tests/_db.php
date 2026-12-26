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

/** Crée une catégorie, un type et un produit avec ce stock par taille ; retourne l'id du produit. */
function make_product(PDO $pdo, array $stock = [], string $title = ''): int
{
    $u   = uniq();
    $cat = insert_id($pdo, 'INSERT INTO categories (name) VALUES (?)', ['Cat ' . $u]);
    $sub = insert_id($pdo, 'INSERT INTO sub_categories (category_id, name) VALUES (?, ?)', [$cat, 'Type ' . $u]);
    $pid = insert_id($pdo,
        'INSERT INTO products (sub_category_id, title, description, price, image, is_featured) VALUES (?, ?, ?, ?, ?, ?)',
        [$sub, $title !== '' ? $title : 'Product ' . $u, '', 1000, 'test.jpg', 1]);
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
