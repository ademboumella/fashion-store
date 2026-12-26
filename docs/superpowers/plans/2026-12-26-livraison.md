# Prix de livraison modifiables — plan de réalisation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** L'admin change les prix de livraison par wilaya (stop desk / domicile) ; le panier et la
commande les utilisent ; wilayas 49–58 aux numéros officiels.

**Architecture:** La liste des wilayas passe du JS au PHP (`includes/wilayas.php`). Les prix
enregistrés vivent dans la table `delivery_prices` ; une wilaya sans ligne garde le prix d'avant
(`default_delivery_price`). Le panier reçoit prix et communes dans les `<option>` de la wilaya ; le
serveur recalcule avec `shipping_cost($pdo, …)`.

**Tech Stack:** PHP 8.3 sans bibliothèque, PDO SQLite (local, tests) / PostgreSQL 17 (Supabase, en ligne), JS sans framework.

**Spec:** docs/superpowers/specs/2026-12-26-livraison-design.md

## Global Constraints

- Même SQL SQLite / PostgreSQL ; upsert `INSERT … ON CONFLICT (wilaya) DO UPDATE SET x = excluded.x`.
- Migration en ligne additive (table vide + `GRANT SELECT, INSERT, UPDATE … TO fashion_app`), demandée avant ; push sur main demandé avant.
- Textes du site en anglais, toujours `e()` ; commentaires du code en français.
- Prix : entier 0 à 99999 (`MAX_DELIVERY_PRICE`), en DZD ; 0 = « Free ».
- Numéros officiels : 49 Timimoun, 50 Bordj Badji Mokhtar, 51 Ouled Djellal, 52 Béni Abbès, 53 In Salah, 54 In Guezzam, 55 Touggourt, 56 Djanet, 57 El M'Ghair, 58 El Meniaa.
- Tests : `$PHP` = `C:/FashionStore/php/php.exe -c <scratchpad>/livraison/test.ini` (SQLite + php-cgi, sans réseau). Jamais `TEST_PG_SCHEMA` sur ce PC (Avast) : le SQL PostgreSQL se vérifie avec l'outil Supabase sur un schéma de test.
- Les 3 tests couleurs sont gardés par Avast (absents du disque, skip-worktree) : ne pas les recréer ; commits par chemin, jamais `-a`.
- `ASSET_VERSION` → `'3.4'`.

## Review Focus

1. Téléphone 320–375 px : page « Delivery » (lignes, bouton collé en bas) et barre du menu admin avec une icône de plus, sans débordement → Task 4, navigateur.
2. Retour au panier après une erreur (wilaya gardée) : communes remplies, total juste → Task 3 `error keeps the wilaya` + navigateur.
3. Valeur fausse envoyée malgré le navigateur (vide, lettres, négatif, décimal, > 99999) : rien ne change, message clair → Task 1 `bad price saves nothing`, Task 2 `bad value shows an error`.
4. PostgreSQL : upsert avec des paramètres texte (comme PDO), CHECK, droits de `fashion_app` → Task 4, schéma de test Supabase.
5. Commandes passées en ligne avec les anciens numéros 49–58 avant la mise en ligne → Task 4 : recompter juste avant le push.

---

### Task 1: Wilayas officielles et prix enregistrés

**Files:**
- Create: `includes/wilayas.php`, `includes/delivery.php`, `database/migrations/2026-12-26-livraison.sql`, `tests/delivery_test.php`
- Modify: `includes/bootstrap.php`, `process_cart_order.php`, `database/schema.sql`, `database/schema-postgres.sql`

**Interfaces:**
- Produces: `WILAYAS` (clés 1..58 → `['name' => string, 'communes' => list<string>]`) ; `wilaya_label(int $code): string` ;
  `MAX_DELIVERY_PRICE = 99999` ; `default_delivery_price(int $wilaya): array` (`['desk' => int, 'home' => int]`) ;
  `delivery_prices(PDO $pdo): array` (toutes les wilayas de `WILAYAS`, même forme) ;
  `save_delivery_prices(PDO $pdo, array $desk, array $home): int` ; `shipping_cost(PDO $pdo, int $wilaya, string $type): int`.

