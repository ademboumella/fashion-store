<?php
require_once 'includes/bootstrap.php';

// Charger les produits du panier depuis la base
$cart_items = [];
$subtotal   = 0;

foreach ($_SESSION['cart'] ?? [] as $key => $item) {
    $stmt = $pdo->prepare('SELECT id, title, image, price FROM products WHERE id = ?');
    $stmt->execute([$item['product_id']]);
    $product = $stmt->fetch();

    if (!$product) {               // produit supprimé entre-temps
        unset($_SESSION['cart'][$key]);
        continue;
    }

    // Couleur de l'article (les paniers d'avant les couleurs n'ont pas de color_id)
    $color_id = (int) ($item['color_id'] ?? 0);
    $color    = null;
    if ($color_id > 0) {
        $color = find_color($pdo, (int) $product['id'], $color_id);
        if (!$color) {             // couleur supprimée entre-temps
            unset($_SESSION['cart'][$key]);
            flash('error', '“' . $product['title'] . '”: this color is no longer available, so it was removed from your cart.');
            continue;
        }
    } elseif (product_has_colors($pdo, (int) $product['id'])) {
        unset($_SESSION['cart'][$key]); // ajouté avant que le produit ait des couleurs : on ne sait pas laquelle
        flash('info', '“' . $product['title'] . '” now comes in several colors. Please choose one and add it again.');
        continue;
    }

    $line_total = (int) $product['price'] * (int) $item['quantity'];
    $subtotal  += $line_total;

    $cart_items[] = [
        'key'      => $key,
        'id'       => $product['id'],
        'title'    => $product['title'],
        'image'    => $color && $color['image'] !== '' ? $color['image'] : $product['image'],
        'color'    => $color,
        'price'    => (int) $product['price'],
        'size'     => $item['size'],
        'quantity' => (int) $item['quantity'],
        'stock'    => stock_for($pdo, (int) $product['id'], $item['size'], $color_id),
        'total'    => $line_total,
    ];
}

// Valeurs déjà saisies (si le formulaire a été renvoyé avec une erreur)
$old = $_SESSION['checkout_old'] ?? [];
unset($_SESSION['checkout_old']);

// Liste des wilayas du formulaire : chacune porte ses prix de livraison et ses communes (lus par script.js)
$delivery   = delivery_prices($pdo);
$old_wilaya = (int) ($old['wilaya'] ?? 0);

$page_title = 'Your cart — ' . STORE_NAME;
require 'includes/header.php';
?>

