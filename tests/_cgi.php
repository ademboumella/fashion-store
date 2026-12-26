<?php
// ============================================================
//  Lancer une page du site SANS serveur ni réseau : php-cgi reçoit la requête
//  dans ses variables d'environnement et sur son entrée standard (ce PC bloque
//  parfois les connexions locales). Le cookie de session est gardé d'une
//  requête à l'autre, comme dans un navigateur.
//  À inclure après _db.php, use_test_db() et includes/bootstrap.php.
// ============================================================

$GLOBALS['__cookies'] = [];

/** Programme php-cgi (à côté du php.exe qui lance les tests). */
function cgi_exe(): string
{
    $exe = getenv('FASHION_PHP_CGI') ?: dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'php-cgi.exe';
    if (!is_file($exe)) {
        throw new Exception("php-cgi not found: $exe");
    }
    return $exe;
}

/** ['colors' => ['n1' => ['name' => 'Black']]] -> ['colors[n1][name]' => 'Black'] */
function cgi_flatten(array $fields, string $prefix = ''): array
{
    $out = [];
    foreach ($fields as $k => $v) {
        $name = $prefix === '' ? (string) $k : $prefix . '[' . $k . ']';
        if (is_array($v)) {
            $out += cgi_flatten($v, $name);
        } else {
            $out[$name] = (string) $v;
        }
    }
    return $out;
}

/**
 * Lance $path (ex. 'admin/login.php' ou 'product.php?id=3') comme une vraie requête.
 * $files : ['product_image' => png_file(), 'color_image[n1]' => png_file()]
 * $ini   : réglages PHP pour cette requête seulement (ex. ['post_max_size' => '1K']).
 * Retourne ['status' => 200, 'location' => ?string, 'body' => '…', 'stderr' => '…'].
 */
function cgi_raw(string $method, string $path, array $fields = [], array $files = [], array $ini = []): array
{
    $root = realpath(__DIR__ . '/..');
    [$script, $query] = array_pad(explode('?', $path, 2), 2, '');
    $file = realpath($root . '/' . $script);
    if ($file === false) {
        throw new Exception("no such page: $script");
    }

    $body = '';
    $type = '';
    if ($method === 'POST') {
        if ($files) {
            $boundary = '----fashiontest' . bin2hex(random_bytes(8));
            $type = 'multipart/form-data; boundary=' . $boundary;
            foreach (cgi_flatten($fields) as $name => $value) {
                $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
            }
            foreach ($files as $name => $f) {
                $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$name\"; filename=\"{$f['name']}\"\r\n"
                       . "Content-Type: {$f['type']}\r\n\r\n{$f['content']}\r\n";
            }
            $body .= "--$boundary--\r\n";
        } else {
            $type = 'application/x-www-form-urlencoded';
            $body = http_build_query($fields);
        }
    }

    $cookies = [];
    foreach ($GLOBALS['__cookies'] as $k => $v) {
        $cookies[] = "$k=$v";
    }
    $env = [
        'GATEWAY_INTERFACE' => 'CGI/1.1', 'SERVER_PROTOCOL' => 'HTTP/1.1', 'SERVER_SOFTWARE' => 'fashion-tests',
        'REQUEST_METHOD' => $method, 'SCRIPT_FILENAME' => $file, 'SCRIPT_NAME' => '/' . $script,
        'REQUEST_URI' => '/' . $path, 'QUERY_STRING' => $query, 'DOCUMENT_ROOT' => $root,
        'SERVER_NAME' => '127.0.0.1', 'SERVER_PORT' => '80', 'HTTP_HOST' => '127.0.0.1', 'REMOTE_ADDR' => '127.0.0.1',
        'REDIRECT_STATUS' => '200', 'HTTP_COOKIE' => implode('; ', $cookies),
        'CONTENT_TYPE' => $type, 'CONTENT_LENGTH' => (string) strlen($body),
    ];
    foreach (['SystemRoot', 'PATH', 'TEMP', 'TMP', 'FASHION_DB_PATH', 'DATABASE_URL', 'DB_SCHEMA', 'ADMIN_USER', 'ADMIN_PASS'] as $k) {
        $v = getenv($k);
        if ($v !== false) {
            $env[$k] = $v;
        }
    }

    // Comme en ligne (Dockerfile) : les erreurs ne s'affichent pas dans la page, elles vont au journal (stderr)
    $ini += ['display_errors' => '0', 'log_errors' => '1'];
    $cmd = [cgi_exe(), '-c', php_ini_loaded_file()];
    foreach ($ini as $k => $v) {
        $cmd[] = '-d';
        $cmd[] = "$k=$v";
    }
    $out = tempnam(sys_get_temp_dir(), 'cgo');
    $err = tempnam(sys_get_temp_dir(), 'cge');
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $out, 'w'], 2 => ['file', $err, 'w']], $pipes, $root, $env);
    if (!is_resource($proc)) {
        throw new Exception('php-cgi did not start');
    }
    fwrite($pipes[0], $body);
    fclose($pipes[0]);
    proc_close($proc);
    $raw    = (string) file_get_contents($out);
    $stderr = trim((string) file_get_contents($err));
    @unlink($out);
    @unlink($err);

    [$head, $html] = array_pad(explode("\r\n\r\n", $raw, 2), 2, '');
    $status   = 200;
    $location = null;
    foreach (explode("\r\n", $head) as $line) {
        if (preg_match('/^Status: (\d{3})/i', $line, $m)) {
            $status = (int) $m[1];
        } elseif (preg_match('/^Location: (.*)$/i', $line, $m)) {
            $location = trim($m[1]);
        } elseif (preg_match('/^Set-Cookie: ([^=;]+)=([^;]*)/i', $line, $m)) {
            $GLOBALS['__cookies'][$m[1]] = $m[2];
        }
    }
    return ['status' => $status, 'location' => $location, 'body' => $html, 'stderr' => $stderr];
}