- [ ] **Step 1: Write the failing tests** `tests/delivery_test.php` (base neuve via `use_test_db()`) :
  - `58 wilayas with official numbers` : `array_keys(WILAYAS) === range(1, 58)` ; noms 49–58 comme ci-dessus ; `[1]` Adrar, `[16]` Alger, `[31]` Oran, `[48]` Relizane.
  - `communes followed their wilaya` : chaque wilaya ≥ 1 commune non vide ; `[53]` `['In Salah', 'Foggaret Ezzaouia']`, `[57]` `["El M'Ghair", 'Djamaa']`, `[49]` `['Timimoun', 'Aougrout']`, `[50]` `['Bordj Badji Mokhtar']`.
  - `labels` : `wilaya_label(5) === '05 - Batna'`, `wilaya_label(57) === "57 - El M'Ghair"`.
  - `same place, same price as before` : l'ancienne règle copiée dans le test + nouveau → ancien numéro `[49=>54, 50=>52, 52=>53, 53=>57, 54=>58, 57=>49, 58=>50]` (sinon le même) ; pour les 58 : `default_delivery_price($n) === old_rule($old[$n] ?? $n)`.
  - `empty table gives the defaults` : `delivery_prices($pdo)` = les 58 défauts ; `shipping_cost($pdo, 16, 'desk') === 250`, `'home'` → 400.
  - `save changes only what changed` : valeurs actuelles sauf `desk[16]='300'`, `home[31]='0'` → 2 ; relu `[16] = 300/400`, `[31] = 450/0` ; `shipping_cost($pdo, 31, 'home') === 0` ; même envoi encore → 0.
  - `bad price saves nothing` : `''`, `'abc'`, `'-5'`, `'12.5'`, `'100000'` en `home[16]` avec `desk[9]='999'` → `RuntimeException` `"16 - Alger: the home delivery price must be a whole number from 0 to 99999."` ; `desk[9]` reste 350.
  - `missing wilaya keeps its price` : seulement `desk[5]`/`home[5]` (changés) → 1 ; les autres inchangés.
  - `unknown wilaya` : `shipping_cost($pdo, 59, 'desk')` lève une exception.
- [ ] **Step 2: Run** `$PHP tests/delivery_test.php` — Expected: FAIL (fonctions inconnues).
- [ ] **Step 3: Implement**
  - `includes/wilayas.php` généré depuis `algeriaData` (`assets/js/script.js`) : mêmes noms et communes, numéros officiels, rangé par numéro ; `wilaya_label` = `sprintf('%02d - %s', …)`.
  - `includes/delivery.php` : `save_delivery_prices` valide tout d'abord (`trim`, `/^\d{1,5}$/`) ; wilaya absente des deux tableaux = ignorée ; puis upsert dans une transaction ; retourne le nombre de wilayas changées. Stop desk : `"{label}: the stop desk price must be a whole number from 0 to 99999."`.
  - Table `delivery_prices (wilaya INTEGER PRIMARY KEY, desk_price INTEGER NOT NULL CHECK (desk_price BETWEEN 0 AND 99999), home_price idem)` : `schema.sql`, `schema-postgres.sql`, migration (+ `GRANT`).
  - `bootstrap.php` : `require_once __DIR__ . '/delivery.php';`, ancien `shipping_cost` retiré. `process_cart_order.php` : `isset(WILAYAS[$wilaya_code])` sinon `'Please choose your wilaya.'` ; `shipping_cost($pdo, $wilaya_code, $data['shipping_type'])`.
- [ ] **Step 4: Run** `$PHP tests/delivery_test.php` — Expected: `ALL PASSED` ; `php -l` des fichiers changés sans erreur.
- [ ] **Step 5: Commit** par chemin.

### Task 2: Page admin « Delivery »

**Files:**
- Create: `admin/delivery.php`, `tests/delivery_admin_test.php`
- Modify: `admin/_layout.php` (lien « 🚚 Delivery », actif si `'delivery'`), `assets/css/style.css`

**Interfaces:**
- Consumes: Task 1.
- Produces: formulaire POST `csrf`, `desk[<n>]`, `home[<n>]` → `delivery.php`.

- [ ] **Step 1: Write the failing tests** `tests/delivery_admin_test.php` (`admin_login()` ; `ADMIN_USER=testadmin`, `ADMIN_PASS=TestPass2026` comme `colors_admin_test.php`) :
  - `guest is sent to login` : `cgi_reset()`, GET `admin/delivery.php` → 302 `login.php`.
  - `page lists every wilaya with its price` : 58 `desk[n]` et 58 `home[n]` ; `desk[16]` `250`, `home[16]` `400`, `home[53]` `950` ; `min="0" max="99999" step="1" required` ; texte `57 - El M'Ghair` ; lien `delivery.php` actif.
  - `save shows the new prices` : tous les champs de la page avec `desk[16]=300`, `home[57]=0` → 302 `delivery.php` ; puis toast `success: Delivery prices saved: 2 wilayas changed.`, champs `300` et `0` ; même envoi → `success: No price changed.`
  - `bad value shows an error` : `desk[16]=abc` → toast `error: 16 - Alger: the stop desk price must be a whole number from 0 to 99999.` ; base inchangée.
  - `no token, no change` : POST sans `csrf` → 400 ; base inchangée.
