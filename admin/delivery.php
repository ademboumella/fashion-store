<?php
// ============================================================
//  Prix de livraison par wilaya (stop desk et domicile), modifiables ici.
//  Le panier et les nouvelles commandes prennent ces prix tout de suite ; 0 = livraison gratuite.
//  Une commande déjà passée garde le prix du moment où elle a été passée.
// ============================================================
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $n = save_delivery_prices($pdo, (array) ($_POST['desk'] ?? []), (array) ($_POST['home'] ?? []));
        flash('success', $n === 0 ? 'No price changed.' : "Delivery prices saved: $n wilaya" . ($n === 1 ? '' : 's') . ' changed.');
    } catch (Throwable $e) {
        flash('error', error_text($e));
        error_log('delivery: ' . $e->getMessage());
    }
    redirect('delivery.php');
}

// --- Affichage ---------------------------------------------------------------
$prices = delivery_prices($pdo);

admin_header('Delivery prices', 'delivery');
?>

<section class="card">
    <div class="card-head">
        <h2 class="card-title">Price per wilaya</h2>
        <span class="muted small">In DZD. Put 0 for free delivery.</span>
    </div>

    <form method="POST" id="delivery-form" class="delivery-form">
        <?= csrf_field() ?>
        <div class="delivery-row delivery-head" aria-hidden="true">
            <span>Wilaya</span><span>🏪 Stop desk</span><span>🏠 Home</span>
        </div>

        <?php foreach (WILAYAS as $code => $w): $label = wilaya_label($code); ?>
            <div class="delivery-row">
                <span class="delivery-name"><?= e($label) ?></span>
                <label class="delivery-price">
                    <span class="delivery-kind">🏪 Stop desk</span>
                    <input type="number" name="desk[<?= $code ?>]" value="<?= $prices[$code]['desk'] ?>" class="input"
                           min="0" max="<?= MAX_DELIVERY_PRICE ?>" step="1" required inputmode="numeric"
                           aria-label="<?= e($label) ?> — stop desk price">
                </label>
                <label class="delivery-price">
                    <span class="delivery-kind">🏠 Home</span>
                    <input type="number" name="home[<?= $code ?>]" value="<?= $prices[$code]['home'] ?>" class="input"
                           min="0" max="<?= MAX_DELIVERY_PRICE ?>" step="1" required inputmode="numeric"
                           aria-label="<?= e($label) ?> — home delivery price">
                </label>
            </div>
        <?php endforeach; ?>

        <div class="delivery-save">
            <span class="muted small">The cart and new orders use these prices right away.</span>
            <button class="btn btn-primary">Save prices</button>
        </div>
    </form>
</section>

<?php admin_footer(); ?>
