# Fashion Store — Partie 1 (sans XAMPP)

Boutique de vêtements en ligne : **PHP + HTML + CSS + JavaScript + SQL**.
La base de données est maintenant **SQLite** (un simple fichier), donc **XAMPP n'est plus nécessaire**.

---

## 1. Lancer le site (2 clics)

1. Ouvrez le dossier `FashionStore`.
2. Double-cliquez sur **`start.bat`**.
3. Le navigateur s'ouvre sur **http://localhost:8000**.

| Page | Adresse |
|---|---|
| Boutique | http://localhost:8000 |
| Espace admin | http://localhost:8000/admin/login.php |

Les identifiants admin sont ceux définis dans `config/config.php`
(`DEFAULT_ADMIN_USER` / `DEFAULT_ADMIN_PASS`). Ils sont enregistrés **hachés** dans la base.

Pour **arrêter** le site : double-cliquez sur **`stop.bat`**.

> Si Windows affiche « Windows a protégé votre ordinateur » : cliquez sur *Informations complémentaires* → *Exécuter quand même*.
> Si le pare-feu demande l'autorisation pour `nginx` ou `php-cgi` : cliquez sur *Autoriser*.

---

## 2. Ce qui a changé par rapport à la version XAMPP

### Base de données : MySQL (XAMPP) → SQLite
| Avant | Maintenant |
|---|---|
| Il fallait démarrer Apache **et** MySQL dans XAMPP | Un double-clic sur `start.bat` |
| La base était cachée dans `C:\xampp\mysql\data` | La base est le fichier `data/fashion.db` |
| Structure créée à la main dans phpMyAdmin | Structure écrite dans `database/schema.sql`, créée automatiquement |
| `NOW()`, `INSERT IGNORE` (MySQL) | `datetime('now')`, `INSERT OR IGNORE` (SQLite) |

Le code PHP utilise toujours **PDO** et des requêtes **SQL** préparées : seule la ligne de connexion a changé
(`new PDO('sqlite:...')` au lieu de `new PDO('mysql:...')`).

### Nouvelle structure de la base
- `categories`, `sub_categories`, `products`, `product_sizes` : comme avant.
- `admins` : les comptes admin (mot de passe haché avec `password_hash`).
- `orders` : **une commande = un client** (avant : une ligne par article).
- `order_items` : les articles de chaque commande (nom et prix copiés pour garder l'historique).

### Améliorations UI / UX
- Nouveau design moderne et **responsive** (téléphone, tablette, PC).
- En-tête commun avec **compteur du panier** sur toutes les pages.
- Recherche, tri par prix, filtres par type, badges « Plus que X », « Épuisé ».
- Page produit : choix de taille avec stock affiché, boutons − / +, **« Acheter maintenant »**, produits similaires.
- Panier : modifier la quantité, **retirer un article**, étapes Panier → Livraison → Confirmation,
  calcul du prix de livraison en direct, messages d'erreur sous chaque champ, adresse demandée pour la livraison à domicile.
- **Page de confirmation** avec le numéro de commande (au lieu d'un `alert()`).
- Notifications élégantes (toasts) à la place des `alert()`.
- Admin : menu latéral, statistiques (chiffre d'affaires, stock faible), page **Commandes** avec filtres
  (New, Confirmed, Shipped, Delivered, Cancelled), fiche détaillée de chaque commande, aperçu de la photo avant envoi,
  modification complète d'un produit (titre, description, catégorie, photo, prix, stock).

### Corrections et sécurité
- Le stock est **vérifié** avant d'ajouter au panier et avant de valider la commande (plus de stock négatif).
- Annuler une commande **remet les pièces en stock** ; la réactiver les reprend.
- Tous les textes affichés sont échappés (`htmlspecialchars`) → protection **XSS**.
- Jeton **CSRF** sur tous les formulaires ; suppressions en `POST` (plus de lien « delete » en `GET`).
- Mot de passe admin **haché** dans la base (avant : écrit en clair dans `login.php`).
- Vérification du type de fichier lors de l'envoi d'une photo.
- Suppression de `process_order.php` (fichier de débogage qui affichait `print_r($_POST)`),
  et du script cassé à la fin de `product.php`.
- Les dossiers `data`, `config`, `database`… ne sont pas accessibles depuis le navigateur.

---

## 3. Organisation des fichiers

```
FashionStore/
├── start.bat / stop.bat     ← démarrer / arrêter
├── index.php                ← écran d'accueil (vidéo)
├── home.php                 ← liste des produits
├── product.php              ← fiche produit
├── cart.php                 ← panier + formulaire de livraison
├── add_to_cart.php, cart_update.php, process_cart_order.php, order_success.php
├── admin/                   ← espace administrateur
├── includes/                ← en-tête, pied de page, fonctions communes
├── config/                  ← réglages + connexion à la base
├── database/schema.sql      ← structure des tables (SQL)
├── database/seed.sql        ← produits de départ
├── data/fashion.db          ← LA BASE DE DONNÉES (créée au 1er lancement)
├── assets/                  ← CSS, JavaScript, images, vidéo
├── php/                     ← PHP officiel (php.net), portable
└── server/nginx/            ← serveur web officiel (nginx.org), portable
```

---

## 4. Questions fréquentes

**Remettre la boutique à zéro ?** Arrêtez le site, supprimez `data/fashion.db`, relancez `start.bat`.

**Voir le contenu de la base ?** Ouvrez `data/fashion.db` avec le logiciel gratuit *DB Browser for SQLite*.

**Le port 8000 est déjà utilisé ?** Remplacez `8000` par `8080` dans `server/nginx/conf/nginx.conf` et dans `start.bat`.
