# Couleurs des produits — design

Validé le 2026-12-25 (« Ih, stock par couleur »).

## Pourquoi

La boutique vend des vêtements en plusieurs couleurs. Aujourd'hui l'admin crée un produit séparé
par couleur (« gray compression shirt », « black compression shirt ») pour garder une photo et un
stock par couleur. Elle veut **un seul produit avec un choix de couleur**, chaque couleur ayant
**sa photo et son stock par taille**.

## Objectifs

- Admin : ajouter, modifier, supprimer les couleurs d'un produit : nom, pastille (couleur), photo
  facultative, stock S/M/L/XL.
- Client : choisit la couleur puis la taille ; la photo change ; les tailles épuisées de cette
  couleur sont grisées ; une couleur entièrement épuisée est désactivée.
- Panier, page « merci », commande dans l'admin : « Black · M ».
- Stock exact par couleur et taille : la commande retire, l'annulation remet, la réactivation reprend.
- Liste des produits : pastilles des couleurs sous chaque produit.
- Tableau de bord : « presque épuisé » par couleur et taille.

## Non-objectifs

- Pas de prix différent par couleur ; une seule photo par couleur.
- Pas de fusion automatique des produits existants (elle le fera elle-même si elle veut).
- Version école (`C:\FashionStore`) et appli Java : inchangées.
- Notifications (branche `claude/notifications`, en pause) : adaptées quand on la reprendra.

## Anti-objectifs (échec même si « ça marche »)

- Un produit sans couleur qui se comporte autrement qu'aujourd'hui.
- Un stock total faux pour un produit à couleurs (liste, « Only N left », « Sold out », admin).
- Une commande d'une couleur/taille épuisée, ou d'un produit à couleurs sans couleur choisie.
- Des paniers en cours (sessions) cassés au moment de la mise en ligne.
- Une migration de la base en ligne qui modifie ou déplace des données existantes.

## Contraintes

- PHP 8.3 sans bibliothèque ; SQL commun SQLite / PostgreSQL (`insert_id()`, `ON CONFLICT`).
- Base en ligne Supabase (schéma `fashion`, compte `fashion_app`) : migration **additive**
  seulement, et demandée à l'utilisatrice avant (comme la mise en ligne).
- Photos dans la table `photos` via `store_photo()` ; textes du site en anglais, toujours `e()`.
- `ASSET_VERSION` change (CSS et JS modifiés).

## Approches

1. **Tables à part + stock total gardé (choisie).** `product_colors` + `color_stock` ;
   `product_sizes` reste le total par taille, recalculé depuis `color_stock`. Tout ce qui lit le
   total (liste, badges, admin, tableau de bord) ne change pas ; migration purement additive.
2. Colonne `color` dans `product_sizes` : modèle plus « pur », mais change la contrainte UNIQUE
   (reconstruction de table en SQLite), touche toutes les requêtes de stock et réécrit les lignes
   existantes en ligne.
3. Couleur = simple choix, stock commun : refusée par l'utilisatrice (elle gère le stock par couleur).

## Décisions

- **Tables** : `product_colors(id, product_id → products ON DELETE CASCADE, name, hex '#rrggbb',
  image ('' = photo du produit), position, UNIQUE(product_id, name))` ;
  `color_stock(id, color_id → product_colors ON DELETE CASCADE, size, quantity ≥ 0,
  UNIQUE(color_id, size))` ; `order_items.chosen_color TEXT NOT NULL DEFAULT ''`.
- **Règle du total** : produit avec ≥ 1 couleur → `product_sizes` = somme de `color_stock` par
  taille, recalculée par `sync_size_totals()` après chaque changement. Sans couleur → comme avant.
- **Panier** : clé `produit_taille` sans couleur (format actuel, les paniers en cours restent
  valables), `produit_couleur_taille` avec couleur ; l'article garde `color_id`. Le nom est relu en
  base pour l'affichage et copié dans `order_items.chosen_color` à la commande.
- Couleur absente (supprimée) ou produit devenu « à couleurs » alors que l'article n'en a pas →
  stock 0 → retiré du panier / commande refusée avec un message.
- **Annulation / réactivation / suppression** de commande : bouge le stock de la couleur (retrouvée
  par son nom) puis recalcule le total.
- **Admin** : section « Colors » dans le formulaire produit, bouton « + Add color » (gabarit JS),
  case « Remove » pour supprimer ; avec des couleurs, le bloc « Stock per size » est remplacé par
  une note. Validation : nom obligatoire (≤ 40 caractères), unique sans tenir compte des
  majuscules ; hex invalide → `#000000`. Supprimer une couleur supprime aussi sa photo.
- **Page produit** : pastilles rondes (radio `color_id`) avec le nom ; couleur par défaut = la
  première qui a du stock ; `data-stock` (JSON) et `data-image` ; le JS met à jour les tailles et
  la photo. Sans JS, le serveur valide quand même.
- **Liste** : jusqu'à 5 pastilles puis « +N ».
- Pas de mise à niveau des anciens fichiers SQLite locaux : seules des bases de test neuves les
  utilisent (Render est sur PostgreSQL). Une vieille base locale se supprime pour être recréée.

## Laissé au constructeur

Noms des classes CSS, détail du gabarit JS, ordre des fonctions, textes exacts des messages.
