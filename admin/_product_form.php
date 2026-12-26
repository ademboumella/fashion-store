<?php
// Formulaire produit partagé par add_product.php et edit_product.php
// Variables attendues : $p (valeurs du produit), $stock (taille => quantité), $is_edit (bool),
// $colors (lignes « couleur » à afficher, voir color_rows_for_form())

/** Noms proposés quand l'admin tape le nom d'une couleur ; la pastille prend la teinte (admin.js). */
const COMMON_COLORS = [
    'Black' => '#111111', 'White' => '#ffffff', 'Off-white' => '#f5f1e8', 'Gray' => '#8a8a8a', 'Charcoal' => '#36454f',
    'Beige' => '#d9c3a0', 'Camel' => '#c19a6b', 'Brown' => '#6b4226', 'Khaki' => '#c3b091', 'Olive' => '#708238',
    'Green' => '#2e7d32', 'Navy' => '#1f2a44', 'Blue' => '#2f5fd0', 'Sky blue' => '#87ceeb', 'Red' => '#c62828',
    'Burgundy' => '#800020', 'Pink' => '#f4a6c0', 'Purple' => '#7b3fa0', 'Yellow' => '#f2c94c', 'Orange' => '#ef7d22',
];

/** Le fichier envoyé dans $_FILES[$field] (ou $_FILES[$field][…][$key]) ; null si aucun fichier choisi. */
function uploaded_file(string $field, ?string $key = null): ?array
{
    $f = $_FILES[$field] ?? null;
    if (!is_array($f) || !isset($f['error'])) {
        return null;
    }
    if ($key !== null) {
        if (!is_array($f['error']) || !array_key_exists($key, $f['error'])) {
            return null;
        }
        $f = [
            'name' => $f['name'][$key] ?? '', 'type' => $f['type'][$key] ?? '', 'tmp_name' => $f['tmp_name'][$key] ?? '',
            'error' => $f['error'][$key], 'size' => $f['size'][$key] ?? 0,
        ];
    }
    if (is_array($f['error']) || (int) $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    return $f;
}

/**
 * Enregistre une photo envoyée DANS la base (table photos) et retourne son nom
 * (ou null si aucune photo). Voir store_photo() dans includes/bootstrap.php.
 */
function save_image_file(PDO $pdo, ?array $file): ?string
{
    if ($file === null) {
        return null;
    }
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed (the file may be too big, 10 MB maximum).');
    }
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Please upload an image (JPG, PNG, WEBP or GIF).');
    }
    return store_photo($pdo, $file['tmp_name'], $ext);
}

/** La photo du champ $field (photo principale du produit). */
function save_uploaded_image(PDO $pdo, string $field): ?string
{
    return save_image_file($pdo, uploaded_file($field));
}

/** Les photos de couleurs envoyées : [clé de la ligne (c5, n1…) => fichier]. */
function color_files(): array
{
    $errors = $_FILES['color_image']['error'] ?? [];
    $out = [];
    foreach (is_array($errors) ? array_keys($errors) : [] as $key) {
        $file = uploaded_file('color_image', (string) $key);
        if ($file !== null) {
            $out[(string) $key] = $file;
        }
    }
    return $out;
}

/**
 * Lit les lignes « couleur » envoyées, SANS les valider (aucune exception) :
 * [ ['key'=>'c5'|'n1', 'id'=>5|0, 'name'=>'Black', 'hex'=>'#000000', 'remove'=>bool,
 *    'stock'=>['S'=>0, …], 'file'=>?array], … ] dans l'ordre du formulaire.
 * Clés acceptées : c{id} (couleur déjà enregistrée) et n{nombre} (nouvelle ligne).
 */
