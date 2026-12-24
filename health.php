<?php
// Petite page de contrôle : "ok" si le site ET la base répondent.
// Visitée automatiquement toutes les 10 minutes pour que le site gratuit ne s'endorme pas.
require_once __DIR__ . '/config/db.php';

header('Content-Type: text/plain');
header('Cache-Control: no-store');
echo (int) $pdo->query('SELECT 1')->fetchColumn() === 1 ? 'ok' : 'db?';
