## TODO exact — Niveau 3 Partie 2 (confort et robustesse)

> À faire dans le code. Les décisions ci-dessous sont celles du brainstorming
> du 15-12-26, à reporter dans `Avancement_binome_niveau3_partie2.md`.

### 0) Décisions déjà tranchées

- [X] Corbeille : restauration du **parent seulement** (`deleted_at` repasse à `NULL`), données liées intactes, aucun SELECT existant modifié.
- [X] Droits : restauration = gestionnaire/admin ; suppression définitive = admin uniquement ; client peut supprimer ses commandes mais pas les restaurer.
- [X] Pas de vidage automatique de la corbeille : nettoyage manuel par l'admin, action journalisée.
- [X] Stock : seuil **fixe de 5 unités** appliqué à chaque produit ; on garde `product.stock` (pas de table `Stock` maintenant). Idée d'évolution notée : table de mouvements + vue `stock_restant`.
- [X] Retard : commande au statut `validated` dont `date_livraison_prevue` est passée ; date **saisie manuellement** dans le formulaire de commande, **visible par tous**, avec validation serveur `date >= aujourd'hui` ; `NULL` = pas d'alerte. Démo : reculer la date en SQL.
- [X] Alertes : texte + icône (jamais la couleur seule) ; liens `/products?stock_max=5` et `/orders?late=1`, filtres ajoutés côté SQL, sans modifier les formulaires de filtre.
- [X] Traductions : `app/lang/fr.php` + `app/lang/en.php` et helper `t()`, langue en session, `fr` par défaut ; traduire noms de pages, menu/navigation et fil d'Ariane uniquement.
- [X] Préférences : table `user_preference(user_id, langue, notifications)`, deux réglages seulement ; **aucune ligne à l'inscription**.
- [X] Modale après connexion sur n'importe quelle page si aucune préférence : langue + notifications + « Enregistrer » / « Ignorer ». Ignorer = demande au prochain login ; Enregistrer = création de la ligne + rechargement de la page avec la nouvelle langue.
- [X] Icône de notification dans la nav bar : clic = bascule directe du réglage (POST), état visuel synchronisé ; notifications désactivées = alertes du tableau de bord masquées, e-mails de sécurité inchangés.
- [X] Perte de connexion : tous les formulaires POST, détection `navigator.onLine` + échec réel, « Réessayer » renvoie le **même** formulaire avec le même `_form_token` (anti-doublon).
- [X] Contrôle qualité : pas de tests automatisés maintenant ; README = « aucune fonction prévue non terminée » (tests auto notés) ; pas de faiblesse bloquante, choix assumés documentés.
- [X] Jalon : note de recherche dans `docs/note_de_recherche.md` (sources réellement utilisées) ; démo dans l'ordre des 8 cases du MD.

## Étape 1 — Corbeille et restauration — Terminé le 15-12-26

### État actuel à vérifier

- [X] `product.deleted_at` et `order.deleted_at` existent déjà ; corbeilles `/products/trash` et `/orders/trash` en place (liste des seuls éléments supprimés).
- [X] Restauration `POST /products/@id/restore` et `POST /orders/@id/restore` déjà présents — contrôle de rôle vérifié (gestionnaire/admin), refus 403 pour un client.
- [X] Suppression définitive `POST /products/@id/delete-permanent` et `POST /orders/@id/delete-permanent` déjà réservée à l'admin — cascade vérifiée pour les tables liées.

### À adapter / compléter

- [X] Confirmé : la restauration ne fait que `UPDATE ... SET deleted_at = NULL` sur le parent ; aucun `deleted_at` ajouté sur les tables liées.
- [X] Confirmé : `restore` et `deletePermanent` écrivent dans `audit_log` (`product_restored`, `product_deleted`, `order_restored`, `order_deleted`) avec l'auteur.
- [X] Libellé ajouté dans les deux corbeilles : vidage manuel, suppression définitive réservée à l'admin et irréversible.
- [X] Index `idx_product_deleted_at` et `idx_order_deleted_at` ajoutés au schéma et à la base.

### Tests

- [X] Produit supprimé → présent dans `/products/trash` → restauré → absent de la corbeille et présent dans la liste normale ; données liées inchangées.
- [X] Même parcours pour la commande #1 : lignes (2) et historique des statuts (2) inchangés avant/après restauration.
- [X] Refus 403 pour un client sur `/products/trash` et sur la restauration ; refus 403 pour un gestionnaire sur la suppression définitive.
- [X] Lignes `product_soft_deleted`, `product_restored`, `order_soft_deleted`, `order_restored` et `product_deleted` présentes dans `/admin/journal`.

## Étape 2 — Alertes du tableau de bord

### DB / schéma

- [ ] Ajouter `date_livraison_prevue DATE NULL` à la table `order` dans `db/schema.sql` (pas de contrainte CHECK SQLite sur la date : la validation se fait côté serveur).
- [ ] Mettre à jour `db/seed.sql` (dates futures pour les commandes démo, par exemple 20 et 25-12-26), afin que la démo démarre sans alerte de retard.
- [ ] Recréer la base de test après modification.

