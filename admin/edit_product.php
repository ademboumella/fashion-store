<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_product_form.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category, sc.name AS sub_category
     FROM products p JOIN sub_categories sc ON sc.id = p.sub_category_id JOIN categories c ON c.id = sc.category_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) {
    flash('error', 'Product not found.');
    redirect('manage_products.php');
}

$stock = array_fill_keys(SIZES, 0);
$rows = $pdo->prepare('SELECT size, quantity FROM product_sizes WHERE product_id = ?');
$rows->execute([$id]);
foreach ($rows->fetchAll() as $r) {
    $stock[$r['size']] = (int) $r['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $image = null;
    try {
        $data  = read_product_form();
        $image = save_uploaded_image('product_image');

        $pdo->beginTransaction();
        $sub_id = sub_category_id($pdo, $data['category'], $data['sub_category']);
        $pdo->prepare('UPDATE products SET sub_category_id = ?, title = ?, description = ?, price = ?, is_featured = ?, image = ? WHERE id = ?')
            ->execute([$sub_id, $data['title'], $data['description'], $data['price'], $data['is_featured'], $image ?? $p['image'], $id]);

        // INSERT ... ON CONFLICT : crée la taille si elle n'existait pas, sinon la met à jour
        $up = $pdo->prepare('INSERT INTO product_sizes (product_id, size, quantity) VALUES (?, ?, ?)
                             ON CONFLICT(product_id, size) DO UPDATE SET quantity = excluded.quantity');
        foreach ($data['stock'] as $size => $qty) {
            $up->execute([$id, $size, $qty]);
        }
        $pdo->commit();

        if ($image && $p['image'] && is_file(UPLOAD_DIR . $p['image'])) {
            @unlink(UPLOAD_DIR . $p['image']);   // l'ancienne photo n'est plus utilisée
        }
        flash('success', 'Product updated.');
        redirect('manage_products.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($image) @unlink(UPLOAD_DIR . $image);
        flash('error', $e->getMessage());
        $p = array_merge($p, $_POST, ['is_featured' => isset($_POST['is_featured']) ? 1 : 0]);
        $stock = $data['stock'] ?? $stock;
    }
}

admin_header('Edit: ' . $p['title'], 'products');
echo '<a href="manage_products.php" class="back-link">← All products</a>';
render_product_form($p, $stock, true);
admin_footer();