function parse_color_rows(array $posted, array $files): array
{
    $rows = [];
    foreach ($posted as $key => $row) {
        $key = (string) $key;
        if (!is_array($row) || !preg_match('/^(?:c([1-9][0-9]{0,8})|n[0-9]{1,9})$/', $key, $m)) {
            continue;
        }
        $posted_stock = is_array($row['stock'] ?? null) ? $row['stock'] : [];
        $stock = [];
        foreach (SIZES as $s) {
            $v = $posted_stock[$s] ?? 0;
            $stock[$s] = clean_qty(is_scalar($v) ? $v : 0);
        }
        $name = is_string($row['name'] ?? null) ? $row['name'] : '';
        $rows[] = [
            'key'    => $key,
            'id'     => isset($m[1]) ? (int) $m[1] : 0,
            'name'   => trim(preg_replace('/\s+/u', ' ', $name) ?? ''),
            'hex'    => clean_hex(is_string($row['hex'] ?? null) ? $row['hex'] : ''),
            'remove' => !empty($row['remove']),
            'stock'  => $stock,
            'file'   => $files[$key] ?? null,
        ];
    }
    return $rows;
}

/**
 * Garde les lignes à enregistrer :
 * - nouvelle ligne retirée, ou entièrement vide (ni nom, ni stock, ni photo) : ignorée ;
 * - couleur déjà enregistrée et retirée : gardée avec remove = true (elle sera supprimée).
 * Lève une RuntimeException (message pour l'admin) si un nom manque, est trop long ou en double.
 */
function validate_color_rows(array $rows): array
{
    $out  = [];
    $seen = [];
    foreach ($rows as $r) {
        if ($r['remove']) {
            if ($r['id'] > 0) {
                $out[] = $r;
            }
            continue;
        }
        if ($r['id'] === 0 && $r['name'] === '' && array_sum($r['stock']) === 0 && $r['file'] === null) {
            continue; // « + Add color » cliqué sans rien remplir
        }
        if ($r['name'] === '') {
            throw new RuntimeException('Please give each color a name (for example Black).');
        }
        if (mb_strlen($r['name']) > 40) {
            throw new RuntimeException('Color names must be 40 characters or less.');
        }
        $k = mb_strtolower($r['name']);
        if (isset($seen[$k])) {
            throw new RuntimeException('Two colors have the same name (“' . $r['name'] . '”). Please use different names.');
        }
        $seen[$k] = true;
        $out[] = $r;
    }
    return $out;
}

/** Lit et valide les champs du formulaire. */
function read_product_form(PDO $pdo): array
{
    $posted_stock = is_array($_POST['stock'] ?? null) ? $_POST['stock'] : [];
    $data = [
        'title'           => trim($_POST['title'] ?? ''),
        'description'     => trim($_POST['description'] ?? ''),
        'price'           => (int) ($_POST['price'] ?? 0),
        'sub_category_id' => (int) ($_POST['sub_category_id'] ?? 0),
        'is_featured'     => isset($_POST['is_featured']) ? 1 : 0,
        'stock'           => [],
    ];
    foreach (SIZES as $s) {
        $v = $posted_stock[$s] ?? 0;
        $data['stock'][$s] = clean_qty(is_scalar($v) ? $v : 0);
    }
    if ($data['title'] === '')  throw new RuntimeException('Please enter a product title.');
    if ($data['price'] <= 0)    throw new RuntimeException('Please enter a valid price.');

    // Le type choisi doit exister (il a pu être supprimé entre-temps)
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM sub_categories WHERE id = ?');
    $stmt->execute([$data['sub_category_id']]);
    if ((int) $stmt->fetchColumn() === 0) {
        throw new RuntimeException('Please choose a category and a type.');
    }
    $data['colors'] = validate_color_rows(parse_color_rows(is_array($_POST['colors'] ?? null) ? $_POST['colors'] : [], color_files()));
    return $data;
}

/**
 * Enregistre les couleurs validées d'un produit (dans la transaction de la page) :
 * supprime les couleurs retirées (et leur photo), met à jour les autres, ajoute les nouvelles.
 * L'ordre du formulaire devient l'ordre d'affichage.
 */
