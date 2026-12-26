<?php
// ============================================================
//  Fichier commun : inclus en haut de chaque page.
//  Démarre la session, ouvre la base et définit les fonctions utiles.
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/colors.php';

/** Échappe un texte avant de l'afficher dans le HTML (protection XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Formate un prix : 5500 -> "5,500 DZD" */
function money($amount): string
{
    return number_format((int) $amount, 0, '.', ',') . ' DZD';
}

/** Redirige vers une autre page et arrête le script. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Message affiché une seule fois sur la page suivante (remplace les alert()). */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Jeton CSRF : empêche un autre site d'envoyer des formulaires à notre place. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Invalid form token. Please go back and try again.');
    }
}

/** Nombre total d'articles dans le panier. */
function cart_count(): int
{
    $n = 0;
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $n += (int) $item['quantity'];
    }
    return $n;
}

/**
 * Stock disponible pour un produit, une taille et, si le produit a des couleurs, une couleur.
 * Produit à couleurs sans couleur choisie (ou couleur d'un autre produit) : 0.
 */
function stock_for(PDO $pdo, int $productId, string $size, int $colorId = 0): int
{
    if ($colorId > 0) {
        $stmt = $pdo->prepare('SELECT cs.quantity FROM color_stock cs JOIN product_colors pc ON pc.id = cs.color_id
                               WHERE pc.id = ? AND pc.product_id = ? AND cs.size = ?');
        $stmt->execute([$colorId, $productId, $size]);
        return (int) $stmt->fetchColumn();
    }
    if (product_has_colors($pdo, $productId)) {
        return 0; // il faut choisir une couleur
    }
    $stmt = $pdo->prepare('SELECT quantity FROM product_sizes WHERE product_id = ? AND size = ?');
    $stmt->execute([$productId, $size]);
    return (int) $stmt->fetchColumn();
}

/**
 * Formulaire plus gros que post_max_size (par exemple beaucoup de photos d'un coup) :
 * PHP ignore alors TOUT (champs et photos). On le détecte pour afficher un message clair
 * au lieu de « Invalid form token ».
 */
function post_too_big(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && empty($_POST) && empty($_FILES)
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

/**
 * INSERT ... RETURNING id : renvoie l'id de la ligne ajoutée (SQLite et PostgreSQL).
 * closeCursor() termine la requête, sinon SQLite refuse ensuite de valider la transaction.
 */
function insert_id(PDO $pdo, string $sql, array $params): int
{
    $stmt = $pdo->prepare($sql . ' RETURNING id');
    $stmt->execute($params);
    $id = (int) $stmt->fetchColumn();
    $stmt->closeCursor();
    return $id;
}

/**
 * Message d'erreur à montrer : nos messages (RuntimeException) oui,
 * mais jamais le détail technique d'une erreur de base de données.
 */
function error_text(Throwable $e, string $fallback = 'Something went wrong. Please try again.'): string
{
    return ($e instanceof RuntimeException && !($e instanceof PDOException)) ? $e->getMessage() : $fallback;
}

/** Nom d'une catégorie dans l'adresse : "Women" -> "women" (accents et lettres arabes gardés). */
function cat_slug(string $name): string
{
    return mb_strtolower(trim($name), 'UTF-8');
}

/**
 * Toutes les catégories avec leurs types (sous-catégories), dans l'ordre de création.
 * [ ['id'=>1, 'name'=>'Men', 'subs'=>[ ['id'=>1, 'name'=>'T-Shirts'], … ]], … ]
 * Gérées par l'admin dans admin/categories.php.
 */
function load_categories(PDO $pdo): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cats = [];
    foreach ($pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll() as $c) {
        $cats[(int) $c['id']] = ['id' => (int) $c['id'], 'name' => $c['name'], 'subs' => []];
    }
    foreach ($pdo->query('SELECT id, category_id, name FROM sub_categories ORDER BY id')->fetchAll() as $s) {
        if (isset($cats[(int) $s['category_id']])) {
            $cats[(int) $s['category_id']]['subs'][] = ['id' => (int) $s['id'], 'name' => $s['name']];
        }
    }
    return $cache = array_values($cats);
}

/**
 * Adresse d'une photo de produit.
 * - Les photos de départ sont des fichiers dans assets/images (livrés avec le site).
 * - Les photos ajoutées par l'admin sont gardées DANS la base (table photos) :
 *   elles ne disparaissent pas quand le serveur en ligne redémarre. photo.php les affiche.
 * $prefix = '../' depuis le dossier admin.
 */
function photo_url(?string $name, string $prefix = ''): string
{
    $name = (string) $name;
    if ($name === '') {
        return '';
    }
    if (is_file(__DIR__ . '/../assets/images/' . basename($name))) {
        return $prefix . 'assets/images/' . rawurlencode($name);
    }
    return $prefix . 'photo.php?n=' . rawurlencode($name);
}

/**
 * Enregistre une photo envoyée dans la table photos et retourne son nom.
 * Les grandes photos (téléphone) sont réduites à 1400 px et compressées en JPEG
 * pour que la base reste petite (si l'extension GD est disponible).
 */
function store_photo(PDO $pdo, string $tmpFile, string $ext): string
{
    $bytes = file_get_contents($tmpFile);
    $mime  = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
              'webp' => 'image/webp', 'gif' => 'image/gif'][$ext] ?? 'application/octet-stream';

    if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($bytes)) !== false) {
        // Photo prise au téléphone : on la remet à l'endroit (info EXIF)
        if ($ext === 'jpg' || $ext === 'jpeg') {
            $exif = function_exists('exif_read_data') ? @exif_read_data($tmpFile) : false;
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle !== 0 && ($rotated = imagerotate($img, $angle, 0)) !== false) {
                $img = $rotated;
            }
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, 1400 / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // fond blanc (PNG transparents)
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($out, null, 85);
        $bytes = ob_get_clean();
        $ext = 'jpg';
        $mime = 'image/jpeg';
    }

    $name = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $stmt = $pdo->prepare('INSERT INTO photos (name, mime, data) VALUES (?, ?, ?)');
    $stmt->bindValue(1, $name);
    $stmt->bindValue(2, $mime);
    $stmt->bindValue(3, $bytes, PDO::PARAM_LOB);
    $stmt->execute();
    return $name;
}

/** Supprime une photo ajoutée (les photos de départ, dans assets/images, ne sont pas touchées). */
function delete_photo(PDO $pdo, ?string $name): void
{
    if ($name) {
        $pdo->prepare('DELETE FROM photos WHERE name = ?')->execute([$name]);
    }
}

/**
 * Prix de livraison selon la wilaya et le type (même règle que dans script.js).
 * Le serveur recalcule toujours le prix : on ne fait jamais confiance au navigateur.
 */
function shipping_cost(int $wilaya, string $type): int
{
    $home = ($type === 'home');
    if ($wilaya === 16) return $home ? 400 : 250;
    if (in_array($wilaya, [9, 15, 35, 42], true)) return $home ? 500 : 350;
    if (in_array($wilaya, [11, 33, 37, 45, 47, 52, 53, 56, 57, 58], true)) return $home ? 950 : 700;
    return $home ? 700 : 450;
}

/** Classe CSS d'un badge de statut de commande. */
function status_class(string $status): string
{
    return 'status-' . strtolower($status);
}
