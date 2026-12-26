# Prix de livraison modifiables — design

Validé le 2026-12-26 (« dirli mnin nbdl les priz de livraison », puis « Yes, build it »).

## Pourquoi

Les prix de livraison sont écrits dans le code, deux fois (`shipping_cost()` en PHP, `shippingCost()`
en JS), en 4 groupes. Pour les changer il faut modifier le code. Elle veut les changer elle-même,
depuis l'admin, comme les sociétés de livraison les donnent : **un prix par wilaya**, stop desk et
domicile.

En regardant, un vrai défaut : les wilayas 49 à 58 du site n'ont pas les numéros officiels
(loi 19-12 de 2019) ; ex. le site met 57 = In Salah, officiellement 57 = El M'Ghair. Le numéro est
gardé dans la commande et sert pour la société de livraison. Aucune commande en ligne pour l'instant.

## Objectifs

- Admin : menu « 🚚 Delivery », une ligne par wilaya (numéro, nom, prix stop desk, prix domicile),
  pré-remplie avec les prix actuels ; « Save prices » enregistre tout. 0 = livraison gratuite.
- Panier : le prix (et le total) suit la wilaya et le type choisis, avec les prix enregistrés ;
  « Free » quand le prix est 0 (aussi sur la page « merci »). Le serveur recalcule toujours le prix.
- Wilayas 49 à 58 avec les numéros officiels ; chaque lieu garde son prix d'avant.
- Une seule liste de wilayas (PHP) pour le panier, la commande et la page des prix : ajouter une
  wilaya à cette liste la montre partout.

## Non-objectifs

- Pas les 11 nouvelles wilayas de 2026 (59 à 69) maintenant ; pas de nouvelles communes.
- Pas de wilaya « non livrée », pas de prix selon le poids ou le nombre d'articles.
- Pages commandes de l'admin, version école (`C:\FashionStore`), appli Java : inchangées.

## Anti-objectifs (échec même si « ça marche »)

- Un prix affiché dans le panier différent du prix enregistré dans la commande.
- Un lieu qui change de prix à la mise en ligne (avant qu'elle touche aux prix).
- Un enregistrement à moitié : une valeur fausse doit ne rien changer.
- Une migration en ligne qui modifie des lignes existantes.

## Contraintes

- PHP 8.3 sans bibliothèque ; même SQL SQLite / PostgreSQL (`ON CONFLICT … DO UPDATE`).
- Base en ligne : migration additive seulement (une table vide + droits), demandée avant, comme la
  mise en ligne. Une ancienne base SQLite locale doit être recréée (comme pour les couleurs).
- Textes du site en anglais, toujours `e()` ; `ASSET_VERSION` change (CSS et JS modifiés).

## Approches

1. **Liste des wilayas en PHP + table `delivery_prices` (choisie).** La liste (noms, communes) passe
   du JS au PHP ; le panier reçoit tout dans la page (chaque `<option>` porte ses prix et ses
   communes). Table vide = prix d'avant ; elle se remplit au premier « Save prices ».
2. Garder la liste en JS et en ajouter une copie en PHP : deux listes à tenir pareilles ; une wilaya
   ajoutée d'un côté manquerait de l'autre.
3. Prix par groupes (comme aujourd'hui) modifiables : plus court, mais les sociétés donnent un prix
   par wilaya ; elle devrait refaire les groupes elle-même.

## Décisions

- `includes/wilayas.php` : `WILAYAS = [numéro => ['name' => …, 'communes' => […]]]` (58, ordre des
  numéros) et `wilaya_label(int): string` → « 05 - Batna ». Les communes suivent leur wilaya.
- `includes/delivery.php` : `default_delivery_price(int): array` (règle d'avant, numéros officiels :
  Alger 250/400 ; Blida, Tizi Ouzou, Boumerdès, Tipaza 350/500 ; Tamanrasset, Illizi, Tindouf,
  Naâma, Ghardaïa, Bordj Badji Mokhtar, Béni Abbès, In Salah, In Guezzam, Djanet 700/950 ; les autres
  450/700), `delivery_prices(PDO): array`, `save_delivery_prices(PDO, array $desk, array $home): int`
  (tout ou rien ; retourne le nombre de wilayas changées), `shipping_cost(PDO, int, string): int`.
- Table `delivery_prices(wilaya INTEGER PRIMARY KEY, desk_price, home_price)`, prix 0 à 99 999 ;
  `fashion_app` : SELECT, INSERT, UPDATE.
- Page admin : `<input type="number" min="0" max="99999" step="1" required>` (le navigateur bloque
  vide, négatif, décimal) ; le serveur revérifie. Bouton « Save prices » collé en bas de l'écran.
  Téléphone : nom de la wilaya au-dessus, les deux prix côte à côte.
- Commande : wilaya acceptée seulement si elle est dans `WILAYAS`.

## Laissé au constructeur

Mise en page exacte de la page des prix, textes des messages, découpage des tests.
