<?php
// ============================================================
//  Réglages généraux de l'application
// ============================================================

// Nom de la boutique (affiché dans les titres)
const STORE_NAME = 'Fashion with Adem';

// Fichier de la base SQLite (créé automatiquement s'il n'existe pas)
// FASHION_DB_PATH permet de le déplacer (utile pour la version application).
define('DB_FILE', getenv('FASHION_DB_PATH') ?: ($_SERVER['FASHION_DB_PATH'] ?? __DIR__ . '/../data/fashion.db'));

// Dossier où sont enregistrées les images des produits
define('UPLOAD_DIR', __DIR__ . '/../assets/images/');

// Compte administrateur créé au tout premier lancement.
// Version en ligne : le nom et le mot de passe ne sont PAS dans le code,
// ils viennent des variables d'environnement ADMIN_USER et ADMIN_PASS
// (saisies dans Render > Environment). Le mot de passe est enregistré HACHÉ.
define('DEFAULT_ADMIN_USER', getenv('ADMIN_USER') ?: 'admin');
define('DEFAULT_ADMIN_PASS', (string) getenv('ADMIN_PASS'));

// Tailles gérées par la boutique
const SIZES = ['S', 'M', 'L', 'XL'];

// Statuts possibles d'une commande
const ORDER_STATUSES = ['New', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];

// Change ce numéro quand tu modifies le CSS/JS : le navigateur rechargera les fichiers
const ASSET_VERSION = '3.4';
