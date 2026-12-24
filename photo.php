<?php
// Affiche une photo de produit gardée dans la base (table photos).
// Exemple : photo.php?n=1782300000_a1b2c3d4e5f6.jpg
require_once __DIR__ . '/config/db.php';

$name = $_GET['n'] ?? '';
if (!preg_match('/^[0-9]+_[a-f0-9]+\.(jpe?g|png|gif|webp)$/', $name)) {
    http_response_code(404);
    exit;
}

$stmt = $pdo->prepare('SELECT mime, data FROM photos WHERE name = ?');
$stmt->execute([$name]);
$row = $stmt->fetch();
if (!$row) {
    http_response_code(404);
    exit;
}

// PostgreSQL renvoie la photo comme un flux, SQLite comme un texte
$data = is_resource($row['data']) ? stream_get_contents($row['data']) : $row['data'];

header('Content-Type: ' . $row['mime']);
header('Content-Length: ' . strlen($data));
header('Cache-Control: public, max-age=31536000, immutable'); // le nom change à chaque nouvelle photo
header('X-Content-Type-Options: nosniff');
echo $data;
