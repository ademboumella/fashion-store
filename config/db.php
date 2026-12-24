<?php
// ============================================================
//  Connexion à la base de données
//  - En ligne : PostgreSQL (Supabase) si la variable DATABASE_URL existe.
//    Les données (commandes, produits, photos ajoutées) sont alors gardées
//    pour toujours, même quand le serveur Render redémarre.
//  - Sinon : le fichier SQLite data/fashion.db (comme la version Windows).
//  Les deux parlent SQL : le même code PHP marche avec les deux.
// ============================================================
require_once __DIR__ . '/config.php';

/** "pgsql" (Supabase) ou "sqlite" (fichier local). */
function db_driver(): string
{
    global $pdo;
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
}

/** Connexion PostgreSQL à partir de postgresql://utilisateur:motdepasse@hote:port/base */
function db_connect_pgsql(string $url): PDO
{
    $p = parse_url($url);
    if (!$p || empty($p['host']) || empty($p['user'])) {
        throw new RuntimeException('DATABASE_URL is not a valid postgresql:// address.');
    }
    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s;sslmode=require;connect_timeout=10',
        $p['host'],
        $p['port'] ?? 5432,
        ltrim($p['path'] ?? '', '/') ?: 'postgres'
    );
    $pdo = new PDO($dsn, rawurldecode($p['user']), rawurldecode($p['pass'] ?? ''), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // Schéma de test (uniquement pour les essais) ; en ligne, le compte de l'application
    // travaille déjà dans le schéma "fashion".
    $schema = getenv('DB_SCHEMA');
    if ($schema && preg_match('/^[a-z_][a-z0-9_]*$/', $schema)) {
        $pdo->exec('SET search_path TO ' . $schema);
    }
    return $pdo;
}

/** Connexion SQLite (crée le fichier et les tables au premier lancement). */
function db_connect_sqlite(): PDO
{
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
        try {
            $pdo->beginTransaction();
            $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
            $pdo->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo = null;
            @unlink(DB_FILE); // on ne garde pas une base à moitié créée
            throw $e;
        }
    }
    return $pdo;
}

/**
 * Crée le compte administrateur s'il n'y en a encore aucun, avec ADMIN_USER / ADMIN_PASS.
 * Sans ADMIN_PASS (8 caractères minimum), aucun compte n'est créé : la boutique marche,
 * mais personne ne peut entrer dans l'admin avec un mot de passe vide.
 */
function ensure_admin(PDO $pdo): void
{
    if ((int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) {
        return;
    }
    if (strlen(DEFAULT_ADMIN_PASS) < 8) {
        error_log('ADMIN_PASS missing or shorter than 8 characters: admin account not created.');
        return;
    }
    $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?) ON CONFLICT (username) DO NOTHING');
    $stmt->execute([DEFAULT_ADMIN_USER, password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT)]);
}

try {
    $url = getenv('DATABASE_URL');
    $pdo = $url ? db_connect_pgsql($url) : db_connect_sqlite();
} catch (Throwable $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(503);
    die('The shop is temporarily unavailable. Please try again in a minute.');
}
