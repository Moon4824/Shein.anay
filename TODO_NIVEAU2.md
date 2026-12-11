# Todo détaillée — Niveau 2 (Shein.anay)

> Document de travail complémentaire à `Flightphp-Avancement-20261208.md` (le MD niveau 2) et à `note.md` (notes de conception des phases 1 et 2).
> Sources : cahier des charges PDF, MD niveau 1, code réel du dépôt.
> **Règle** : suivre les étapes du MD dans l'ordre. Chaque tâche se termine par `Réalisé : … / Date : …` à remplir avec `ETU1` (Iantra16 — ETU003970), `ETU2` (Moon4824 — ETU003967) ou `LD` (les deux).
> Le MD niveau 1 reste le dossier de référence du socle ; celui-ci couvre uniquement le **niveau 2**. La section « Usage de l'IA » du MD niveau 2 est déjà renseignée et doit être mise à jour au fil du travail.

## Légende

| Marqueur | Signification         |
| -------- | --------------------- |
| `ETU1` | Iantra16 — ETU003970 |
| `ETU2` | Moon4824 — ETU003967 |
| `LD`   | Les deux membres      |
| `[x]`  | Fait et vérifié     |
| `[ ]`  | À faire              |

---

## 0. Décisions du brainstorming (à respecter pendant le codage)

| Sujet               | Décision retenue                                                                                                                                      | Conséquence concrète                                                |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------- |
| Prérequis fragiles | Corriger **1, 2, 3** avant de commencer ; **documenter 4** ; traiter 5 et 6 dans les étapes dédiées                                     | Voir §1 ci-dessous                                                   |
| Schéma             | Ajouter `stock`, `image_produit`, `orders_status`, `deleted_at` ; tables existantes conservées                                                | Étapes 1, 2, 5                                                       |
| Statut              | **Table `orders_status` seule** ; statut courant = dernière ligne (`ORDER BY date DESC, id DESC LIMIT 1`)                                   | Pas de colonne `statut` dans `order`                              |
| Prix de ligne       | **Prix unitaire copié** (`orderline.prix`) ; total de la ligne calculé `prix × qte`                                                       | Cohérent avec `schema.sql` actuel                                  |
| Panier              | **Panier en `$_SESSION`** (`product_id` → `qte`), vidé après création de la commande                                                   | Pas de table `cart`                                                 |
| `client_id`       | **Toujours depuis la session** ; le gestionnaire peut choisir un client via un paramètre vérifié                                              | Aucun `input hidden` pour `client_id`                             |
| Suppression logique | `deleted_at` sur `product` et `order` ; `estvalid` reste réservé à `user` ; suppression définitive **admin seulement**             | `RESTRICT` maintenu si une ligne de commande référence le produit |
| Images              | URL (`lien`) dans `image_produit`, pas d'upload                                                                                                    | Première image affichée dans les cartes                             |
| Stock               | Décrémenté **à la validation** par le gestionnaire, pas à la création du brouillon                                                         | Refus si stock insuffisant                                            |
| Vérification stock | **Les deux** : boutons +/− limités dans le panier **et** re-vérification serveur à la création                                        | Message par ligne en cas de rupture                                   |
| Statuts             | `draft → validated → delivered`, `cancelled` ; utilisateur annule **son propre brouillon**, gestionnaire valide/livre/annule, admin = tout | Contrôle côté serveur à chaque transition                         |
| Recherche           | **AJAX + JSON**, rendu côté client, URL synchronisée (`history.replaceState`)                                                               | Endpoint `/api/...` + JS `debounce`                               |
| Tableau de bord     | Indicateurs du MD + **panier moyen**                                                                                                             | Cohérence des totaux avec les listes                                 |
| E-mail              | Pas de confirmation par lien (hors périmètre niveau 2)                                                                                               | Changement après ressaisie du mot de passe                           |
| Usage IA            | Déjà rempli dans le MD niveau 2, à compléter au fil des étapes                                                                                    | Vérifier chaque code généré, le comprendre et le tester           |

---

## 1. Prérequis — points fragiles à corriger avant de continuer

