<?php
// ============================================================
//  Couleurs des produits (facultatives).
//  Une couleur = un nom, une pastille (#rrggbb), une photo (facultative)
//  et son propre stock par taille (table color_stock).
//
//  Règle du stock : pour un produit à couleurs, product_sizes garde le TOTAL
//  par taille (somme des couleurs). Tout ce qui lit le total (listes,
//  « Only N left », « Sold out », admin) marche donc sans changement.
//  - quand l'admin enregistre      -> sync_size_totals() recalcule le total ;
//  - commande, annulation, reprise -> move_stock_line() bouge la couleur ET le
//    total du même nombre (juste même si deux commandes arrivent ensemble).
// ============================================================

/** Couleur au format #rrggbb en minuscules ; sinon noir. */
function clean_hex(string $hex): string
{
    return preg_match('/^#?([0-9a-fA-F]{6})$/', trim($hex), $m) ? '#' . strtolower($m[1]) : '#000000';
}

/** Quantité de stock saisie : un entier de 0 à 99999. */
function clean_qty($value): int
{
    return max(0, min(99999, (int) $value));
}

/** Ce qui est choisi, pour les messages : "Black, size M" (avec une couleur) ou "size M". */
function line_label(string $colorName, string $size): string
{
    return ($colorName !== '' ? $colorName . ', ' : '') . 'size ' . $size;
}

/** Première lettre en majuscule (début de phrase) : "size M is sold out" -> "Size M is sold out". */
function sentence(string $text): string
{
    return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
}

/** Clé d'un article du panier : "12_M" sans couleur (comme avant), "12_c5_M" avec la couleur 5. */
function cart_key(int $productId, int $colorId, string $size): string
{
    return $colorId > 0 ? "{$productId}_c{$colorId}_{$size}" : "{$productId}_{$size}";
}

/**
 * Couleurs d'un produit dans l'ordre, avec le stock de chaque taille :
 * [ ['id'=>5, 'name'=>'Black', 'hex'=>'#000000', 'image'=>'', 'stock'=>['S'=>3,'M'=>0,'L'=>2,'XL'=>0], 'total'=>5], … ]
 */
function product_colors(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare('SELECT id, name, hex, image FROM product_colors WHERE product_id = ? ORDER BY position, id');
    $stmt->execute([$productId]);
    $colors = [];
    foreach ($stmt->fetchAll() as $c) {
        $colors[(int) $c['id']] = [
            'id' => (int) $c['id'], 'name' => $c['name'], 'hex' => $c['hex'], 'image' => $c['image'],
            'stock' => array_fill_keys(SIZES, 0), 'total' => 0,
        ];
    }
    if ($colors) {
        $in = implode(',', array_fill(0, count($colors), '?'));
        $stmt = $pdo->prepare("SELECT color_id, size, quantity FROM color_stock WHERE color_id IN ($in)");
        $stmt->execute(array_keys($colors));
        foreach ($stmt->fetchAll() as $r) {
            $id = (int) $r['color_id'];
            if (isset($colors[$id]['stock'][$r['size']])) { // seulement les tailles de la boutique
                $colors[$id]['stock'][$r['size']] = (int) $r['quantity'];
                $colors[$id]['total'] += (int) $r['quantity'];
            }
        }
    }
    return array_values($colors);
}

/** Le produit a-t-il au moins une couleur ? */
function product_has_colors(PDO $pdo, int $productId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM product_colors WHERE product_id = ? LIMIT 1');
    $stmt->execute([$productId]);
    return (bool) $stmt->fetchColumn();
}

/** La couleur $colorId du produit $productId (['id','name','hex','image']), ou null si elle n'existe pas. */
function find_color(PDO $pdo, int $productId, int $colorId): ?array
{
    if ($colorId <= 0) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, name, hex, image FROM product_colors WHERE id = ? AND product_id = ?');
    $stmt->execute([$colorId, $productId]);
    $c = $stmt->fetch();
    return $c ? ['id' => (int) $c['id'], 'name' => $c['name'], 'hex' => $c['hex'], 'image' => $c['image']] : null;
}

