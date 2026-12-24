# Fashion Store — version en ligne

Boutique de vêtements (PHP + SQLite), prête à être hébergée gratuitement sur **Render**.
La version pour Windows (sans Internet, avec `start.bat`) est dans le dossier `C:\FashionStore`.

## Ce qui change par rapport à la version Windows
- Serveur : **Apache + PHP 8.3** dans une image Docker (`Dockerfile`) au lieu de nginx + PHP portable.
- Le nom et le mot de passe de l'administrateur **ne sont pas dans le code** : ils viennent des
  variables `ADMIN_USER` et `ADMIN_PASS` (Render → le service → *Environment*).
- Les dossiers internes (`data`, `config`, `database`, `includes`) sont interdits aux visiteurs.

## Plan gratuit de Render : à savoir
- Le site **s'endort** après ~15 minutes sans visite ; la première visite suivante prend ~1 minute.
- La base SQLite est **remise à zéro à chaque redémarrage** : les commandes et les produits
  ajoutés disparaissent, les 11 produits de départ reviennent. Parfait pour une démonstration.

## Mettre à jour le site en ligne
Chaque `git push` sur la branche `main` redéploie le site automatiquement.