/** Comme cgi_raw(), mais échoue si PHP a écrit un avertissement ou une erreur. */
function cgi(string $method, string $path, array $fields = [], array $files = [], array $ini = []): array
{
    $r = cgi_raw($method, $path, $fields, $files, $ini);
    if ($r['stderr'] !== '') {
        throw new Exception("PHP wrote to stderr for $method $path: " . substr($r['stderr'], 0, 600));
    }
    return $r;
}

/** Nouveau « navigateur » : oublie le cookie de session. */
function cgi_reset(): void
{
    $GLOBALS['__cookies'] = [];
}

/** Jeton CSRF d'un formulaire de la page. */
function csrf_of(string $html): string
{
    if (!preg_match('/name="csrf" value="([0-9a-f]+)"/', $html, $m)) {
        throw new Exception('no csrf token in the page');
    }
    return $m[1];
}

/** Messages (toasts) d'une page : ['success: Product updated.', …] */
function toasts(string $html): array
{
    preg_match_all('/<div class="toast toast-(\w+)">(.*?)<\/div>/s', $html, $m, PREG_SET_ORDER);
    return array_map(fn ($x) => $x[1] . ': ' . html_entity_decode($x[2], ENT_QUOTES, 'UTF-8'), $m);
}

/** La page comme arbre HTML, pour y chercher des éléments avec XPath. */
function dom(string $html): DOMXPath
{
    $doc  = new DOMDocument();
    $prev = libxml_use_internal_errors(true); // balises HTML5 inconnues de libxml : sans importance ici
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    return new DOMXPath($doc);
}

/** Les champs <input name="$name"> de la page : une liste d'attributs (['value' => '…', 'disabled' => '', …]). */
function inputs(DOMXPath $x, string $name): array
{
    $out = [];
    foreach ($x->query('//input[@name="' . $name . '"]') as $input) {
        $attrs = [];
        foreach ($input->attributes as $a) {
            $attrs[$a->name] = $a->value;
        }
        $out[] = $attrs;
    }
    return $out;
}

/**
 * Remplace la session du « navigateur » de test (pour simuler un panier d'avant une mise à jour).
 * Format de session PHP « php » : nom|valeur_sérialisée, à la suite.
 */
function cgi_session_write(array $data): void
{
    $sid = $GLOBALS['__cookies'][session_name()] ?? '';
    if (!preg_match('/^[A-Za-z0-9,-]+$/', $sid)) {
        throw new Exception('no session cookie yet');
    }
    if (ini_get('session.serialize_handler') !== 'php') {
        throw new Exception('unexpected session.serialize_handler');
    }
    $file = rtrim((string) ini_get('session.save_path'), '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $sid;
    if (!is_file($file)) {
        throw new Exception("session file not found: $file");
    }
    $raw = '';
    foreach ($data as $k => $v) {
        $raw .= $k . '|' . serialize($v);
    }
    file_put_contents($file, $raw);
}

/** Se connecter à l'admin avec le compte de test (ADMIN_USER / ADMIN_PASS de la base de test). */
function admin_login(): void
{
    $page = cgi('GET', 'admin/login.php');
    $r = cgi('POST', 'admin/login.php', [
        'csrf' => csrf_of($page['body']), 'username' => getenv('ADMIN_USER'), 'password' => getenv('ADMIN_PASS'),
    ]);
    eq([$r['status'], $r['location']], [302, 'dashboard.php'], 'admin login');
}
