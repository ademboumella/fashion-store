# Fashion Store — version en ligne

Boutique de vêtements (PHP + SQL), hébergée gratuitement :
- **Site** : Render (plan gratuit, image Docker Apache + PHP 8.3) — https://fashion-store-c846.onrender.com
- **Base de données** : Supabase (PostgreSQL gratuit) — les commandes, produits, catégories et
  photos ajoutées sont gardés pour toujours, même quand Render redémarre.

La version pour Windows (sans Internet, avec `start.bat`) est dans le dossier `C:\FashionStore`.

## Réglages sur Render (Environment)
| Variable | Rôle |
|---|---|
| `DATABASE_URL` | adresse secrète de la base Supabase (`postgresql://…`). Sans elle, le site utilise un fichier SQLite effacé à chaque redémarrage. |
| `ADMIN_USER` / `ADMIN_PASS` | compte administrateur, créé dans la base à la première visite de `/admin/login.php`. |

Rien de secret n'est dans ce dépôt.

## Base de données
- Tables dans le schéma `fashion` (non publié par l'API automatique de Supabase).
- Le site s'y connecte avec un compte limité `fashion_app` (lecture/écriture de ces tables seulement),
  par le « pooler » Supabase (`aws-1-eu-central-1.pooler.supabase.com:5432`).
- Structure : `database/schema-postgres.sql` (en ligne) et `database/schema.sql` (SQLite).
- Les photos ajoutées par l'admin sont réduites (1400 px, JPEG) et rangées dans la table `photos`,
  affichées par `photo.php`.

## Nouveautés de l'admin
- **Categories** : ajouter / renommer / supprimer des catégories (Men, Women, Kids…) et leurs types
  (T-Shirts, Dresses…). Une catégorie ou un type qui contient encore des produits ne peut pas être supprimé.
- Le formulaire produit propose « Catégorie › Type » à partir de ces catégories.

## Couleurs des produits
- Facultatif : un produit peut avoir des couleurs. Chaque couleur a un nom, une pastille (#rrggbb),
  une photo (sinon la photo du produit) et **son propre stock par taille** (S, M, L, XL).
- La cliente choisit la couleur sur la page du produit : la photo et les tailles disponibles changent
  avec la couleur. Le panier, la commande, le tableau de bord (stock faible) et la fiche commande
  montrent la couleur choisie.
- Le stock par taille du produit reste le total des couleurs. Annuler, réactiver ou supprimer une
  commande remet ou reprend les pièces dans la bonne couleur.
- Un produit sans couleur marche comme avant (stock par taille seulement).
- Base en ligne : appliquer `database/migrations/2026-12-25-couleurs.sql` dans Supabase **avant**
  de mettre ce code en ligne. Elle ne fait qu'ajouter (tables `product_colors` et `color_stock`,
  colonne `order_items.chosen_color`) : aucune ligne existante n'est modifiée.

## Prix de livraison
- **Admin > Delivery** : prix stop desk et domicile de chaque wilaya, en DZD (0 = livraison gratuite).
  « Save prices » enregistre tout d'un coup ; une seule valeur fausse et rien ne change.
- Le panier montre le prix et le total dès que la cliente choisit sa wilaya ; le serveur recalcule
  toujours le prix de la commande. Une commande déjà passée garde son prix.
- Une wilaya sans prix enregistré garde le prix par défaut (`default_delivery_price()` dans
  `includes/delivery.php`, les prix d'avant).
- La liste des wilayas (numéros officiels, communes) est dans `includes/wilayas.php` : une wilaya
  ajoutée là apparaît dans le panier, la commande et la page des prix.
- Base en ligne : appliquer `database/migrations/2026-12-26-livraison.sql` dans Supabase **avant**
  de mettre ce code en ligne. Elle ne fait qu'ajouter une table vide (`delivery_prices`).

## Tests
`php tests/delivery_test.php`, `php tests/delivery_admin_test.php`, `php tests/delivery_shop_test.php`,
`php tests/colors_test.php`, `php tests/colors_admin_test.php`, `php tests/colors_shop_test.php` :
chaque test affiche PASS ou FAIL, la dernière ligne dit « ALL PASSED ». Ils utilisent une base SQLite
neuve et temporaire ; avec `DATABASE_URL` et `TEST_PG_SCHEMA=<schéma contenant « test »>`, ils
tournent sur une copie PostgreSQL (jamais sur le schéma `fashion` du site).

## Rester éveillé
Le plan gratuit de Render endort le site après ~15 min sans visite. Une tâche `pg_cron` dans
Supabase visite `/health.php` toutes les 10 minutes pour l'en empêcher.

## Mettre à jour le site en ligne
Un `git push` sur `main` met le site à jour tout seul : Render reconstruit et publie la nouvelle
version en une minute environ. Si une mise à jour a besoin d'un changement de la base
(`database/migrations/`), l'appliquer dans Supabase **avant** le `git push`.
