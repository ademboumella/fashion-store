<?php
// ============================================================
//  Mini outil de test, sans bibliothèque.
//  Lancer un fichier : php tests/notifications_test.php
//  Chaque test affiche PASS ou FAIL ; la dernière ligne dit
//  « ALL PASSED » (code de sortie 0) ou « N FAILED » (code 1).
// ============================================================

$GLOBALS['__tests'] = 0;
$GLOBALS['__fails'] = 0;

function test(string $name, callable $fn): void
{
    $GLOBALS['__tests']++;
    try {
        $fn();
        echo "PASS $name\n";
    } catch (Throwable $e) {
        $GLOBALS['__fails']++;
        echo "FAIL $name — " . $e->getMessage() . "\n";
    }
}

function eq($actual, $expected, string $what = ''): void
{
    if ($actual !== $expected) {
        throw new Exception(($what !== '' ? "$what: " : '') . 'expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true));
    }
}

function ok(bool $condition, string $what): void
{
    if (!$condition) {
        throw new Exception($what);
    }
}

function done(): void
{
    $fails = $GLOBALS['__fails'];
    echo $fails === 0 ? "ALL PASSED ({$GLOBALS['__tests']} tests)\n" : "$fails FAILED\n";
    exit($fails === 0 ? 0 : 1);
}

/**
 * Base SQLite neuve (dans le dossier temporaire) que config/db.php va créer.
 * À appeler AVANT de charger includes/bootstrap.php. Supprimée à la fin.
 */
function use_temp_db(): string
{
    $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fashion-test-' . getmypid() . '-' . bin2hex(random_bytes(3)) . '.db';
    putenv('FASHION_DB_PATH=' . $file);
    register_shutdown_function(function () use ($file) {
        $GLOBALS['pdo'] = null; // fermer la base avant de la supprimer (Windows)
        gc_collect_cycles();
        @unlink($file);
    });
    return $file;
}