function save_product_colors(PDO $pdo, int $productId, array $rows): void
{
    $stmt = $pdo->prepare('SELECT id, image FROM product_colors WHERE product_id = ?');
    $stmt->execute([$productId]);
    $own = [];
    foreach ($stmt->fetchAll() as $c) {
        $own[(int) $c['id']] = $c['image'];
    }

    // 1. Avant d'écrire : chaque couleur gardée doit être une couleur de CE produit
    foreach ($rows as $r) {
        if ($r['id'] > 0 && !$r['remove'] && !array_key_exists($r['id'], $own)) {
            throw new RuntimeException('A color was changed in the meantime. Please reload the page and try again.');
        }
    }

    // 2. Couleurs retirées : supprimées avec leur stock (cascade) et leur photo
    $del = $pdo->prepare('DELETE FROM product_colors WHERE id = ? AND product_id = ?');
    foreach ($rows as $r) {
        if ($r['remove'] && array_key_exists($r['id'], $own)) {
            $del->execute([$r['id'], $productId]);
            delete_photo($pdo, $own[$r['id']]);
        }
    }

    // 3. Noms provisoires : on peut ainsi échanger deux noms (Black <-> Gray) sans heurter UNIQUE(product_id, name).
    //    Un vrai nom ne commence jamais par un retour à la ligne (parse_color_rows les enlève).
    $kept = array_values(array_filter($rows, fn ($r) => !$r['remove']));
    $rename = $pdo->prepare('UPDATE product_colors SET name = ? WHERE id = ?');
    foreach ($kept as $r) {
        if ($r['id'] > 0) {
            $rename->execute(["\n" . $r['id'], $r['id']]);
        }
    }

    // 4. Mise à jour et ajout, dans l'ordre du formulaire
    $update = $pdo->prepare('UPDATE product_colors SET name = ?, hex = ?, image = ?, position = ? WHERE id = ? AND product_id = ?');
    $stock  = $pdo->prepare('INSERT INTO color_stock (color_id, size, quantity) VALUES (?, ?, ?)
                             ON CONFLICT(color_id, size) DO UPDATE SET quantity = excluded.quantity');
    foreach ($kept as $pos => $r) {
        $photo = save_image_file($pdo, $r['file']);
        if ($r['id'] > 0) {
            $id = $r['id'];
            $update->execute([$r['name'], $r['hex'], $photo ?? $own[$id], $pos, $id, $productId]);
            if ($photo !== null) {
                delete_photo($pdo, $own[$id]); // l'ancienne photo de la couleur n'est plus utilisée
            }
        } else {
            $id = insert_id($pdo, 'INSERT INTO product_colors (product_id, name, hex, image, position) VALUES (?, ?, ?, ?, ?)',
                [$productId, $r['name'], $r['hex'], $photo ?? '', $pos]);
        }
        foreach (SIZES as $s) {
            $stock->execute([$id, $s, $r['stock'][$s]]);
        }
    }
}

/**
 * Enregistre les couleurs puis le stock total par taille :
 * s'il reste des couleurs, total = somme des couleurs ; sinon le stock par taille du formulaire (comme avant).
 */
function save_product_stock(PDO $pdo, int $productId, array $data): void
{
    save_product_colors($pdo, $productId, $data['colors']);
    if (product_has_colors($pdo, $productId)) {
        sync_size_totals($pdo, $productId);
        return;
    }
    // INSERT ... ON CONFLICT : crée la taille si elle n'existait pas, sinon la met à jour
    $up = $pdo->prepare('INSERT INTO product_sizes (product_id, size, quantity) VALUES (?, ?, ?)
                         ON CONFLICT(product_id, size) DO UPDATE SET quantity = excluded.quantity');
    foreach ($data['stock'] as $size => $qty) {
        $up->execute([$productId, $size, $qty]);
    }
}

/**
 * Lignes « couleur » à afficher : celles envoyées (après une erreur, pour ne rien perdre de ce
 * qui a été tapé) ou, si $posted = null, celles enregistrées.
 * Chaque ligne : key, id, name, hex, image, remove, stock.
 */
function color_rows_for_form(PDO $pdo, int $productId, ?array $posted): array
{
    $saved = $productId > 0 ? product_colors($pdo, $productId) : [];
    if ($posted === null) {
        return array_map(fn ($c) => [
            'key' => 'c' . $c['id'], 'id' => $c['id'], 'name' => $c['name'], 'hex' => $c['hex'],
            'image' => $c['image'], 'remove' => false, 'stock' => $c['stock'],
        ], $saved);
    }
    $images = array_column($saved, 'image', 'id');
    $rows = [];
    foreach (parse_color_rows($posted, []) as $r) {
        if ($r['id'] > 0 && !array_key_exists($r['id'], $images)) {
            continue; // couleur qui n'est pas (ou plus) à ce produit
        }
        $r['image'] = $r['id'] > 0 ? $images[$r['id']] : '';
        unset($r['file']);
        $rows[] = $r;
    }
    return $rows;
}

/** Une ligne « couleur » du formulaire : pastille, nom, photo, stock par taille, retirer. */
function render_color_row(array $c): void
{
    $n = 'colors[' . $c['key'] . ']';
    ?>
                <div class="color-row<?= $c['remove'] ? ' is-removed' : '' ?>" data-color-row>
                    <div class="color-row-main">
                        <input type="color" name="<?= e($n) ?>[hex]" value="<?= e($c['hex']) ?>" class="color-input" aria-label="Color"<?= $c['name'] !== '' ? ' data-touched="1"' : '' ?>>
                        <input type="text" name="<?= e($n) ?>[name]" value="<?= e($c['name']) ?>" class="input" maxlength="40" list="color-names" placeholder="Color name, e.g. Black" aria-label="Color name">
                    </div>
                    <label class="color-photo">
                        <img src="<?= e(photo_url($c['image'], '../')) ?>" alt="" data-color-preview<?= $c['image'] === '' ? ' hidden' : '' ?>>
                        <span>📷 <span data-color-hint><?= $c['image'] === '' ? 'Photo of this color (optional)' : 'Change the photo' ?></span></span>
                        <input type="file" name="color_image[<?= e($c['key']) ?>]" accept="image/jpeg,image/png,image/webp,image/gif" class="visually-hidden" data-color-file>
                    </label>
                    <div class="stock-inputs">
                        <?php foreach (SIZES as $s): ?>
                            <label class="stock-input">
                                <span><?= $s ?></span>
                                <input type="number" name="<?= e($n) ?>[stock][<?= $s ?>]" min="0" max="99999" value="<?= (int) ($c['stock'][$s] ?? 0) ?>" class="input">
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($c['id'] > 0): ?>
                        <label class="color-remove"><input type="checkbox" name="<?= e($n) ?>[remove]" value="1" data-color-remove<?= $c['remove'] ? ' checked' : '' ?>> Remove this color</label>
                    <?php else: ?>
                        <button type="button" class="link-danger color-delete" data-color-delete>Remove</button>
                    <?php endif; ?>
                </div>
    <?php
}

function render_product_form(array $p, array $stock, bool $is_edit, array $colors = []): void
{
    $cats = load_categories($GLOBALS['pdo']);
    $has_types = (bool) array_filter($cats, fn ($c) => $c['subs']);
    $has_colors = (bool) array_filter($colors, fn ($c) => !$c['remove']);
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

            <div id="size-stock"<?= $has_colors ? ' hidden' : '' ?>>
                <h2 class="card-title">Stock per size</h2>
                <div class="stock-inputs">
                    <?php foreach (SIZES as $s): ?>
                        <label class="stock-input">
                            <span><?= $s ?></span>
                            <input type="number" name="stock[<?= $s ?>]" min="0" max="99999" value="<?= (int) ($stock[$s] ?? 0) ?>" class="input">
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="colors-block">
                <h2 class="card-title">Colors <span class="muted small">(optional)</span></h2>
                <p class="muted small" id="colors-help"><?= $has_colors
                    ? 'Each color has its own photo and its own stock per size.'
                    : 'Sold in several colors? Add them here: each color gets its own photo and stock.' ?></p>
                <div class="color-rows" id="color-rows">
                    <?php foreach ($colors as $c) render_color_row($c); ?>
                </div>
                <button type="button" class="btn btn-ghost btn-sm" id="add-color">+ Add color</button>
                <template id="color-row-template"><?php render_color_row([
                    'key' => '__KEY__', 'id' => 0, 'name' => '', 'hex' => '#000000', 'image' => '', 'remove' => false, 'stock' => [],
                ]); ?></template>
                <datalist id="color-names">
                    <?php foreach (COMMON_COLORS as $name => $hex): ?>
                        <option value="<?= e($name) ?>" data-hex="<?= $hex ?>"></option>
                    <?php endforeach; ?>
                </datalist>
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
