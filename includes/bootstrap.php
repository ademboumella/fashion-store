<?php
// ============================================================
//  Fichier commun : inclus en haut de chaque page.
//  Démarre la session, ouvre la base et définit les fonctions utiles.
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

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

/** Stock disponible pour un produit et une taille. */
function stock_for(PDO $pdo, int $productId, string $size): int
{
    $stmt = $pdo->prepare('SELECT quantity FROM product_sizes WHERE product_id = ? AND size = ?');
    $stmt->execute([$productId, $size]);
    return (int) $stmt->fetchColumn();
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
