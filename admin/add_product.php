<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_product_form.php';

$p = ['sub_category_id' => (int) ($_GET['type'] ?? 0), 'is_featured' => 1];
$stock = array_fill_keys(SIZES, 0);
$colors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_too_big()) {
        flash('error', 'The photos are too big all together (64 MB at most per save). Save with fewer new photos, then add the others.');
        redirect('add_product.php');
    }
    csrf_check();
    try {
        $data = read_product_form($pdo);
        if (empty($_FILES['product_image']) || $_FILES['product_image']['error'] === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Please choose a photo for the product.');
        }

        // Une seule transaction : si quelque chose échoue, même la photo n'est pas gardée
        $pdo->beginTransaction();
        $image = save_uploaded_image($pdo, 'product_image');
        $product_id = insert_id($pdo,
            'INSERT INTO products (sub_category_id, title, description, price, image, is_featured) VALUES (?, ?, ?, ?, ?, ?)',
            [$data['sub_category_id'], $data['title'], $data['description'], $data['price'], $image, $data['is_featured']]
        );

        save_product_stock($pdo, $product_id, $data); // couleurs (photos, stock) puis total par taille
        $pdo->commit();

        flash('success', '“' . $data['title'] . '” is now online.');
        redirect('manage_products.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', error_text($e, 'Could not save the product. Please try again.'));
        error_log('add_product: ' . $e->getMessage());
        $p = array_merge($p, $_POST);
        $stock = $data['stock'] ?? $stock;
        $colors = color_rows_for_form($pdo, 0, is_array($_POST['colors'] ?? null) ? $_POST['colors'] : []);
    }
}

admin_header('Add product', 'add');
render_product_form($p, $stock, false, $colors);
admin_footer();
