<?php
// ============================================================
//  Prix de livraison par wilaya : stop desk et domicile, en DZD.
//  L'admin les change dans Admin > Delivery (table delivery_prices) ;
//  une wilaya sans prix enregistré garde son prix par défaut (les prix d'avant).
//  Le serveur recalcule toujours le prix d'une commande : on ne croit jamais le navigateur.
// ============================================================
require_once __DIR__ . '/wilayas.php';

const MAX_DELIVERY_PRICE = 99999;

/**
 * Prix par défaut = les prix d'avant la page « Delivery », pour les mêmes lieux
 * (avec les numéros officiels : Bordj Badji Mokhtar 50, Béni Abbès 52, In Salah 53, In Guezzam 54).
 */
function default_delivery_price(int $wilaya): array
{
    if ($wilaya === 16) return ['desk' => 250, 'home' => 400];                             // Alger
    if (in_array($wilaya, [9, 15, 35, 42], true)) return ['desk' => 350, 'home' => 500]; // Blida, Tizi Ouzou, Boumerdès, Tipaza
    // Tamanrasset, Illizi, Tindouf, Naâma, Ghardaïa, Bordj Badji Mokhtar, Béni Abbès, In Salah, In Guezzam, Djanet
    if (in_array($wilaya, [11, 33, 37, 45, 47, 50, 52, 53, 54, 56], true)) return ['desk' => 700, 'home' => 950];
    return ['desk' => 450, 'home' => 700];
}

/** Prix de chaque wilaya de WILAYAS : [numéro => ['desk' => DZD, 'home' => DZD]], dans l'ordre des numéros. */
function delivery_prices(PDO $pdo): array
{
    $saved = [];
    foreach ($pdo->query('SELECT wilaya, desk_price, home_price FROM delivery_prices')->fetchAll() as $r) {
        $saved[(int) $r['wilaya']] = ['desk' => (int) $r['desk_price'], 'home' => (int) $r['home_price']];
    }
    $prices = [];
    foreach (array_keys(WILAYAS) as $code) {
        $prices[$code] = $saved[$code] ?? default_delivery_price($code);
    }
    return $prices;
}

/** Prix de livraison d'une commande ('home' = à domicile, sinon stop desk). */
function shipping_cost(PDO $pdo, int $wilaya, string $type): int
{
    $prices = delivery_prices($pdo);
    if (!isset($prices[$wilaya])) {
        throw new InvalidArgumentException("Unknown wilaya: $wilaya.");
    }
    return $prices[$wilaya][$type === 'home' ? 'home' : 'desk'];
}

/**
 * Enregistre les prix de la page « Delivery » : $desk et $home = [numéro => texte saisi].
 * Tout ou rien : un seul prix faux (vide, lettres, négatif, décimal, plus de 99999) et rien ne change.
 * Une wilaya absente du formulaire garde son prix. Retourne le nombre de wilayas dont le prix a changé.
 */
function save_delivery_prices(PDO $pdo, array $desk, array $home): int
{
    $current = delivery_prices($pdo);
    $changed = [];
    foreach (array_keys(WILAYAS) as $code) {
        if (!array_key_exists($code, $desk) && !array_key_exists($code, $home)) {
            continue; // pas dans le formulaire (page ouverte avant l'ajout de cette wilaya, par exemple)
        }
        $p = [
            'desk' => delivery_price_value($desk[$code] ?? null, $code, 'stop desk'),
            'home' => delivery_price_value($home[$code] ?? null, $code, 'home delivery'),
        ];
        if ($p !== $current[$code]) {
            $changed[$code] = $p;
        }
    }
    if (!$changed) {
        return 0;
    }

    $save = $pdo->prepare('INSERT INTO delivery_prices (wilaya, desk_price, home_price) VALUES (?, ?, ?)
                           ON CONFLICT (wilaya) DO UPDATE SET desk_price = excluded.desk_price, home_price = excluded.home_price');
    $pdo->beginTransaction();
    try {
        foreach ($changed as $code => $p) {
            $save->execute([$code, $p['desk'], $p['home']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return count($changed);
}

/** Un prix saisi : nombre entier de 0 à 99999 (espaces autour acceptés), sinon un message pour l'admin. */
function delivery_price_value($raw, int $code, string $kind): int
{
    $text = is_string($raw) ? trim($raw) : '';
    if (!preg_match('/^\d{1,5}$/', $text) || (int) $text > MAX_DELIVERY_PRICE) {
        throw new RuntimeException(wilaya_label($code) . ": the $kind price must be a whole number from 0 to " . MAX_DELIVERY_PRICE . '.');
    }
    return (int) $text;
}