/** Pastilles des listes de produits : [id du produit => [ ['name'=>'Black', 'hex'=>'#000000'], … ]]. */
function colors_by_product(PDO $pdo, array $productIds): array
{
    $ids = array_values(array_unique(array_map('intval', $productIds)));
    if (!$ids) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT product_id, name, hex FROM product_colors WHERE product_id IN ($in) ORDER BY product_id, position, id");
    $stmt->execute($ids);
    $map = [];
    foreach ($stmt->fetchAll() as $r) {
        $map[(int) $r['product_id']][] = ['name' => $r['name'], 'hex' => $r['hex']];
    }
    return $map;
}

/** Produit à couleurs : le total par taille (product_sizes) devient la somme des couleurs. Sans couleur : rien. */
function sync_size_totals(PDO $pdo, int $productId): void
{
    if (!product_has_colors($pdo, $productId)) {
        return;
    }
    $sum = $pdo->prepare('SELECT COALESCE(SUM(cs.quantity), 0) FROM color_stock cs
                          JOIN product_colors pc ON pc.id = cs.color_id
                          WHERE pc.product_id = ? AND cs.size = ?');
    $up = $pdo->prepare('INSERT INTO product_sizes (product_id, size, quantity) VALUES (?, ?, ?)
                         ON CONFLICT(product_id, size) DO UPDATE SET quantity = excluded.quantity');
    foreach (SIZES as $s) {
        $sum->execute([$productId, $s]);
        $total = (int) $sum->fetchColumn();
        $sum->closeCursor();
        $up->execute([$productId, $s, $total]);
    }
}

/**
 * Ajoute $delta pièces (négatif = retire) à une taille : à la couleur (si $colorId > 0) ET au total.
 * Un stock ne peut pas devenir négatif (CHECK quantity >= 0) : PDOException, à faire dans une transaction.
 */
function move_stock_line(PDO $pdo, int $productId, int $colorId, string $size, int $delta): void
{
    if ($colorId > 0) {
        $pdo->prepare('UPDATE color_stock SET quantity = quantity + ? WHERE color_id = ? AND size = ?')
            ->execute([$delta, $colorId, $size]);
    }
    $pdo->prepare('UPDATE product_sizes SET quantity = quantity + ? WHERE product_id = ? AND size = ?')
        ->execute([$delta, $productId, $size]);
}

/**
 * Remet ($direction = +1) ou reprend (-1) les pièces d'une ligne de commande (order_items).
 * La couleur est retrouvée par son nom. Retourne false si le produit a des couleurs mais pas
 * celle de la commande (renommée ou supprimée depuis) : rien n'est bougé, l'admin vérifiera.
 */
function move_item_stock(PDO $pdo, array $item, int $direction): bool
{
    $productId = (int) ($item['product_id'] ?? 0);
    if ($productId <= 0) {
        return true; // produit supprimé : plus de stock à bouger (comme avant)
    }
    $qty  = $direction * (int) $item['quantity'];
    $name = (string) ($item['chosen_color'] ?? '');
    if ($name !== '') {
        $stmt = $pdo->prepare('SELECT id FROM product_colors WHERE product_id = ? AND name = ?');
        $stmt->execute([$productId, $name]);
        $colorId = (int) $stmt->fetchColumn();
        $stmt->closeCursor();
        if ($colorId > 0) {
            move_stock_line($pdo, $productId, $colorId, $item['chosen_size'], $qty);
            return true;
        }
    }
    if (product_has_colors($pdo, $productId)) {
        return false; // on ne sait pas dans quelle couleur remettre les pièces
    }
    move_stock_line($pdo, $productId, 0, $item['chosen_size'], $qty);
    return true;
}
