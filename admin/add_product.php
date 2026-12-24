<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_product_form.php';

$p = ['category' => 'Men', 'sub_category' => 'T-Shirts', 'is_featured' => 1];
$stock = array_fill_keys(SIZES, 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $image = null;
    try {
        $data  = read_product_form();
        $image = save_uploaded_image('product_image');
        if (!$image) {
            throw new RuntimeException('Please choose a photo for the product.');
        }

        $pdo->beginTransaction();
        $sub_id = sub_category_id($pdo, $data['category'], $data['sub_category']);
        $pdo->prepare('INSERT INTO products (sub_category_id, title, description, price, image, is_featured) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$sub_id, $data['title'], $data['description'], $data['price'], $image, $data['is_featured']]);
        $product_id = (int) $pdo->lastInsertId();

        $add = $pdo->prepare('INSERT INTO product_sizes (product_id, size, quantity) VALUES (?, ?, ?)');
        foreach ($data['stock'] as $size => $qty) {
            $add->execute([$product_id, $size, $qty]);
        }
        $pdo->commit();

        flash('success', '“' . $data['title'] . '” is now online.');
        redirect('manage_products.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($image) @unlink(UPLOAD_DIR . $image);
        flash('error', $e->getMessage());
        $p = array_merge($p, $_POST);
        $stock = $data['stock'] ?? $stock;
    }
}

admin_header('Add product', 'add');
render_product_form($p, $stock, false);
admin_footer();
