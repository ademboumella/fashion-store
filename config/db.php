<?php
// ============================================================
//  Connexion à la base de données SQLite
//  -> Plus besoin de XAMPP ni de MySQL : la base est un simple
//     fichier (data/fashion.db) lu directement par PHP (PDO).
// ============================================================
require_once __DIR__ . '/config.php';

function db_create(PDO $pdo): void
{
    // 1. Création des tables
    $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
    // 2. Données de départ (catégories + produits de démonstration)
    $pdo->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
    // 3. Compte administrateur (mot de passe haché, jamais en clair).
    //    Sans ADMIN_PASS (8 caractères minimum), aucun compte n'est créé : la boutique
    //    marche, mais personne ne peut entrer dans l'admin avec un mot de passe vide.
    if (strlen(DEFAULT_ADMIN_PASS) < 8) {
        error_log('ADMIN_PASS manquant ou trop court : compte admin non créé.');
        return;
    }
    $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
    $stmt->execute([DEFAULT_ADMIN_USER, password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT)]);
}

try {
    $isNew = !file_exists(DB_FILE) || filesize(DB_FILE) === 0;
    if ($isNew && !is_dir(dirname(DB_FILE))) {
        mkdir(dirname(DB_FILE), 0777, true);
    }

    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    if ($isNew) {
        $pdo->beginTransaction();
        db_create($pdo);
        $pdo->commit();
    }
} catch (Throwable $e) {
    if (isset($isNew) && $isNew && file_exists(DB_FILE)) {
        $pdo = null;
        @unlink(DB_FILE); // on ne garde pas une base à moitié créée
    }
    http_response_code(500);
    die('Database error: ' . htmlspecialchars($e->getMessage()));
}
