<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (!empty($_SESSION['admin_logged_in'])) {
    redirect('dashboard.php');
}

$error = '';
$username = '';

// Premier passage : crée le compte admin avec ADMIN_USER / ADMIN_PASS (s'il n'existe pas encore)
ensure_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Les identifiants sont vérifiés dans la table `admins` (mot de passe haché)
    $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user']      = $admin['username'];
        redirect('dashboard.php');
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin login — <?= e(STORE_NAME) ?></title>
    <link rel="icon" href="../favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="../assets/brand/apple-touch-icon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="login-body">
    <div class="login-card">
        <span class="logo logo-mark"><img src="../assets/brand/logo-mark.png?v=<?= ASSET_VERSION ?>" alt="<?= e(STORE_NAME) ?>" width="64" height="64"></span>
        <h1 class="login-title">Admin sign in</h1>
        <p class="muted">Manage products, stock and orders.</p>

        <?php if ($error): ?>
            <div class="notice notice-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="form">
            <?= csrf_field() ?>
            <div class="field">
                <label class="label" for="username">Username</label>
                <input type="text" id="username" name="username" class="input" required autofocus autocomplete="username" value="<?= e($username) ?>">
            </div>
            <div class="field">
                <label class="label" for="password">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" class="input" required autocomplete="current-password">
                    <button type="button" class="password-toggle" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.textContent=p.type==='password'?'Show':'Hide';">Show</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Sign in</button>
        </form>

        <a href="../home.php" class="back-link">← Back to shop</a>
    </div>
</body>
</html>