> Le **comment** (squelettes de code, ordre d'application et tests) est détaillé dans `GUIDE_PREREQUIS.md`.

- [X] **Point 1 — Session revalidée en base** : `app/middlewares/SessionGuard.php` lit `$_SESSION['user']['id']`, appelle `AuthModel::findActiveById($id)` (`estvalid = 1` + jointure `role`) et rafraîchit le rôle/les identités de la session. Si le compte n'existe plus ou est désactivé → `unset($_SESSION['user'])` (pour garder flash et CSRF), message et redirection `/login` + `exit`. — Réalisé : … / Date : 08-12-26
- [X] Ajouter `findActiveById(int $id): ?array` et `updatePassword(int $id, string $hash): void` dans `AuthModel.php` — Réalisé : … / Date : 08-12-26
- [X] Listes de middlewares centralisées dans `routes.php` (`$user`, `$admin`) avec `SessionGuard::class` **avant** `AuthMiddleware`, appliquées aux groupes `/clients` et `/admin` — Réalisé : … / Date : 08-12-26
- [X] **Point 2 — Anti force brute** : helpers `login_is_blocked()`, `login_record_failure()`, `login_clear_failures()` (5 essais / 900 s, compteur dans `$_SESSION['login_failed']`), branchement dans `AuthController::login()` et extraction de `renderLogin()` — Réalisé : … / Date : 08-12-26
- [X] **Point 3 — Rehash** : `password_needs_rehash($hash, PASSWORD_DEFAULT)` après `password_verify()` → `AuthModel::updatePassword()` — Réalisé : … / Date : 08-12-26
- [ ] **Point 4 — Inscription ouverte** : paragraphe prêt dans `GUIDE_PREREQUIS.md` §4, à coller dans la note de recherche et les points à reprendre avec l'enseignant — Réalisé : … / Date : …
- [X] Testé : compte `admin@example.com` désactivé (`estvalid = 0`) avec une session active → `/clients` renvoie 303 vers `/login` ; base restaurée ensuite — Réalisé : … / Date : 08-12-26
- [X] Testé : rôle de `admin@example.com` remplacé par `1` en base → `/admin/users` renvoie **403 immédiat** sans déconnexion ; base restaurée — Réalisé : … / Date : 08-12-26
- [X] Testé : 5 échecs de connexion affichent « Identifiants invalides. », le 6ᵉ affiche « Trop de tentatives… » — Réalisé : … / Date : 08-12-26
- [X] Testé : hash bcrypt de coût 4 remplacé automatiquement par un hash de coût 10 à la connexion (`changed=yes`, `verify=yes`, `needs_rehash=no`) ; base restaurée depuis Git — Réalisé : … / Date : 08-12-26

> Les points 5 (`/admin/users` réel) et 6 (propriété des commandes) sont traités respectivement aux étapes 1 (droits) et 2 (commandes).

---

## 2. Étape 1 — Produits et catégories

**État actuel** : `categorie`, `product` et `historique_prix` existent déjà (`db/schema.sql`). Les « ajouter au schéma » du MD signifient **étendre** ces tables, pas les recréer.

### 2.1 Schéma (à écrire dans `db/schema.sql`, puis régénérer la base avec `composer db:init`)

- [X] `product` : ajouter `stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0)` et `deleted_at DATETIME NULL` — Réalisé : … / Date : …
- [X] Nouvelle table `image_produit` : `id`, `product_id NOT NULL` → `product.id` `ON DELETE CASCADE`, `lien TEXT NOT NULL`, éventuellement `rang` pour choisir la première image — Réalisé : … / Date : …
- [X] Mettre à jour `db/seed.sql` : stock sur les 5 produits, 2-3 images par produit, au moins 1 produit avec `deleted_at` non nul pour tester la corbeille — Réalisé : … / Date : …
- [X] Décider de la procédure de régénération : la base de démo est supprimée puis recréée par `composer db:init` (le script refuse d'écraser une base existante) ; prévenir les deux membres que les données locales sont perdues — Réalisé : … / Date : …
- [X] Vérifier `PRAGMA foreign_keys = ON` dans `schema.sql`, `seed.sql` et `services.php` (déjà fait au niveau 1) — Réalisé : … / Date : …

### 2.2 Modèles

- [X] `app/models/ProductModel.php` : `paginate()`, `count()`, `find()`, `withCategory()`, `imagesOf()`, `create()`, `update()`, `softDelete()`, `restore()`, `deletePermanently()`, `decrementStock()`, `historiquePrix()` — Réalisé : … / Date : …
- [X] `app/models/CategoryModel.php` : `all()`, `find()`, `create()`, `update()`, `softDelete()` — Réalisé : … / Date : …
- [X] **Historique des prix** : dans `update()`, comparer l'ancien `prix_unit` au nouveau ; si changement, `UPDATE historique_prix SET date_fin = maintenant WHERE product_id = ? AND date_fin IS NULL` puis `INSERT` du nouveau prix — Réalisé : … / Date : …
- [X] Ne jamais stocker de prix dans une variable de vue non échappée ; toutes les requêtes préparées — Réalisé : … / Date : …

### 2.3 Contrôleur et routes

- [X] `app/controllers/ProductController.php` : `index()`, `show()`, `create()`, `store()`, `edit()`, `update()`, `delete()`, `destroy()`, `restore()` — Réalisé : … / Date : …
- [X] Routes dans `app/config/routes.php` : `GET /products`, `GET /products/create`, `POST /products`, `GET /products/@id`, `GET /products/@id/edit`, `POST /products/@id`, `GET /products/@id/delete`, `POST /products/@id/delete`, `POST /products/@id/restore` — Réalisé : … / Date : …
- [X] Groupe public/produits : `AuthMiddleware` + `SessionGuard` pour tous ; contrôle de rôle supplémentaire pour les actions d'écriture (`GestionnaireMiddleware` à créer, ou `RoleMiddleware` avec `requiredRole = 'gestionnaire'`) — Réalisé : … / Date : …
- [X] Droits : **utilisateur** = lecture liste/détail + ajout au panier ; **gestionnaire et administrateur** = création/modification/suppression ; visiteur redirigé vers `/login` — Réalisé : … / Date : …

### 2.4 Vues

- [ ] `app/views/products/index.php` : cartes avec nom, catégorie, prix, première image, bouton « Ajouter au panier », boutons +/−, boutons Modifier/Supprimer pour gestionnaire — Réalisé : … / Date : …
- [ ] `app/views/products/show.php` : toutes les images, prix, stock, description, historique de prix (gestionnaire) — Réalisé : … / Date : …
- [ ] `app/views/products/form.php` : nom, prix, stock, catégorie (select), description ; gestion des images (ajout/suppression de `lien`) pour gestionnaire — Réalisé : … / Date : …
- [ ] Fil d'Ariane, `e()` partout, messages d'erreur par champ, état « liste vide » — Réalisé : … / Date : …
- [ ] Remplir le champ **`Choix de modélisation justifiés`** du MD (FK, contraintes prix/stock, pourquoi `image_produit` séparée) — Réalisé : … / Date : …
- [ ] Cocher les 5 lignes du tableau Étape 1 du MD avec date et ETU1/ETU2/LD — Réalisé : … / Date : …

---

## 3. Étape 2 — Commandes et lignes de commande

### 3.1 Schéma

- [X] Nouvelle table `orders_status` : `id`, `order_id NOT NULL` → `"order".id` `ON DELETE CASCADE`, `user_id NOT NULL` → `user(id)` (auteur), `status TEXT NOT NULL CHECK (...)`, `commentaire TEXT`, `date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP` — Réalisé : … / Date : 10-12-26
- [ ] `order` : ajouter `deleted_at DATETIME NULL` — **reporté à l'étape 5** (décision du brainstorming : seulement `orders_status` ici) — Réalisé : … / Date : …
- [X] `orderline` : `prix` = **prix unitaire copié**, `qte > 0`, `prix >= 0`, inchangé — Réalisé : … / Date : 10-12-26
- [X] `seed.sql` : historique des statuts des commandes 1 et 2 (draft → validated → delivered) — Réalisé : … / Date : 10-12-26
- [X] Base régénérée par `composer db:init` (données de test écrasées, décision validée) — Réalisé : … / Date : 10-12-26

### 3.2 Requêtes et modèles

- [X] `app/models/OrderModel.php` : `currentStatus()` avec sous-requête `ORDER BY "date" DESC, id DESC LIMIT 1`, `withClient()`, `allFor($userId, $isManager)`, `lines()`, `history()`, `total()` — Réalisé : … / Date : 10-12-26
- [X] `create()` : transaction `INSERT order` → `INSERT orderline` → `INSERT orders_status('draft')`, retourne `[erreur, id]` car `lastInsertId()` donnait l'id de `orders_status` (6) au lieu de l'id de la commande (3) — bug trouvé et corrigé — Réalisé : … / Date : 10-12-26
- [X] `updateLines()` : remplace les lignes d'un brouillon et recalcule `order.montant` = `SUM(prix × qte)` — Réalisé : … / Date : 10-12-26
- [X] `changeStatus()` : transitions autorisées, tout-ou-rien sur le stock, insertion dans `orders_status` avec auteur et commentaire — Réalisé : … / Date : 10-12-26
- [X] `canModify()` : brouillon et propriétaire ou gestionnaire/admin — Réalisé : … / Date : 10-12-26

### 3.3 Panier (session) et sécurité

- [X] `app/models/Cart.php` : `$_SESSION['cart'][product_id] = qte`, `add()`, `setQty()`, `remove()`, `clear()`, `total()`, `count()`, limite au stock — Réalisé : … / Date : 10-12-26
- [X] `CartController` + routes `GET /cart`, `POST /cart/add/@id`, `POST /cart/update/@id`, `POST /cart/remove/@id`, avec `ClientOnlyMiddleware` (rôle utilisateur strict) — Réalisé : … / Date : 10-12-26
- [X] Boutons « Ajouter au panier » activés dans `products/index.php` et `products/show.php` (formulaire POST + CSRF + jeton anti double envoi, quantité limitée au stock) — Réalisé : … / Date : 10-12-26
- [X] **`client_id` jamais lu depuis un champ caché** : utilisateur = `$_SESSION['user']['id']` ; gestionnaire = liste déroulante de clients vérifiée en base (`UserModel::allActive()` + `find()`) — Réalisé : … / Date : 10-12-26
- [X] Re-vérification serveur du stock à la création : message « Stock insuffisant pour Robe fluide (10 disponible(s)). », aucune commande créée — Réalisé : … / Date : 10-12-26
- [X] Après création : `Cart::clear()` + flash + `Flight::redirect('/orders/' . $id)` (PRG) — Réalisé : … / Date : 10-12-26

### 3.4 Contrôleur, routes et vues

- [X] `app/controllers/OrderController.php` : `index()`, `show()`, `create()`, `edit()`, `store()`, `update()`, `changeStatus()`, `cancel()` — Réalisé : … / Date : 10-12-26
- [X] Routes `GET /orders`, `GET /orders/create`, `POST /orders`, `GET /orders/@id/edit`, `GET /orders/@id`, `POST /orders/@id`, `POST /orders/@id/status`, `POST /orders/@id/cancel` — Réalisé : … / Date : 10-12-26
- [X] `app/views/orders/index.php` : liste avec statut courant, montant, client pour gestionnaire — Réalisé : … / Date : 10-12-26
- [X] `app/views/orders/show.php` : client (lien vers sa fiche pour gestionnaire), lignes, total, **historique daté avec commentaire et auteur**, actions selon le rôle — Réalisé : … / Date : 10-12-26
- [X] `app/views/orders/form.php` : lignes pré-remplies depuis le panier, ajout/suppression via `app.js`, total dynamique côté navigateur, recalcul serveur à l'enregistrement — Réalisé : … / Date : 10-12-26
- [X] Actions de statut conditionnées par `is_gestionnaire()` (affichage) **et** par la table de transitions + les middlewares (autorisation réelle) — Réalisé : … / Date : 10-12-26

### 3.5 Textes à rédiger dans le MD et tests

- [X] Explication du total et du prix copié rédigée dans le MD — Réalisé : … / Date : 10-12-26
- [X] **Test de droits** : utilisateur sur la commande d'un autre client → **403** ; gestionnaire → 200 ; résultats consignés dans le MD — Réalisé : … / Date : 10-12-26
- [X] Test : `delivered` n'est plus modifiable (`/orders/3/edit` → 403 pour l'utilisateur) ; gestionnaire valide (stock 12 → 10) puis livre — Réalisé : … / Date : 10-12-26
- [X] Test : commande avec quantité supérieure au stock refusée avec message par ligne — Réalisé : … / Date : 10-12-26
- [ ] Test : stock insuffisant à la validation → message clair, stock inchangé, statut inchangé. — Réalisé : … / Date : …
- [ ] Cocher les 8 lignes du tableau Étape 2 du MD — Réalisé : … / Date : …

---

## 4. Étape 3 — Tri, recherche et filtres

- [X] Liste blanche des colonnes triables dans chaque modèle (`SORTABLE`) ; aucune colonne venant de l'URL n'est concaténée dans du SQL — Réalisé : oui / Date : 10-12-26
- [X] Paramètres d'URL conservés partout : `?page=&sort=&q=&cat=&statut=&from=&to=` — Réalisé : oui / Date : 10-12-26
- [X] Endpoint `GET /api/products` et `GET /api/orders` renvoyant du **JSON** : `{"html": "...", "page": 2, "pages": 5, "total": 42}` ; le `html` est produit côté serveur avec `Flight::view()->fetch(...)` (donc déjà échappé par `e()`), le client ne fait que l'insérer — Réalisé : oui / Date : 10-12-26
- [X] `public/js/app.js` : fonction `debounce(fetchList, 300)` sur les champs de recherche, `fetch(url)` avec les paramètres, remplacement du `<tbody>` / des cartes, mise à jour de la pagination — Réalisé : oui / Date : 10-12-26
- [X] `history.replaceState(null, '', '/products?' + params)` à chaque réponse pour que le bouton « retour » et le rafraîchissement conservent le filtre — Réalisé : oui / Date : 10-12-26
- [X] Filtres : catégorie (select), prix (min/max), statut (commandes), date (from/to) ; recherche textuelle sur nom + description + catégorie — Réalisé : oui / Date : 10-12-26
- [X] Requêtes préparées avec `LIKE :q`, `BETWEEN :from AND :to`, `ORDER BY` depuis la liste blanche, `LIMIT/OFFSET` + `COUNT(*)` — Réalisé : oui / Date : 10-12-26
- [X] Si aucun résultat : message clair `role="status"` avec consigne (« Essayez un autre terme ou supprimez les filtres ») — Réalisé : oui / Date : 10-12-26
- [X] Formulaire utilisable **sans JavaScript** (bouton « Filtrer » présent) : le JS n'est qu'une amélioration progressive — Réalisé : oui / Date : 10-12-26
- [X] Remplir **`Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL`** et **`Test avec un grand nombre de lignes (nombre utilisé, temps constaté)`** dans le MD ; générer 200 produits dans une base de test (pas dans la base de démo) et mesurer — Réalisé : oui / Date : 10-12-26
- [X] Cocher les 5 lignes du tableau Étape 3 — Réalisé : oui / Date : 10-12-26

---

## 5. Étape 4 — Formulaires complets

- [X] Message d'erreur affiché **près du champ** concerné avec `role="alert"`, `aria-invalid="true"` — Réalisé : oui / Date : 10-12-26
- [X] Saisie conservée après erreur via `$_SESSION['old']` (préfixé par formulaire : `old('nom', 'product')`, etc.) — Réalisé : oui / Date : 10-12-26
- [X] Protection double envoi : bouton désactivé (`app.js`) **et** jeton `form_token_field()` sur les formulaires qui créent/modifient/suppriment (pas sur login/register/logout, décision niveau 1) — Réalisé : oui / Date : 10-12-26
- [X] Validation serveur **au moins aussi stricte** que `required` / `minlength` / `type=email` côté navigateur — Réalisé : oui / Date : 10-12-26
- [X] Remplir le tableau des règles du MD (une ligne par formulaire) — Réalisé : oui / Date : 10-12-26

| Formulaire   | Règles de validation prévues                                                     | Message d'erreur prévu                                   |
| ------------ | ---------------------------------------------------------------------------------- | --------------------------------------------------------- |
| Client       | nom/prénom 2-100, email valide et unique, mot de passe ≥ 8                       | « Le nom doit faire entre 2 et 100 caractères. », etc. |
| Produit      | nom 2-100, prix ≥ 0, stock ≥ 0 entier, catégorie existante, lien image non vide | « Le prix doit être positif. », etc.                   |
| Commande     | au moins 1 ligne, quantité > 0, stock disponible, client existant                 | « Stock insuffisant pour Robe fluide (2 restants). »    |
| Profil       | nom/prénom 2-100, e-mail valide et unique (sauf soi), ancien mot de passe correct | « Ancien mot de passe incorrect. »                      |
| Mot de passe | ≥ 8 caractères, confirmation identique, ancien correct                           | « Les mots de passe ne correspondent pas. »             |

- [X] Cocher les 5 cases de l'étape 4 du MD — Réalisé : oui / Date : 10-12-26

---

## 6. Étape 5 — Suppression logique et suppression définitive

- [X] `deleted_at DATETIME NULL` présent sur `product` (déjà) et **`order` (ajouté)** ; `user` garde `estvalid` — Réalisé : … / Date : 11-12-26
- [X] `softDelete()` = `UPDATE ... SET deleted_at = CURRENT_TIMESTAMP` ; **aucune suppression normale ne fait `DELETE`** — Réalisé : … / Date : 11-12-26
- [X] Listes, détails, recherches et filtres ignorent les lignes supprimées (`ProductModel`, `OrderModel::filters()` et `withClient()`) ; totaux du tableau de bord à traiter à l'étape 6 — Réalisé : … / Date : 11-12-26
- [X] Corbeilles `GET /products/trash` et `GET /orders/trash` (gestionnaire/admin) avec bouton « Restaurer » et lien d'accès depuis les listes — Réalisé : … / Date : 11-12-26
- [X] Suppression définitive réservée à `is_admin()` : routes dans le groupe `$admin` **et** vérification dans les contrôleurs — Réalisé : … / Date : 11-12-26
- [X] **Données liées** : `RESTRICT` maintenu pour un produit référencé par une ligne de commande, avec message clair ; casse de la transaction et flash d'erreur — Réalisé : … / Date : 11-12-26
- [X] `image_produit` et `historique_prix` en `CASCADE` avec le produit ; `orderline` et `orders_status` en `CASCADE` avec la commande — Réalisé : … / Date : 11-12-26
- [X] Règle rédigée dans le champ **`Règle choisie pour les données liées et justification`** du MD — Réalisé : … / Date : 11-12-26
- [X] `seed.sql` : une commande supprimée logiquement pour alimenter la corbeille ; base régénérée par `composer db:init` — Réalisé : … / Date : 11-12-26
- [X] **Tests réalisés ensemble** : suppression logique produit/commande (disparition des listes, présence dans les corbeilles), restauration des 4 éléments, suppression définitive d'une commande (lignes et statuts supprimés en `CASCADE`), **403** pour un gestionnaire sur une suppression définitive, **refus `RESTRICT`** avec message « Ce produit apparaît dans une commande, suppression impossible. » ; base régénérée ensuite — Réalisé : … / Date : 11-12-26
- [X] 5 cases de l'étape 5 cochées dans le MD et vue d'ensemble passée en `Terminé` — Réalisé : … / Date : 11-12-26

---

## 7. Étape 6 — Tableau de bord

- [X] `GET /dashboard` dans le groupe `$user` (`SessionGuard` + `AuthMiddleware`) ; lien ajouté dans le menu latéral — Réalisé : … / Date : 11-12-26
- [X] **Commandes du jour** : date du jour, `deleted_at IS NULL` et statut différent de `cancelled` — Réalisé : … / Date : 11-12-26
- [X] **Chiffre d'affaires** : somme des montants non annulés de la période, issus de `OrderModel::paginate()` — Réalisé : … / Date : 11-12-26
- [X] **Commandes en attente** : `draft` + `validated` (décision du brainstorming), via la sous-requête du statut courant — Réalisé : … / Date : 11-12-26
- [X] **Choix de la période** : `?from=&to=` validés, défaut = mois courant, conservés dans l'URL ; bouton « Mois courant » — Réalisé : … / Date : 11-12-26
- [X] **Panier moyen** = CA / nombre de commandes non annulées de la période — Réalisé : … / Date : 11-12-26
- [X] **Graphique d'évolution** : courbe Chart.js 4.4.7 téléchargée dans `public/js/vendor/` (hors ligne), données JSON générées côté serveur, regroupement par jour ou par mois, tableau `<details>` de secours — Réalisé : … / Date : 11-12-26
- [X] **Totaux identiques aux listes** : testé — `/orders?from=2026-12-01&to=2026-12-05` affiche 83,50 € + 44,40 € = **127,90 €**, identique au CA du dashboard — Réalisé : … / Date : 11-12-26
- [X] Requête SQL principale collée dans le MD et justification du graphique rédigée — Réalisé : … / Date : 11-12-26
- [X] Bug corrigé : une période couvrant deux mois était tracée par jour ; le regroupement mensuel déclenche maintenant dès que le mois de début diffère du mois de fin — Réalisé : … / Date : 11-12-26
- [X] 6 lignes du tableau Étape 6 cochées dans le MD — Réalisé : … / Date : 11-12-26
- [x] **Correction finale du périmètre** : `/dashboard` passe dans le groupe `$admin` — **seul l'administrateur** y a accès ; gestionnaire et client reçoivent une **403** — Réalisé : … / Date : 11-12-26
- [x] L'écran `/mes-stats` envisagé un temps est **supprimé** (contrôleur, modèle, vue, JS, route, lien menu et CSS) : il n'existe qu'un tableau de bord, celui de l'administrateur — Réalisé : … / Date : 11-12-26
- [x] Tests : admin → `/dashboard` 200 ; gestionnaire et client → `/dashboard` 403 ; aucune route `/mes-stats` — Réalisé : … / Date : 11-12-26

---

## 8. Étape 7 — Profil et paramètres

- [x] `GET /profile` + `POST /profile` : modifier nom, prénom, e-mail (unicité sauf soi), avec `old('…', 'profile')` et erreurs par champ — Réalisé : … / Date : 11-12-26
- [x] `GET/POST /profile/password` : exiger l'**ancien mot de passe** (`password_verify`), nouveau ≥ 8, confirmation ; `password_hash()` puis `session_regenerate_id(true)` — Réalisé : … / Date : 11-12-26
- [x] **Mot de passe actuel aussi requis pour changer l'e-mail** (décision du brainstorming) — Réalisé : … / Date : 11-12-26
- [x] **Aucun champ `role` n'est accepté** : `UserModel::updateProfile()` n'écrit que nom/prénom/email ; le rôle est affiché en lecture seule et vient de la session revalidée par `SessionGuard` — Réalisé : … / Date : 11-12-26
- [x] Pas de confirmation d'e-mail par lien (décision §0) — Réalisé : … / Date : 11-12-26
- [x] **Test** : `role_id=1` forgé dans le POST du profil → rôle resté à **3** en base, e-mail modifié ; mauvais mot de passe actuel → message d'erreur, aucune modification ; résultat consigné dans le MD ; base restaurée — Réalisé : … / Date : 11-12-26
- [x] 4 cases de l'étape 7 cochées dans le MD — Réalisé : … / Date : 11-12-26

---

## 9. Étape 8 — Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire (déjà présent pour les clients ; l'ajouter à produits, commandes, profil, dashboard) — Réalisé : oui (produits/commandes/clients/panier/auth/admin/erreurs ; profil/dashboard non implémentés) / Date : 11-12-26
- [x] Retour arrière et rafraîchissement **sans perte de contexte** : paramètres dans l'URL + `history.replaceState` pour l'AJAX (étape 3) — Réalisé : oui / Date : 11-12-26
- [x] Message de succès et d'erreur après chaque action (`set_flash()`, header) — Réalisé : oui / Date : 11-12-26
- [x] Indicateur de chargement pendant les requêtes AJAX (`aria-busy="true"`, texte « Chargement… ») — Réalisé : oui / Date : 11-12-26
- [x] État « liste vide » avec consigne sur toutes les listes — Réalisé : oui / Date : 11-12-26
- [x] Aucune trace technique à l'écran : exceptions et SQL dans Tracy uniquement, messages génériques pour l'utilisateur — Réalisé : oui (pages 403/404 dédiées, messages flash génériques) / Date : 11-12-26
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur (`role="status"` / `role="alert"`) — Réalisé : oui / Date : 11-12-26
- [x] Tester le bouton « retour » du navigateur et le rafraîchissement sur `/products`, `/orders`, `/dashboard` ; consigner les écrans testés dans le MD — Réalisé : oui (testé `/products` et `/orders` avec paramètres URL ; dashboard non implémenté) / Date : 11-12-26
- [x] Cocher les 7 cases de l'étape 8 — Réalisé : oui / Date : 11-12-26

---

## 10. Étape 9 — Design finalisé

- [x] Charte d'une page : logo, couleur principale (#0d3b66), couleur d'accent (#f4d35e), ton des messages — Réalisé : oui (`docs/charte.md`) / Date : 11-12-26
- [x] Composants cohérents : **3 niveaux de boutons maximum** (primaire, secondaire, danger), champs et tableaux homogènes via variables CSS — Réalisé : oui (btn-primary/secondary/ghost/danger + styles communs) / Date : 11-12-26
- [ ] Contraste du texte mesuré avec un outil (ex. WebAIM Contrast Checker) : **≥ 4,5:1** pour le texte normal, **≥ 3:1** pour le grand texte ; noter la valeur mesurée dans le MD — Réalisé : … / Date : …
- [x] Zones tactiles ≥ 24×24 px en AA, cible 44×44 px pour les boutons — Réalisé : partiel/code (recherche header 44x44, boutons qty 44x44, pagination min 44x44) / Date : 11-12-26
- [x] Affichage correct sur téléphone : grille qui s'adapte, tableaux scrollables, menu accessible — Réalisé : partiel/code (media queries, table-wrapper, layouts responsive) / Date : 11-12-26
- [ ] Faire tester le parcours « prendre une commande » par **au moins une personne extérieure au binôme** ; noter ses remarques et les corrections apportées dans le MD — Réalisé : … / Date : …
- [x] Ajouter maquettes et charte au dépôt (`docs/maquettes/`, `docs/charte.md`) — Réalisé : charte + dossier maquettes créés (images maquettes à ajouter) / Date : 11-12-26
- [ ] Cocher les 5 cases de l'étape 9 — Réalisé : … / Date : …

---

## 11. Étape 10 — Jalon final et démonstration

### 11.1 Livrables

- [ ] Dépôt Git propre, historique lisible (messages `nom fonctionnalité`, `fait` / `wip`) — Réalisé : … / Date : …
- [ ] `README` à jour : installation, `composer install`, `composer db:init`, lancement, comptes de démonstration — Réalisé : … / Date : …
- [ ] `schema.sql` et `seed.sql` à jour (stock, image_produit, orders_status, deleted_at) — Réalisé : … / Date : …
- [ ] Maquettes et charte ajoutées au dépôt — Réalisé : … / Date : …
- [ ] Note de recherche complète : 18 pistes niveau 1 + pistes niveau 2, sources incluses — Réalisé : … / Date : …
- [ ] Section « Usage de l'IA » du MD complétée au fur et à mesure — Réalisé : … / Date : …
- [ ] Remplir le **Journal de séance**, la **Répartition globale** et le **Bilan du binôme** du MD niveau 2 — Réalisé : … / Date : …
- [ ] Noter l'**adresse du dernier commit** — Réalisé : … / Date : …

### 11.2 Scénario de démonstration (à répéter par les deux membres)

- [ ] S'inscrire, puis se connecter — Réalisé : …
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger — Réalisé : …
- [ ] Ajouter deux produits au panier, créer une commande de deux lignes, vérifier le total — Réalisé : …
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles — Réalisé : …
- [ ] Tenter une action interdite avec un compte utilisateur (ouvrir la commande d'un autre, valider une commande) et obtenir un refus clair — Réalisé : …
- [ ] Supprimer un produit avec confirmation, vérifier qu'il disparaît des listes mais reste dans l'historique ; tenter la suppression définitive avec une ligne de commande → refus — Réalisé : …
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes — Réalisé : …
- [ ] Changer son mot de passe en saisissant l'ancien — Réalisé : …
- [ ] Cocher les 5 cases de l'étape 10 — Réalisé : … / Date : …

---

## 12. Conseil d'enchaînement (dépendances)

1. **Prérequis (§1)** — sans quoi les droits du niveau 2 reposent sur une session périmée.
2. **Schéma + étape 1** — produits/catégories/images/stock, nécessaires aux commandes.
3. **Étape 2** — panier, commandes, lignes, statuts, propriété, stock.
4. **Étape 3** — tri/recherche sur les listes créées aux étapes 1 et 2.
5. **Étape 4** — durcir tous les formulaires écrits aux étapes 1 et 2.
6. **Étape 5** — suppression logique sur les mêmes entités.
7. **Étape 6** — tableau de bord (dépend des commandes et statuts).
8. **Étapes 7, 8, 9** — profil, retours utilisateurs, design.
9. **Étape 10** — jalon et démonstration.

## 13. Définition de « terminé »

- [ ] Les 10 tableaux/cases du MD niveau 2 sont cochés avec date et ETU1/ETU2/LD.
- [ ] Tous les champs `…` du MD niveau 2 sont remplis (choix de modélisation, explication du total, test de droits, chemin d'un filtre, test grand volume, règle de suppression, graphique, requête SQL, test profil, écrans testés, remarques utilisateur, usage IA, journal, répartition, bilan, dernier commit).
- [ ] Le scénario de démonstration passe du début à la fin sans erreur, avec les deux membres.
- [ ] Aucune modification directe de `app/database.sqlite` : toute évolution passe par `db/schema.sql`, `db/seed.sql` et `composer db:init`.