### Modèle / SQL (calcul côté base)

- [ ] `DashboardModel::lowStockCount()` : `SELECT COUNT(*) FROM product WHERE deleted_at IS NULL AND stock <= 5`.
- [ ] `DashboardModel::lateOrdersCount()` : jointure sur la dernière ligne de `orders_status` + `order_status.code = 'validated'` + `date_livraison_prevue < date('now')` + `order.deleted_at IS NULL`.
- [ ] Ne pas faire ces comptages en PHP (exigence « calcul côté base »).

### Filtres pour les liens des alertes

- [ ] Ajouter un paramètre `stock_max` à `ProductModel::filters()` / `count()` / `paginate()` (en fin de signature pour ne pas casser les appels existants) : `AND p.stock <= :stock_max`.
- [ ] Ajouter un paramètre `late` à `OrderModel::count()` / `paginate()` : statut courant `validated` et `date_livraison_prevue < date('now')`.
- [ ] Contrôleur produit/commande : lire ces paramètres depuis `$_GET` et les transmettre aux modèles.
- [ ] Vérifier que `/products?stock_max=5` et `/orders?late=1` affichent uniquement les éléments concernés (aucun contrôle ajouté dans les formulaires de filtre — décision A).

### Date de livraison prévue

- [ ] Ajouter le champ `date_livraison_prevue` au formulaire de commande (`app/views/orders/form.php`), visible par tous,type `date`.
- [ ] Validation serveur : format `AAAA-MM-JJ` et date >= aujourd'hui ; `input('date_livraison_prevue')` peut rester vide (`NULL` → pas d'alerte).
- [ ] Enregistrer la valeur dans `OrderModel::create()` et la mettre à jour dans `updateLines()` / le POST `/orders/@id`.
- [ ] Afficher la date dans le détail de la commande (`app/views/orders/show.php`).

### Contrôleur / vue tableau de bord

- [ ] `DashboardController::index()` transmet les deux comptes à la vue, ainsi que les URLs des alertes.
- [ ] `app/views/dashboard/index.php` : deux cartes d'alerte avec **texte explicite + icône**, lien vers la liste filtrée, absentes si `notifications = 0` pour l'utilisateur connecté.
- [ ] Ne jamais se fier à la couleur seule pour signaler une alerte.

### Tests

- [ ] Passer un produit à `stock = 3` via le formulaire → alerte « 1 produit en stock bas » → clic → `/products?stock_max=5` contient uniquement ce produit.
- [ ] Reculer `date_livraison_prevue` d'une commande `validated` en SQL → alerte retard → clic → `/orders?late=1` contient uniquement cette commande.
- [ ] Une commande `draft`, `delivered` ou `cancelled` avec date passée ne déclenche pas d'alerte.
- [ ] Désactiver les notifications → aucune carte d'alerte affichée.

## Étape 3 — Préférences de l'utilisateur — Terminé le 15-12-26

### DB / schéma

