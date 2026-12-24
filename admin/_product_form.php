<?php
// Formulaire produit partagé par add_product.php et edit_product.php
// Variables attendues : $p (valeurs du produit), $stock (taille => quantité), $is_edit (bool)

/**
 * Enregistre la photo envoyée DANS la base (table photos) et retourne son nom
 * (ou null si aucune photo). Voir store_photo() dans includes/bootstrap.php.
 */
function save_uploaded_image(PDO $pdo, string $field): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed (the file may be too big, 10 MB maximum).');
    }
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Please upload an image (JPG, PNG, WEBP or GIF).');
    }
    return store_photo($pdo, $file['tmp_name'], $ext);
}

/** Lit et valide les champs du formulaire. */
function read_product_form(PDO $pdo): array
{
    $data = [
        'title'           => trim($_POST['title'] ?? ''),
        'description'     => trim($_POST['description'] ?? ''),
        'price'           => (int) ($_POST['price'] ?? 0),
        'sub_category_id' => (int) ($_POST['sub_category_id'] ?? 0),
        'is_featured'     => isset($_POST['is_featured']) ? 1 : 0,
        'stock'           => [],
    ];
    foreach (SIZES as $s) {
        $data['stock'][$s] = max(0, (int) ($_POST['stock'][$s] ?? 0));
    }
    if ($data['title'] === '')  throw new RuntimeException('Please enter a product title.');
    if ($data['price'] <= 0)    throw new RuntimeException('Please enter a valid price.');

    // Le type choisi doit exister (il a pu être supprimé entre-temps)
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM sub_categories WHERE id = ?');
    $stmt->execute([$data['sub_category_id']]);
    if ((int) $stmt->fetchColumn() === 0) {
        throw new RuntimeException('Please choose a category and a type.');
    }
    return $data;
}

function render_product_form(array $p, array $stock, bool $is_edit): void
{
    $cats = load_categories($GLOBALS['pdo']);
    $has_types = (bool) array_filter($cats, fn ($c) => $c['subs']);
    ?>
<?php if (!$has_types): ?>
    <div class="notice notice-error" style="margin-bottom:16px">
        No category with a type yet. First create one in <a href="categories.php"><strong>Categories</strong></a> (for example “Women” → “Dresses”).
    </div>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data" class="form product-form">
    <?= csrf_field() ?>
    <div class="admin-grid admin-grid-form">
        <section class="card">
            <h2 class="card-title">Product information</h2>
            <div class="field">
                <label class="label" for="title">Title</label>
                <input type="text" id="title" name="title" class="input" required value="<?= e($p['title'] ?? '') ?>" placeholder="e.g. Slim Fit Denim">
            </div>
            <div class="field">
                <label class="label" for="description">Description <span class="muted">(optional)</span></label>
                <textarea id="description" name="description" class="input" rows="3" placeholder="Fabric, fit, style…"><?= e($p['description'] ?? '') ?></textarea>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label class="label" for="price">Price (DZD)</label>
                    <input type="number" id="price" name="price" class="input" min="1" required value="<?= e($p['price'] ?? '') ?>" placeholder="5500">
                </div>
                <div class="field">
                    <label class="label" for="sub_category_id">Category › Type <a href="categories.php" class="muted small">(manage)</a></label>
                    <select id="sub_category_id" name="sub_category_id" class="input" required>
                        <option value="">Choose…</option>
                        <?php foreach ($cats as $c): if (!$c['subs']) continue; ?>
                            <optgroup label="<?= e($c['name']) ?>">
                                <?php foreach ($c['subs'] as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= (int) ($p['sub_category_id'] ?? 0) === $s['id'] ? 'selected' : '' ?>><?= e($c['name'] . ' › ' . $s['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <h2 class="card-title">Stock per size</h2>
            <div class="stock-inputs">
                <?php foreach (SIZES as $s): ?>
                    <label class="stock-input">
                        <span><?= $s ?></span>
                        <input type="number" name="stock[<?= $s ?>]" min="0" value="<?= (int) ($stock[$s] ?? 0) ?>" class="input">
                    </label>
                <?php endforeach; ?>
            </div>

            <label class="switch">
                <input type="checkbox" name="is_featured" value="1" <?= !empty($p['is_featured']) ? 'checked' : '' ?>>
                <span class="switch-track"></span>
                Show in <strong>Featured</strong> on the home page
            </label>
        </section>

        <section class="card">
            <h2 class="card-title">Photo</h2>
            <label class="upload" for="product_image">
                <img id="image-preview" src="<?= e(photo_url($p['image'] ?? '', '../')) ?>" alt="" <?= empty($p['image']) ? 'hidden' : '' ?>>
                <span class="upload-hint" <?= !empty($p['image']) ? 'hidden' : '' ?>>📷<br>Click to choose a photo</span>
            </label>
            <input type="file" id="product_image" name="product_image" accept="image/jpeg,image/png,image/webp,image/gif" class="visually-hidden" <?= $is_edit ? '' : 'required' ?>>
            <p class="muted small"><?= $is_edit ? 'Leave empty to keep the current photo.' : 'Portrait photos (3:4) look best.' ?></p>

            <button type="submit" class="btn btn-primary btn-lg btn-block" <?= $has_types ? '' : 'disabled' ?>><?= $is_edit ? 'Save changes' : 'Publish product' ?></button>
            <a href="manage_products.php" class="btn btn-ghost btn-block">Cancel</a>
        </section>
    </div>
</form>
<?php }