- [ ] **Step 2: Run** — Expected: FAIL (page absente).
- [ ] **Step 3: Implement** `admin/delivery.php` sur le modèle de `categories.php` (POST : `csrf_check()`, `save_delivery_prices`, flash, `redirect('delivery.php')` ; `admin_header('Delivery prices', 'delivery')`) : `.card` « Price per wilaya » + « In DZD. Put 0 for free delivery. », une `.delivery-row` par wilaya (nom + 2 champs avec petits libellés « 🏪 Stop desk » / « 🏠 Home »), barre `.delivery-save` collée en bas avec « Save prices ». CSS : 3 colonnes ; ≤ 640 px : nom au-dessus, 2 prix côte à côte, en-tête des colonnes caché.
- [ ] **Step 4: Run** les deux suites — Expected: `ALL PASSED`.
- [ ] **Step 5: Commit** par chemin.

### Task 3: Panier et commande avec les prix enregistrés

**Files:**
- Create: `tests/delivery_shop_test.php`
- Modify: `cart.php`, `assets/js/script.js`, `order_success.php`

**Interfaces:**
- Consumes: Task 1.
- Produces: chaque `<option value="NN">` de `#wilaya` porte `data-desk`, `data-home`, `data-communes` (JSON) ; plus de `algeriaData` ni `shippingCost` dans `script.js`.

- [ ] **Step 1: Write the failing tests** `tests/delivery_shop_test.php` (produit `make_product($pdo, ['M' => 99])`, panier par `add_to_cart.php`) :
  - `cart lists the official wilayas with their prices` : 59 options (1 vide + 58) ; option `57` : `57 - El M'Ghair`, `data-desk` `450`, `data-home` `700`, `data-communes` → `["El M'Ghair", "Djamaa"]` ; option `53` `data-home` `950`.
  - `cart shows the saved prices` : `desk[16]=300` enregistré → option `16` `data-desk` `300`.
  - `order uses the saved price` : commande `16` stop desk → `orders` : `wilaya` `'16'`, `shipping_cost` 300, `total_price` = produits + 300.
  - `free delivery` : `home[31]=0` ; commande `31` domicile → `shipping_cost` 0 ; `order_success.php` montre `Free`.
  - `unknown wilaya refused` : wilaya `59` → `cart.php`, toast `error: Please choose your wilaya.`, aucune commande.
  - `error keeps the wilaya` : sans nom, wilaya `57`, commune `Djamaa` → `cart.php` : option `57` `selected`, `#commune` `data-old` = `Djamaa`.
- [ ] **Step 2: Run** — Expected: FAIL.
- [ ] **Step 3: Implement** `cart.php` : options rendues en PHP (`selected` d'après `$old['wilaya']`), `data-communes` = `json_encode(…, JSON_UNESCAPED_UNICODE)` dans `e()`. `script.js` section 6 : lit l'option choisie (`dataset.desk|home|communes`), « Free » quand 0, remplit les communes si une wilaya est déjà choisie. `order_success.php` : `Free` si `shipping_cost` = 0.
- [ ] **Step 4: Run** les trois suites — Expected: `ALL PASSED`.
- [ ] **Step 5: Commit** par chemin.

### Task 4: Vérifications finales et notes

**Files:** Modify `config/config.php` (`ASSET_VERSION = '3.4'`), `README.md` (section « Prix de livraison », migration, tests).

- [ ] `php -l` de tous les fichiers PHP changés ; les trois suites `ALL PASSED`.
- [ ] PostgreSQL (outil Supabase, schéma `fashion_livraison_test`, supprimé après) : table de la migration ; `PREPARE` de l'upsert sans types puis `EXECUTE` avec des textes ; CHECK refuse -1 et 100000 ; `GRANT` accepté.
- [ ] Navigateur (nginx + php-cgi, SQLite de test) à 320, 375 et 1280 px : panier (wilaya → communes, prix, total, domicile, « Free ») et page « Delivery » (enregistrer, message, bouton collé) ; `scrollWidth == innerWidth` ; journal PHP vide.
- [ ] Commit ; avant la mise en ligne : recompter les commandes en ligne aux numéros 49–58.