<main class="container">
    <div class="section-head">
        <h1 class="page-title">Your cart</h1>
        <?php if ($cart_items): ?><span class="muted"><?= cart_count() ?> item<?= cart_count() === 1 ? '' : 's' ?></span><?php endif; ?>
    </div>

    <?php if (!$cart_items): ?>
        <div class="empty-state">
            <div class="empty-icon">🛍️</div>
            <h3>Your cart is empty</h3>
            <p>Find something you love and add it here.</p>
            <a href="home.php" class="btn btn-primary">Continue shopping</a>
        </div>
    <?php else: ?>

    <ol class="steps" aria-label="Checkout steps">
        <li class="done">Cart</li>
        <li class="current">Delivery</li>
        <li>Confirmation</li>
    </ol>

    <div class="checkout">
        <!-- Articles -->
        <section class="card">
            <h2 class="card-title">Items</h2>
            <ul class="cart-list">
                <?php foreach ($cart_items as $it): ?>
                    <li class="cart-row">
                        <a href="product.php?id=<?= (int) $it['id'] ?>" class="cart-thumb">
                            <img src="<?= e(photo_url($it['image'])) ?>" alt="<?= e($it['title']) ?>">
                        </a>
                        <div class="cart-info">
                            <a href="product.php?id=<?= (int) $it['id'] ?>" class="cart-name"><?= e($it['title']) ?></a>
                            <span class="muted cart-variant">
                                <?php if ($it['color']): ?>
                                    <span class="swatch" style="--swatch: <?= e($it['color']['hex']) ?>"></span>
                                    <?= e($it['color']['name']) ?> ·
                                <?php endif; ?>
                                Size <strong><?= e($it['size']) ?></strong> · <?= money($it['price']) ?>
                            </span>
                            <?php if ($it['quantity'] > $it['stock']): ?>
                                <span class="text-danger small">Only <?= $it['stock'] ?> left in stock</span>
                            <?php endif; ?>

                            <div class="cart-controls">
                                <form action="cart_update.php" method="POST" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="key" value="<?= e($it['key']) ?>">
                                    <div class="qty-stepper qty-stepper-sm" data-stepper data-autosubmit>
                                        <button type="button" class="qty-btn" data-step="-1" aria-label="Decrease">−</button>
                                        <input type="number" name="quantity" value="<?= $it['quantity'] ?>" min="1" max="<?= max(1, $it['stock']) ?>" class="qty-input" aria-label="Quantity">
                                        <button type="button" class="qty-btn" data-step="1" aria-label="Increase">+</button>
                                    </div>
                                    <noscript><button class="btn btn-sm btn-ghost">Update</button></noscript>
                                </form>
                                <form action="cart_update.php" method="POST" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="key" value="<?= e($it['key']) ?>">
                                    <input type="hidden" name="remove" value="1">
                                    <button type="submit" class="link-danger">Remove</button>
                                </form>
                            </div>
                        </div>
                        <strong class="cart-line-total"><?= money($it['total']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="summary-line summary-strong">
                <span>Subtotal</span><span><?= money($subtotal) ?></span>
            </div>
        </section>

        <!-- Livraison -->
        <section class="card">
            <h2 class="card-title">Delivery details</h2>

            <form action="process_cart_order.php" method="POST" class="form" id="checkout-form" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label class="label" for="fullname">Full name</label>
                    <input type="text" id="fullname" name="fullname" class="input" required minlength="3" autocomplete="name" placeholder="e.g. Amine Benali" value="<?= e($old['fullname'] ?? '') ?>">
                    <small class="field-error"></small>
                </div>

                <div class="field">
                    <label class="label" for="phone">Phone number</label>
                    <input type="tel" id="phone" name="phone" class="input" required pattern="0[5-7][0-9]{8}" inputmode="numeric" autocomplete="tel" placeholder="05XXXXXXXX" value="<?= e($old['phone'] ?? '') ?>">
                    <small class="field-error">Use a 10-digit number starting with 05, 06 or 07.</small>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label class="label" for="wilaya">Wilaya</label>
                        <select id="wilaya" name="wilaya" class="input" required>
                            <option value="">Select wilaya</option>
                            <?php foreach (WILAYAS as $code => $w): ?>
                                <option value="<?= sprintf('%02d', $code) ?>" data-desk="<?= $delivery[$code]['desk'] ?>" data-home="<?= $delivery[$code]['home'] ?>" data-communes="<?= e(json_encode($w['communes'], JSON_UNESCAPED_UNICODE)) ?>"<?= $code === $old_wilaya ? ' selected' : '' ?>><?= e(wilaya_label($code)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error"></small>
                    </div>
                    <div class="field">
                        <label class="label" for="commune">Commune</label>
                        <select id="commune" name="commune" class="input" required disabled data-old="<?= e($old['commune'] ?? '') ?>">
                            <option value="">Choose a wilaya first</option>
                        </select>
                        <small class="field-error"></small>
                    </div>
                </div>

                <fieldset class="field">
                    <legend class="label">Delivery type</legend>
                    <div class="ship-options">
                        <label class="ship-option">
                            <input type="radio" name="shipping_type" value="desk" <?= ($old['shipping_type'] ?? 'desk') === 'desk' ? 'checked' : '' ?>>
                            <span><strong>🏪 Stop desk</strong><small>Pick up at the delivery office</small></span>
                        </label>
                        <label class="ship-option">
                            <input type="radio" name="shipping_type" value="home" <?= ($old['shipping_type'] ?? '') === 'home' ? 'checked' : '' ?>>
                            <span><strong>🏠 Home delivery</strong><small>Delivered to your door</small></span>
                        </label>
                    </div>
                </fieldset>

                <div class="field" id="address-field" hidden>
                    <label class="label" for="address">Address <span class="muted">(for home delivery)</span></label>
                    <input type="text" id="address" name="address" class="input" placeholder="Street, building, floor…" value="<?= e($old['address'] ?? '') ?>">
                </div>

                <div class="summary" id="order-summary" data-subtotal="<?= $subtotal ?>">
                    <div class="summary-line"><span>Products</span><span><?= money($subtotal) ?></span></div>
                    <div class="summary-line"><span>Delivery</span><span id="summary-shipping">Choose a wilaya</span></div>
                    <div class="summary-line summary-total"><span>Total to pay</span><span id="summary-total"><?= money($subtotal) ?></span></div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Confirm order</button>
                <p class="muted small text-center">You pay in cash when you receive your order.</p>
            </form>
        </section>
    </div>
    <?php endif; ?>
</main>

<?php require 'includes/footer.php'; ?>
