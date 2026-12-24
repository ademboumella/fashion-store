<?php
// ============================================================
//  Gestion des catégories (ex. Men, Women, Kids) et de leurs types
//  (ex. T-Shirts, Pants, Shoes) : ajouter, renommer, supprimer.
//  Une catégorie ou un type qui contient encore des produits ne peut
//  pas être supprimé : on déplace ou supprime d'abord ces produits.
// ============================================================
require_once __DIR__ . '/_auth.php';

/** Nom propre : espaces en trop retirés, 1 à 40 caractères. */
function clean_name(?string $raw): string
{
    $name = trim(preg_replace('/\s+/u', ' ', (string) $raw));
    if ($name === '' || mb_strlen($name, 'UTF-8') > 40) {
        throw new RuntimeException('A name must have between 1 and 40 characters.');
    }
    return $name;
}

/** Vrai si le nom existe déjà (sans tenir compte des majuscules). */
function name_taken(PDO $pdo, string $sql, array $params): bool
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    try {
        switch ($action) {
            case 'add_category':
                $name = clean_name($_POST['name'] ?? '');
                if (name_taken($pdo, 'SELECT COUNT(*) FROM categories WHERE LOWER(name) = LOWER(?)', [$name])) {
                    throw new RuntimeException("The category “{$name}” already exists.");
                }
                $pdo->beginTransaction();
                $cat_id = insert_id($pdo, 'INSERT INTO categories (name) VALUES (?)', [$name]);
                // Premiers types (facultatif) : « Dresses, Skirts, Shoes »
                $types = array_unique(array_filter(array_map('trim', explode(',', $_POST['types'] ?? ''))));
                $add = $pdo->prepare('INSERT INTO sub_categories (category_id, name) VALUES (?, ?)');
                foreach ($types as $t) {
                    $add->execute([$cat_id, clean_name($t)]);
                }
                $pdo->commit();
                flash('success', "Category “{$name}” added.");
                break;

            case 'rename_category':
                $name = clean_name($_POST['name'] ?? '');
                if (name_taken($pdo, 'SELECT COUNT(*) FROM categories WHERE LOWER(name) = LOWER(?) AND id <> ?', [$name, $id])) {
                    throw new RuntimeException("The category “{$name}” already exists.");
                }
                $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $id]);
                flash('success', "Category renamed to “{$name}”.");
                break;

            case 'delete_category':
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM products p JOIN sub_categories sc ON sc.id = p.sub_category_id WHERE sc.category_id = ?');
                $stmt->execute([$id]);
                $n = (int) $stmt->fetchColumn();
                if ($n > 0) {
                    throw new RuntimeException("This category still has {$n} product(s). Move them to another category or delete them first.");
                }
                // Ses types (vides) sont supprimés avec elle (ON DELETE CASCADE)
                $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                flash('success', 'Category deleted.');
                break;

            case 'add_type':
                $name = clean_name($_POST['name'] ?? '');
                if (name_taken($pdo, 'SELECT COUNT(*) FROM sub_categories WHERE category_id = ? AND LOWER(name) = LOWER(?)', [$id, $name])) {
                    throw new RuntimeException("The type “{$name}” already exists in this category.");
                }
                if (!name_taken($pdo, 'SELECT COUNT(*) FROM categories WHERE id = ?', [$id])) {
                    throw new RuntimeException('This category does not exist anymore.');
                }
                $pdo->prepare('INSERT INTO sub_categories (category_id, name) VALUES (?, ?)')->execute([$id, $name]);
                flash('success', "Type “{$name}” added.");
                break;

            case 'rename_type':
                $name = clean_name($_POST['name'] ?? '');
                if (name_taken($pdo, 'SELECT COUNT(*) FROM sub_categories WHERE LOWER(name) = LOWER(?) AND id <> ?
                                      AND category_id = (SELECT category_id FROM sub_categories WHERE id = ?)', [$name, $id, $id])) {
                    throw new RuntimeException("The type “{$name}” already exists in this category.");
                }
                $pdo->prepare('UPDATE sub_categories SET name = ? WHERE id = ?')->execute([$name, $id]);
                flash('success', "Type renamed to “{$name}”.");
                break;

            case 'delete_type':
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE sub_category_id = ?');
                $stmt->execute([$id]);
                $n = (int) $stmt->fetchColumn();
                if ($n > 0) {
                    throw new RuntimeException("This type still has {$n} product(s). Move them to another type or delete them first.");
                }
                $pdo->prepare('DELETE FROM sub_categories WHERE id = ?')->execute([$id]);
                flash('success', 'Type deleted.');
                break;

            default:
                throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', error_text($e));
        error_log('categories: ' . $e->getMessage());
    }
    redirect('categories.php');
}

