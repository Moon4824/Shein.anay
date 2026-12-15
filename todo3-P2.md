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

## Étape 1 — Corbeille et restauration
### État actuel à vérifier
- [ ] `product.deleted_at` et `order.deleted_at` existent déjà ; corbeilles `/products/trash` et `/orders/trash` en place (à vérifier : liste des seuls éléments supprimés).
- [ ] Restauration `POST /products/@id/restore` et `POST /orders/@id/restore` déjà présents — vérifier le contrôle de rôle (gestionnaire/admin) et le refus 403 pour un client.
- [ ] Suppression définitive `POST /products/@id/delete-permanent` et `POST /orders/@id/delete-permanent` déjà réservée à l'admin — vérifier la cascade sur les tables liées.

### À adapter / compléter
- [ ] Confirmer que la restauration ne fait que `UPDATE ... SET deleted_at = NULL` sur le parent ; ne pas ajouter de `deleted_at` sur les tables liées.
- [ ] Confirmer que `restore` et `deletePermanent` écrivent dans `audit_log` (`product_restored`, `product_deleted`, `order_restored`, `order_deleted`) avec l'auteur.
- [ ] Ajouter un libellé dans la corbeille rappelant que le vidage est manuel et que la suppression définitive est irréversible (décision « pas de vidage auto »).
- [ ] (Optionnel) Index sur `deleted_at` pour leslistes corbeille si les volumes le justifient.

### Tests
- [ ] Supprimer un produit → présent dans `/products/trash` → restaurer → absent de la corbeille et présent dans la liste normale ; vérifier que ses images et son historique de prix sont intacts.
- [ ] Même parcours pour une commande ; vérifier lignes et historique des statuts intacts.
- [ ] Refus 403 pour un client qui tente de restaurer ; 403 pour un gestionnaire qui tente une suppression définitive.
- [ ] Vérifier les lignes correspondantes dans `/admin/journal`.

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

## Étape 3 — Préférences de l'utilisateur
### DB / schéma
- [ ] Créer `user_preference` : `user_id INTEGER PRIMARY KEY`, `langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr','en'))`, `notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0,1))`, FK `user(id) ON DELETE CASCADE`.
- [ ] **Ne pas** insérer de lignes dans `seed.sql` (décision : aucune ligne à l'inscription).

### Langue
- [ ] Créer `app/lang/fr.php` et `app/lang/en.php` (tableaux de clés).
- [ ] Helper global `t(string $key)` dans `app/helpers.php` : lit `$_SESSION['user']['langue'] ?? 'fr'`, retourne le libellé ou la clé si absent.
- [ ] Traduire noms de pages, menu/navigation et fil d'Ariane (`app/views/partials/header.php`, `breadcrumb.php`, titres) via `t()`.
- [ ] Ne pas traduire les données produits/commandes.

### Modèle des préférences
- [ ] `app/models/UserPreferenceModel.php` : `find(int $userId): ?array`, `save(int $userId, string $langue, bool $notifications): void` (INSERT ... ON CONFLICT DO UPDATE).
- [ ] Au login réussi, lire la ligne ; si absente, poser `$_SESSION['need_preferences'] = true` ; sinon mettre `langue`/`notifications` en session.

### Modale après connexion
- [ ] Dans `app/views/layout.php`, si `$_SESSION['need_preferences']` est vrai et qu'un utilisateur est connecté, afficher la modale : choix `fr`/`en`, case notifications, boutons « Enregistrer » et « Ignorer », CSRF + `_form_token`.
- [ ] `GET/POST /preferences` : enregistre la ligne, efface le drapeau, recharge la page courante (champ `redirect` sûr via `safe_redirect()`) avec la nouvelle langue.
- [ ] `POST /preferences/ignore` : efface seulement le drapeau de session ; aucune ligne créée → la modale revient au prochain login.
- [ ] `app/js/app.js` : ouverture/fermeture de la modale, sans dépendance externe ; prévoir un lien de repli vers `/preferences`.

### Icône de notification dans la nav bar
- [ ] Ajouter l'icône dans les deux variantes du header (boutique et administration), visible pour les utilisateurs connectés.
- [ ] `POST /preferences/notifications/toggle` avec CSRF + `_form_token` : inverse le réglage en base et en session, puis recharge la page.
- [ ] État visuel de l'icône (normale / barrée) synchronisé avec la valeur enregistrée.
- [ ] `DashboardController` masque les alertes si `notifications = 0` ; les e-mails de sécurité ne sont pas concernés.

### Tests
- [ ] Choisir `en` dans la modale → menu et titres en anglais après rechargement.
- [ ] Déconnexion puis connexion en navigation privée → préférences retrouvées, pas de modale.
- [ ] Ignorer la modale → elle réapparaît au prochain login, pas de ligne en base.
- [ ] Cliquer sur l'icône → notifications désactivées → alertes masquées ; re-clic → alertes visibles.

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
- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git.
- [ ] Droits vérifiés sur chaque route, y compris `/preferences`, `/admin/journal`, les corbeilles et les nouveaux filtres.
- [ ] Base SQLite recréée de zéro depuis `schema.sql` + `seed.sql`, sans erreur.
- [ ] Parcours principaux relus sur téléphone et sur ordinateur.
- [ ] README : « aucune fonctionnalité prévue non terminée ; tests automatisés optionnels non réalisés ».
- [ ] Pas de tests automatisés pour l'instant (décision du 15-12-26).

## Étape 6 — Jalon final et démonstration
- [ ] Dépôt Git propre, historique de commits lisible, petits commits avec messages simples.
- [ ] README à jour (installation, lancement, comptes démo, e-mails simulés, préférences, alertes).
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
