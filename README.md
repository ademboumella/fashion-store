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

## Rester éveillé
Le plan gratuit de Render endort le site après ~15 min sans visite. Une tâche `pg_cron` dans
Supabase visite `/health.php` toutes les 10 minutes pour l'en empêcher.

## Mettre à jour le site en ligne
Après un `git push` sur `main`, cliquer **Manual Deploy → Deploy latest commit** dans Render
(le dépôt public est relié par son adresse, sans déploiement automatique).