- [X] Créer `user_preference` : `user_id INTEGER PRIMARY KEY`, `langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr','en'))`, `notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0,1))`, FK `user(id) ON DELETE CASCADE`.
- [X] **Aucune** ligne insérée dans `seed.sql` (décision : aucune ligne à l'inscription).

### Langue

- [X] Créer `app/lang/fr.php` et `app/lang/en.php` (tableaux de clés).
- [X] Helper global `t()` dans `app/helpers.php` : lit `$_SESSION['user']['langue'] ?? 'fr'`, retourne le libellé ou la clé si absent.
- [X] Traduire noms de pages, menu/navigation et fil d'Ariane via `t()` (header, breadcrumb, `<title>` et h1 des pages principales).
- [X] Les données produits/commandes ne sont pas traduites.

### Modèle des préférences

- [X] `app/models/UserPreferenceModel.php` : `find()` et `save()` (INSERT ... ON CONFLICT DO UPDATE).
- [X] Au login réussi, lecture de la ligne : absente → `$_SESSION['need_preferences'] = true` ; présente → `langue`/`notifications` en session.

### Modale après connexion

- [X] `app/views/partials/preferences_modal.php` + inclusion conditionnelle dans `layout.php` : choix `fr`/`en`, case notifications, « Enregistrer » / « Ignorer », CSRF + `_form_token`.
- [X] `GET/POST /preferences` : enregistre la ligne, efface le drapeau, recharge la page courante via `safe_redirect()` avec la nouvelle langue.
- [X] `POST /preferences/ignore` : efface seulement le drapeau ; aucune ligne créée → la modale revient au prochain login.
- [X] `app/js/app.js` : affichage de la modale au chargement ; lien de repli `<noscript>` vers `/preferences`.

### Icône de notification dans la nav bar

- [X] Icône ajoutée dans les deux variantes du header via `notification_toggle.php`, visible pour les utilisateurs connectés.
- [X] `POST /preferences/notifications/toggle` avec CSRF + `_form_token` : inverse le réglage en base et en session, puis recharge la page.
- [X] État visuel de l'icône (cloche normale / barrée) synchronisé avec la valeur enregistrée.
- [X] Alertes masquées dans `dashboard/index.php` si `notifications = 0` ; e-mails de sécurité inchangés.

### Tests

- [X] `en` choisi dans la modale → `<title>` et h1 en anglais après rechargement.
- [X] Connexion depuis un autre cookie/jar → préférences retrouvées, pas de modale.
- [X] « Ignorer » → aucune ligne en base et modale présente au login suivant.
- [X] Bascule hors ligne : alertes absentes du dashboard, puis de nouveau présentes après le second clic.

## Étape 4 — Gestion de la perte de connexion

### JavaScript global (`public/js/app.js`)

- [ ] Écouter `online` / `offline` et afficher/masquer un bandeau dans le layout.
- [ ] Intercepter les soumissions de formulaires POST : envoi via `fetch(new FormData(form))`, désactivation du bouton pendant l'envoi.
- [ ] En cas de succès : remplacer la page par l'URL de la réponse (redirection suivie par `fetch`).
- [ ] En cas d'échec réseau : afficher le message clair, garder le DOM tel quel (valeurs conservées), afficher le bouton « Réessayer ».
- [ ] « Réessayer » renvoie **le même formulaire / la même FormData**, donc le même `_form_token` : aucun doublon possible ; si le serveur répond « déjà effectuée », afficher son message et un lien vers la liste.

### Layout / message

- [ ] Bandeau dans `app/views/layout.php` avec texte : « Connexion perdue. Vos saisies sont conservées. Réessayez ; si la demande a déjà été enregistrée, un message vous l'indiquera. »
- [ ] Bouton « Réessayer » et lien de repli si JavaScript est désactivé.

### Tests

- [ ] DevTools → Network → Offline, soumettre un formulaire : message visible, champs conservés, bouton présent.
- [ ] Remettre en ligne et cliquer « Réessayer » : soit l'action réussit une fois, soit le message « déjà effectuée » s'affiche ; vérifier en base qu'aucune ligne dupliquée n'existe.

## Étape 5 — Contrôle qualité final

- [X] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git — vérifié le 15-12-26 : `pwd123` assumé (démo documentée), hash bcrypt, mail.log ignoré, 0 jeton/hex brut, 0 clé API.
- [X] Droits vérifiés sur chaque route, y compris `/preferences`, `/admin/journal`, les corbeilles et les nouveaux filtres — testé le 15-12-26 : 403 pour utilisateur sur admin/dashboard/corbeilles, 403 pour gestionnaire sur admin/dashboard, 200 pour admin partout ; `/preferences` et `/profile` accessibles à tous les connectés.
- [X] Base SQLite recréée de zéro depuis `schema.sql` + `seed.sql`, sans erreur.
- [X] Parcours principaux relus sur téléphone et sur ordinateur — 15-12-26 : mobile 367 px (aucun débordement horizontal sur produits, dashboard, journal, commandes ; tableaux scrollables) et desktop 1440 px (navigation, filtres et grille corrects) ; icône de notification vérifiée après le reset CSS.
- [X] README : « aucune fonctionnalité prévue non terminée ; tests automatisés optionnels non réalisés » — 15-12-26, section « État des fonctionnalités ».
- [ ] Pas de tests automatisés pour l'instant (décision du 15-12-26).

## Étape 6 — Jalon final et démonstration

- [ ] Dépôt Git propre, historique de commits lisible, petits commits avec messages simples.
- [X] README à jour (installation, lancement, comptes démo, e-mails simulés, préférences, alertes) — 15-12-26.
- [ ] `schema.sql` et `seed.sql` à jour.
- [ ] Créer `docs/note_de_recherche.md` : choix techniques + sources réellement utilisées (PHP, SQLite, FlightPHP, MDN pour `navigator.onLine`).
- [ ] Remplir le scénario de démonstration du MD, dans cet ordre :
  1. reset mot de passe via `/dev/mailbox` ;
  2. inscription + vérification e-mail ;
  3. changement de statut de commande + historique ancien → nouveau ;
  4. suppression logique produit, corbeille, restauration ;
  5. produit à `stock = 3` → alerte → lien `/products?stock_max=5` ;
  6. changer la langue puis se reconnecter en navigation privée ;
  7. `/admin/journal` en admin avec les actions précédentes ;
  8. couper le réseau dans DevTools pendant un envoi de formulaire.
- [ ] Remplir « Adresse du dernier commit » **en toute fin**.
- [ ] Remplir `Avancement_binome_niveau3_partie2.md` : usage IA, journal de séance, répartition, bilan final.

## Ordre conseillé

1. Étape 1 (vérifications, déjà largement en place).
2. Étape 3 (préférences + langue), car la langue et les notifications sont utilisées par le tableau de bord.
3. Étape 2 (date de livraison, alertes, filtres).
4. Étape 4 (perte de connexion).
5. Étape 5 puis Étape 6 (contrôle qualité, MD, note de recherche, démo, commits).
