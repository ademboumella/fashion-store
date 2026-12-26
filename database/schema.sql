-- ============================================================
--  FASHION STORE — Structure de la base de données (SQLite)
--  Ce fichier est exécuté automatiquement au premier lancement
--  (voir config/db.php). Aucun serveur MySQL / XAMPP n'est requis.
-- ============================================================

PRAGMA foreign_keys = ON;

-- Administrateurs (mot de passe stocké haché avec password_hash)
CREATE TABLE IF NOT EXISTS admins (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    created_at    TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);

-- Catégories principales : Men, Women
CREATE TABLE IF NOT EXISTS categories (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT    NOT NULL UNIQUE COLLATE NOCASE
);

-- Sous-catégories : T-Shirts, Pants, Shoes (rattachées à une catégorie)
CREATE TABLE IF NOT EXISTS sub_categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
    name        TEXT    NOT NULL COLLATE NOCASE,
    UNIQUE (category_id, name)
);

-- Produits
CREATE TABLE IF NOT EXISTS products (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    sub_category_id INTEGER NOT NULL REFERENCES sub_categories(id),
    title           TEXT    NOT NULL,
    description     TEXT    NOT NULL DEFAULT '',
    price           INTEGER NOT NULL CHECK (price >= 0),
    image           TEXT    NOT NULL,
    is_featured     INTEGER NOT NULL DEFAULT 0,
    created_at      TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);

-- Stock par taille (S, M, L, XL)
CREATE TABLE IF NOT EXISTS product_sizes (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    size       TEXT    NOT NULL,
    quantity   INTEGER NOT NULL DEFAULT 0 CHECK (quantity >= 0),
    UNIQUE (product_id, size)
);

-- Couleurs d'un produit (facultatives) : nom, pastille #rrggbb, photo ('' = photo du produit).
-- Avec des couleurs, product_sizes garde le TOTAL par taille (somme des couleurs).
CREATE TABLE IF NOT EXISTS product_colors (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    name       TEXT    NOT NULL,
    hex        TEXT    NOT NULL DEFAULT '#000000',
    image      TEXT    NOT NULL DEFAULT '',
    position   INTEGER NOT NULL DEFAULT 0,
    UNIQUE (product_id, name)
);

-- Stock par couleur et par taille
CREATE TABLE IF NOT EXISTS color_stock (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    color_id INTEGER NOT NULL REFERENCES product_colors(id) ON DELETE CASCADE,
    size     TEXT    NOT NULL,
    quantity INTEGER NOT NULL DEFAULT 0 CHECK (quantity >= 0),
    UNIQUE (color_id, size)
);

-- Commandes (une commande = un client + une livraison)
CREATE TABLE IF NOT EXISTS orders (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_name  TEXT    NOT NULL,
    phone          TEXT    NOT NULL,
    wilaya         TEXT    NOT NULL,
    commune        TEXT    NOT NULL,
    address        TEXT    NOT NULL DEFAULT '',
    shipping_type  TEXT    NOT NULL CHECK (shipping_type IN ('desk','home')),
    shipping_cost  INTEGER NOT NULL DEFAULT 0,
    products_total INTEGER NOT NULL DEFAULT 0,
    total_price    INTEGER NOT NULL DEFAULT 0,
    status         TEXT    NOT NULL DEFAULT 'New'
                   CHECK (status IN ('New','Confirmed','Shipped','Delivered','Cancelled')),
    order_date     TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);

-- Lignes de commande (les articles d'une commande)
-- product_title / unit_price sont copiés pour garder l'historique
-- même si le produit est supprimé plus tard.
CREATE TABLE IF NOT EXISTS order_items (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id      INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id    INTEGER REFERENCES products(id) ON DELETE SET NULL,
    product_title TEXT    NOT NULL,
    chosen_size   TEXT    NOT NULL,
    quantity      INTEGER NOT NULL CHECK (quantity > 0),
    unit_price    INTEGER NOT NULL,
    chosen_color  TEXT    NOT NULL DEFAULT '' -- couleur choisie ('' = produit sans couleur)
);

-- Photos ajoutées par l'admin (gardées dans la base, pas sur le disque)
CREATE TABLE IF NOT EXISTS photos (
    name       TEXT PRIMARY KEY,
    mime       TEXT NOT NULL,
    data       BLOB NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

-- Prix de livraison par wilaya (Admin > Delivery), en DZD ; 0 = livraison gratuite.
-- Une wilaya sans ligne garde son prix par défaut (voir includes/delivery.php).
CREATE TABLE IF NOT EXISTS delivery_prices (
    wilaya      INTEGER PRIMARY KEY,
    desk_price  INTEGER NOT NULL CHECK (desk_price BETWEEN 0 AND 99999),
    home_price  INTEGER NOT NULL CHECK (home_price BETWEEN 0 AND 99999)
);

CREATE INDEX IF NOT EXISTS idx_products_sub   ON products(sub_category_id);
CREATE INDEX IF NOT EXISTS idx_sizes_product  ON product_sizes(product_id);
CREATE INDEX IF NOT EXISTS idx_items_order    ON order_items(order_id);
CREATE INDEX IF NOT EXISTS idx_orders_status  ON orders(status);
