<?php
// Formulaire produit partagé par add_product.php et edit_product.php
// Variables attendues : $p (valeurs du produit), $stock (taille => quantité), $is_edit (bool)

/** Enregistre l'image envoyée et retourne son nouveau nom (ou null si aucune image). */
function save_uploaded_image(string $field): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed (the file may be too big).');
    }
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true) || @getimagesize($file['tmp_name']) === false && $ext !== 'avif') {
        throw new RuntimeException('Please upload an image (JPG, PNG, WEBP, AVIF or GIF).');
    }
    $name = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Could not save the image.');
    }
    return $name;
}

/** Retourne l'id de la sous-catégorie (la crée si besoin). */
function sub_category_id(PDO $pdo, string $category, string $sub): int
{
    $pdo->prepare('INSERT OR IGNORE INTO categories (name) VALUES (?)')->execute([$category]);
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE name = ?');
    $stmt->execute([$category]);
    $cat_id = (int) $stmt->fetchColumn();

    $pdo->prepare('INSERT OR IGNORE INTO sub_categories (category_id, name) VALUES (?, ?)')->execute([$cat_id, $sub]);
    $stmt = $pdo->prepare('SELECT id FROM sub_categories WHERE category_id = ? AND name = ?');
    $stmt->execute([$cat_id, $sub]);
    return (int) $stmt->fetchColumn();
}

/** Lit et valide les champs du formulaire. */
function read_product_form(): array
{
    $data = [
        'title'        => trim($_POST['title'] ?? ''),
        'description'  => trim($_POST['description'] ?? ''),
        'price'        => (int) ($_POST['price'] ?? 0),
        'category'     => in_array($_POST['category'] ?? '', ['Men', 'Women'], true) ? $_POST['category'] : 'Men',
        'sub_category' => in_array($_POST['sub_category'] ?? '', ['T-Shirts', 'Pants', 'Shoes'], true) ? $_POST['sub_category'] : 'T-Shirts',
        'is_featured'  => isset($_POST['is_featured']) ? 1 : 0,
        'stock'        => [],
    ];
    foreach (SIZES as $s) {
        $data['stock'][$s] = max(0, (int) ($_POST['stock'][$s] ?? 0));
    }
    if ($data['title'] === '')  throw new RuntimeException('Please enter a product title.');
    if ($data['price'] <= 0)    throw new RuntimeException('Please enter a valid price.');
    return $data;
}

function render_product_form(array $p, array $stock, bool $is_edit): void
{ ?>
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
            <div class="grid-3">
                <div class="field">
                    <label class="label" for="price">Price (DZD)</label>
                    <input type="number" id="price" name="price" class="input" min="1" required value="<?= e($p['price'] ?? '') ?>" placeholder="5500">
                </div>
                <div class="field">
                    <label class="label" for="category">Category</label>
                    <select id="category" name="category" class="input">
                        <?php foreach (['Men', 'Women'] as $c): ?>
                            <option <?= ($p['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="sub_category">Type</label>
                    <select id="sub_category" name="sub_category" class="input">
                        <?php foreach (['T-Shirts', 'Pants', 'Shoes'] as $s): ?>
                            <option <?= ($p['sub_category'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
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
                <img id="image-preview" src="<?= !empty($p['image']) ? '../assets/images/' . e($p['image']) : '' ?>" alt="" <?= empty($p['image']) ? 'hidden' : '' ?>>
                <span class="upload-hint" <?= !empty($p['image']) ? 'hidden' : '' ?>>📷<br>Click to choose a photo</span>
            </label>
            <input type="file" id="product_image" name="product_image" accept="image/*" class="visually-hidden" <?= $is_edit ? '' : 'required' ?>>
            <p class="muted small"><?= $is_edit ? 'Leave empty to keep the current photo.' : 'Portrait photos (3:4) look best.' ?></p>

            <button type="submit" class="btn btn-primary btn-lg btn-block"><?= $is_edit ? 'Save changes' : 'Publish product' ?></button>
            <a href="manage_products.php" class="btn btn-ghost btn-block">Cancel</a>
        </section>
    </div>
</form>
<?php }
