<?php
// Protection des pages admin : seul un administrateur connecté peut entrer.
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/_layout.php';

if (empty($_SESSION['admin_logged_in'])) {
    redirect('login.php');
}