// --- Affichage ---------------------------------------------------------------
$cats = load_categories($pdo);
$counts = $pdo->query('SELECT sc.id, COUNT(p.id) AS n FROM sub_categories sc
                       LEFT JOIN products p ON p.sub_category_id = sc.id GROUP BY sc.id')->fetchAll(PDO::FETCH_KEY_PAIR);

admin_header('Categories', 'categories');
?>

<div class="admin-grid admin-grid-cats">
    <div class="cat-list">
        <?php if (!$cats): ?>
            <section class="card"><p class="muted">No category yet. Add your first one with the form.</p></section>
        <?php endif; ?>

        <?php foreach ($cats as $c):
            $total = 0;
            foreach ($c['subs'] as $s) $total += (int) ($counts[$s['id']] ?? 0);
        ?>
            <section class="card cat-card">
                <div class="cat-head">
                    <form method="POST" class="cat-rename">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rename_category">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <input type="text" name="name" value="<?= e($c['name']) ?>" class="input cat-name-input" maxlength="40" required aria-label="Category name">
                        <button class="btn btn-ghost btn-sm">Rename</button>
                    </form>
                    <span class="muted small"><?= $total ?> product<?= $total === 1 ? '' : 's' ?></span>
                    <form method="POST" class="inline-form" data-confirm="Delete the category “<?= e($c['name']) ?>” and its empty types?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_category">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button class="btn btn-danger-ghost btn-sm" <?= $total > 0 ? 'disabled title="Move or delete its products first"' : '' ?>>Delete</button>
                    </form>
                </div>

                <ul class="type-list">
                    <?php if (!$c['subs']): ?>
                        <li class="muted small">No type yet: add one below to be able to put products in this category.</li>
                    <?php endif; ?>
                    <?php foreach ($c['subs'] as $s): $n = (int) ($counts[$s['id']] ?? 0); ?>
                        <li class="type-row">
                            <form method="POST" class="type-rename">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="rename_type">
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <input type="text" name="name" value="<?= e($s['name']) ?>" class="input" maxlength="40" required aria-label="Type name">
                                <button class="btn btn-ghost btn-sm">Rename</button>
                            </form>
                            <span class="muted small type-count"><?= $n ?> product<?= $n === 1 ? '' : 's' ?></span>
                            <a href="add_product.php?type=<?= $s['id'] ?>" class="btn btn-ghost btn-sm">+ Product</a>
                            <form method="POST" class="inline-form" data-confirm="Delete the type “<?= e($s['name']) ?>”?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_type">
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <button class="btn btn-danger-ghost btn-sm" <?= $n > 0 ? 'disabled title="Move or delete its products first"' : '' ?>>Delete</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <form method="POST" class="type-add">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_type">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <input type="text" name="name" class="input" maxlength="40" required placeholder="New type in <?= e($c['name']) ?> (e.g. Dresses)" aria-label="New type name">
                    <button class="btn btn-primary btn-sm">+ Add type</button>
                </form>
            </section>
        <?php endforeach; ?>
    </div>

    <section class="card cat-new">
        <h2 class="card-title">Add a category</h2>
        <form method="POST" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_category">
            <div class="field">
                <label class="label" for="new-cat">Name</label>
                <input type="text" id="new-cat" name="name" class="input" maxlength="40" required placeholder="e.g. Kids">
            </div>
            <div class="field">
                <label class="label" for="new-types">First types <span class="muted">(optional, separated by commas)</span></label>
                <input type="text" id="new-types" name="types" class="input" placeholder="e.g. T-Shirts, Pants, Shoes">
            </div>
            <button class="btn btn-primary btn-block">Add category</button>
        </form>
        <p class="muted small">A category appears in the shop menu. Its types appear as filters (T-Shirts, Pants…). A category or type that still has products cannot be deleted.</p>
    </section>
</div>

<?php admin_footer(); ?>
