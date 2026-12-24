<?php
// Changer le statut d'une commande ou la supprimer (toujours en POST + jeton CSRF)
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('orders.php');
}
csrf_check();

$id     = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) {
    flash('error', 'Order not found.');
    redirect('orders.php');
}

$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();

/** Ajoute (+1) ou retire (-1) les pièces de la commande dans le stock. */
function move_stock(PDO $pdo, array $items, int $direction): void
{
    $up = $pdo->prepare('UPDATE product_sizes SET quantity = quantity + ? WHERE product_id = ? AND size = ?');
    foreach ($items as $it) {
        if ($it['product_id']) {
            $up->execute([$direction * (int) $it['quantity'], $it['product_id'], $it['chosen_size']]);
        }
    }
}

try {
    $pdo->beginTransaction();

    if ($action === 'status') {
        $new = $_POST['status'] ?? '';
        if (!in_array($new, ORDER_STATUSES, true)) {
            throw new RuntimeException('Unknown status.');
        }
        $was_cancelled = $order['status'] === 'Cancelled';
        if (!$was_cancelled && $new === 'Cancelled') {
            move_stock($pdo, $items, +1);       // annulation : on remet en stock
        } elseif ($was_cancelled && $new !== 'Cancelled') {
            move_stock($pdo, $items, -1);       // réactivation : on reprend le stock
        }
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$new, $id]);
        $pdo->commit();
        flash('success', "Order #$id is now $new.");
        redirect('order_view.php?id=' . $id);
    }

    if ($action === 'delete') {
        if ($order['status'] !== 'Cancelled' && $order['status'] !== 'Delivered') {
            move_stock($pdo, $items, +1);       // commande pas livrée : les pièces reviennent
        }
        $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]); // order_items supprimés en cascade
        $pdo->commit();
        flash('success', "Order #$id deleted.");
        redirect('orders.php');
    }

    throw new RuntimeException('Unknown action.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Le stock ne peut pas devenir négatif (CHECK quantity >= 0)
    //  SQLite écrit « CHECK constraint failed », PostgreSQL « violates check constraint »
    $msg = stripos($e->getMessage(), 'check constraint') !== false ? 'Not enough stock to re-activate this order.'
         : error_text($e);
    error_log('manage_order: ' . $e->getMessage());
    flash('error', $msg);
    redirect('order_view.php?id=' . $id);
}
