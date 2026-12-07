# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ                                       | Valeur                                                                          |
| ------------------------------------------- | ------------------------------------------------------------------------------- |
| Membre 1 (nom, prénom)                     | Iantra16                                                                        |
| ETU 1 (numéro étudiant du membre 1)       | ETU003970                                                                       |
| Membre 2 (nom, prénom)                     | Moon4824                                                                        |
| ETU 2 (numéro étudiant du membre 2)       | ETU003967                                                                       |
| Contexte choisi (gargote, papeterie, autre) | Vente en ligne                                                                  |
| Nom du projet                               | Shein.anay                                                                      |
| Adresse du dépôt Git                      | [github.com/Moon4824/Shein.anay.git](https://github.com/Moon4824/Shein.anay.git) |

**Entités à prévoir :** User, Customer, Category, Product, Order, OrderLine. Une entité AuditLog (journal des actions) est possible en niveau avancé. Dans notre modèle, `user` joue aussi le rôle de client (pas d'entité `Customer` séparée).

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape                                                | Statut   | Date de fin      |
| - | ----------------------------------------------------- | -------- | ---------------- |
| 1 | Organisation du binôme                               | Terminé | 07-12-26         |
| 2 | Environnement installé                               | Terminé | 07-12-26         |
| 3 | Premier « Hello » avec Flight                       | Terminé | 07-12-26 (10min) |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07-12-26 (1h)    |
| 5 | Modèle de données et base SQLite                    | Terminé | 07-12-26         |
| 6 | Première entité de bout en bout (clients)           | Terminé | 08-12-26         |
| 7 | Authentification et rôles                            | Terminé  | 08-12-26         |
| 8 | Maquettes et retours visuels                          | À faire | …               |
| 9 | Jalon de fin de séance                               | À faire | …               |

---

## Étape 1 : Organisation du binôme

- [X] Contexte et nom du projet choisis
- [X] Dépôt Git partagé créé, les deux membres y ont accès
- [X] `.gitignore` en place (au minimum `vendor/`)
- [X] Règles de travail écrites (branches, messages de commit) : nom fonctionnalites, fait / wip

**Répartition du travail pour cette étape : ...**

1. Recherche
2. Conception

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [X] PHP installé (version : 8.3.6 )
- [X] Composer installé (version : 2.7.1)
- [X] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [X] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :**

L'activation de l'extension , l'autre devaient chercher la ligne correspondant et la decomenter

---

## Étape 3 : Premier « Hello » avec Flight

- [X] FlightPHP installé
- [X] Une première route répond dans le navigateur
- [X] Choix de départ : minimal / squelette (barrer la mention inutile)
- [X] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Une requete passe d'abord par le navigateur qui est transmit dans le route, et le route decrit quelle controller et quelle url est liee a la requete, et dit ou allez , ca passe dans le controller et prends les reponses, qui sont ensuite envoyer vers les routes et les affichent dans le navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [X] Cahier des charges lu par les deux membres
- [X] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [X] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action                            | Visiteur | Utilisateur | Gestionnaire | Administrateur |
| --------------------------------- | -------- | ----------- | ------------ | -------------- |
| consulter les listes des produits | oui      | oui         | oui          | oui            |
| effectuer un achat                | non      | oui         | non          | non            |
| nécessite une connexion          | non      | oui         | oui          | oui            |
| ajout/modifie/supprimer produit   | non      | non         | oui          | oui            |
| gérer les comptes et les rôles  | non      | non         | non          | oui            |

**Pistes de recherche traitées :**

| Piste                     | Réponse en 3 à 5 lignes                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   | Source consultée                                                                                                                                                                                                                                                                                          |
| ------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Authentification          | Un mot de passe ne se stocke jamais en clair : on stocke son empreinte (hash) salée, calculée avec un algorithme lent conçu pour cela (Argon2id ou bcrypt). En PHP : `password_hash()` à l'inscription et `password_verify()` à la connexion (le sel est généré automatiquement). **Session ou jeton :** avec une session, l'identité reste côté serveur et le navigateur ne porte qu'un identifiant aléatoire dans un cookie ; avec un jeton (JWT), l'identité est dans un jeton signé que le client renvoie, difficile à révoquer avant son expiration. **Choix :** session PHP (cookie HttpOnly, SameSite), car l'application est rendue côté serveur et la déconnexion invalide vraiment la session. | [OWASP Password Storage](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html) · [PHP password_hash](https://www.php.net/manual/fr/function.password-hash.php) · [OWASP Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) |
| Autorisation              | L'authentification vérifie **qui** est la personne (identité) ; l'autorisation vérifie **ce qu'elle a le droit de faire** (rôle, propriété de la donnée). Les droits se vérifient **côté serveur, à chaque requête** (middleware sur chaque route, puis contrôle de la donnée demandée), jamais seulement en masquant un bouton. Le rôle est lu en base ou en session, jamais envoyé par le client. Principe : tout est refusé par défaut, sauf ce qui est explicitement autorisé.                                                                                                                                                                                                                    | [OWASP Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) · [OWASP Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)                                                                                               |
| Navigation                | Une route associe une adresse (URL) et une méthode HTTP (GET, POST) à la fonction qui produit la réponse (ex. `GET /clients/12`). Une adresse inexistante doit renvoyer le code HTTP **404** avec une page personnalisée (message clair et lien vers l'accueil). Avec Flight, on le fait en définissant le comportement `notFound`.                                                                                                                                                                                                                                                                                                                                                                                          | [Flight : routage](https://docs.flightphp.com/learn/routing) · [MDN : erreur 404](https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404)                                                                                                                                                                |
| Liste                     | La pagination se fait **côté serveur** : SQL `LIMIT` et `OFFSET`, plus un `COUNT(*)` pour le nombre de pages, donc seules les lignes de la page sont chargées. Le tri et le filtre se font aussi **en SQL** (`ORDER BY`, `WHERE ... LIKE`), à partir de paramètres d'URL (`?page=2&sort=nom&q=ra`) qui permettent de garder l'état et de partager le lien. Le nom de la colonne de tri ne peut pas être paramétré dans une requête préparée : on le choisit dans une liste blanche. AJAX n'est qu'un moyen de transport, le calcul reste côté serveur.                                                                                                                                                | [SQLite : LIMIT/OFFSET](https://www.sqlite.org/lang_select.html#limitoffset) · [OWASP SQL Injection Prevention](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html)                                                                                                   |
| Détail                   | **N+1 :** 1 requête pour lire l'élément (ou la liste), puis N requêtes supplémentaires, une par donnée liée, ce qui ralentit la page. On l'évite avec un `JOIN` ou une seule requête `WHERE id IN (...)` (ex. commande, lignes et produits en 1 ou 2 requêtes). **Identifiant inexistant :** la requête ne renvoie rien, on répond par une page 404 claire, jamais une page blanche ni une erreur SQL.                                                                                                                                                                                                                                                                                                          | [Laravel : eager loading (explique le N+1)](https://laravel.com/docs/eloquent-relationships#eager-loading) · [MDN : erreur 404](https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404)                                                                                                                  |
| Formulaire                | **Où valider :** côté serveur, obligatoirement (types, longueurs, formats, unicité) ; la validation côté navigateur n'est qu'un confort, car elle est contournable. En cas d'erreur, on réaffiche le formulaire avec la saisie conservée et un message par champ. **Double envoi :** désactiver le bouton après le clic, et appliquer le motif Post/Redirect/Get (redirection après succès, donc un rafraîchissement ne renvoie pas le POST). Le jeton CSRF est une autre protection : il bloque les requêtes forgées depuis un autre site, pas le double clic.                                                                                                                                                  | [OWASP Input Validation](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html) · [Post/Redirect/Get](https://en.wikipedia.org/wiki/Post/Redirect/Get) · [OWASP CSRF](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)     |
| Suppression               | **Logique ou définitive :** suppression logique (colonne `deleted_at`, ligne masquée des listes, restauration via une corbeille) pour les données qui ont un historique (clients, produits, commandes) ; suppression définitive réservée à l'administrateur. **Données liées :** on n'efface pas l'historique en cascade, on utilise `ON DELETE RESTRICT` (ou un blocage avec message). La cascade ne sert que pour une dépendance pure (ex. lignes d'une commande supprimée définitivement). Avec SQLite, il faut activer `PRAGMA foreign_keys = ON`, sinon les clés étrangères sont ignorées. Une confirmation est demandée avant l'action.                                                            | [SQLite : clés étrangères](https://www.sqlite.org/foreignkeys.html)                                                                                                                                                                                                                                      |
| Tableau de bord           | **Indicateurs retenus** (calculables depuis notre modèle) : chiffre d'affaires de la période, nombre de commandes par statut, panier moyen (CA divisé par nombre de commandes), nouveaux clients, produits les plus vendus ou en rupture. Le « nombre de visiteurs » est écarté : nous n'avons aucun suivi de visites. **Graphiques :** barres pour comparer des catégories (ventes par catégorie), courbe pour l'évolution dans le temps (CA par mois), camembert seulement pour une composition avec peu de parts. Les totaux doivent venir des mêmes requêtes que les listes pour rester cohérents.                                                                                                             | [Atlassian : choisir un graphique](https://www.atlassian.com/data/charts/how-to-choose-data-visualization)                                                                                                                                                                                                  |
| Profil et paramètres     | Les modifications sensibles exigent de **ressaisir le mot de passe actuel** : changement de mot de passe, changement d'e-mail (avec confirmation par un lien envoyé à la nouvelle adresse), suppression du compte. Le rôle n'est **jamais** modifiable depuis le profil, seul l'administrateur le change depuis la gestion des comptes. Après un changement de mot de passe, on régénère l'identifiant de session.                                                                                                                                                                                                                                                                                                       | [OWASP Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)                                                                                                                                                                                                      |
| Retour utilisateur        | **États à prévoir pour chaque écran :** chargement, liste vide, succès, erreur. Les messages de succès et d'erreur s'affichent après l'action (message « flash » en session), restent assez longtemps, combinent texte et icône (pas la couleur seule) et sont annoncés aux lecteurs d'écran (`role="status"` ou `role="alert"`). **Erreur sans détail technique :** dire ce qui s'est passé et quoi faire (« L'enregistrement a échoué, réessayez »), et garder la trace technique dans le journal serveur (Tracy), jamais à l'écran.                                                                                                                                                                 | [NN/g : messages d&#39;erreur](https://www.nngroup.com/articles/error-message-guidelines/) · [WCAG : ne pas utiliser la couleur seule](https://www.w3.org/WAI/WCAG22/Understanding/use-of-color.html)                                                                                                       |
| Comprendre l'utilisateur  | Un **persona** est un utilisateur type fictif, construit à partir d'observations ou d'entretiens, qui représente un groupe : nom, contexte, objectifs, frustrations (pas seulement l'âge). Un **parcours utilisateur** décrit les étapes qu'une personne suit pour atteindre un objectif (ex. de l'ouverture du site à la commande confirmée), avec ses actions, ses ressentis et les points de blocage.                                                                                                                                                                                                                                                                                                                 | [NN/g : personas](https://www.nngroup.com/articles/persona/) · [NN/g : journey mapping](https://www.nngroup.com/articles/customer-journey-mapping/)                                                                                                                                                         |
| Structurer l'information  | Un menu est un outil d'orientation : on regroupe les entrées selon les tâches et le vocabulaire des utilisateurs, pas selon la structure de la base ou un inventaire du site, avec peu d'entrées et un menu adapté au rôle. Le **tri par cartes** est une méthode où des utilisateurs regroupent et nomment des cartes (une par contenu ou fonction) ; cela révèle leur logique et sert à construire l'arborescence.                                                                                                                                                                                                                                                                                                        | [NN/g : card sorting](https://www.nngroup.com/articles/card-sorting-definition/)                                                                                                                                                                                                                            |
| Identité visuelle        | Une **charte graphique** est le document qui fixe les règles d'usage de l'identité visuelle : logo, palette (codes couleur), typographies et tailles, icônes, espacements, ton, avec des exemples d'usage et d'interdits. Elle garantit la cohérence de l'application.                                                                                                                                                                                                                                                                                                                                                                                                                                                            | [Wikipédia : charte graphique](https://fr.wikipedia.org/wiki/Charte_graphique)                                                                                                                                                                                                                             |
| Mise en forme             | Pratiques courantes : une **grille** (souvent 12 colonnes) pour aligner les éléments ; une **échelle d'espacement** en multiples de 8 px (8, 16, 24, 32...), appelée « baseline grid 8dp » dans Material Design ; une **hiérarchie typographique** avec quelques tailles définies à l'avance (titre, sous-titre, texte, légende). Nous les fixerons dans des variables CSS.                                                                                                                                                                                                                                                                                                                                     | [Material Design : spacing methods](https://m2.material.io/design/layout/spacing-methods.html) · [Material 3 : type scale](https://m3.material.io/styles/typography/type-scale-tokens)                                                                                                                      |
| Couleur et accessibilité | **Contraste minimal (WCAG 2.2, niveau AA) :** 4,5:1 pour le texte normal, 3:1 pour le grand texte et pour les composants d'interface. **Zone tactile :** minimum 24×24 px CSS en AA (critère 2.5.8) ; 44×44 px est recommandé (critère 2.5.5 en AAA et Apple HIG). Nous viserons 44 px pour les boutons.                                                                                                                                                                                                                                                                                                                                                                                                                   | [WCAG 1.4.3 : contraste](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html) · [WCAG 2.5.8](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html) · [WCAG 2.5.5](https://www.w3.org/WAI/WCAG22/Understanding/target-size-enhanced.html)                                      |
| Composants cohérents     | Un **design system** est un référentiel partagé qui rassemble des composants réutilisables (boutons, champs, tableaux, alertes), des règles (couleurs, typographie, espacements) et leur documentation. Dans notre projet : un fichier CSS avec variables (couleurs, espacements) et des morceaux de vue PHP réutilisés partout.                                                                                                                                                                                                                                                                                                                                                                                               | [NN/g : design systems 101](https://www.nngroup.com/articles/design-systems-101/)                                                                                                                                                                                                                           |
| Retour visuel et états   | États à dessiner pour un composant : par défaut, survol (hover), focus clavier visible, actif (pressé), désactivé, chargement, erreur, succès. Ils informent l'utilisateur de ce qui se passe (visibilité de l'état du système).                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  | [NN/g : 10 heuristiques](https://www.nngroup.com/articles/ten-usability-heuristics/) · [Material 3 : states](https://m3.material.io/foundations/interaction/states/overview)                                                                                                                                |
| Prototyper et tester      | **Outils de maquette :** Figma, Penpot (open source), Balsamiq, ou croquis sur papier. **Test avec peu d'utilisateurs :** environ 5 personnes suffisent pour repérer la majorité des problèmes d'un test qualitatif (Nielsen : environ 85 %). On donne des scénarios concrets (« créez une commande »), on observe sans aider, on note les blocages, on corrige puis on refait un test.                                                                                                                                                                                                                                                                                                                                  | [NN/g : tester avec 5 utilisateurs](https://www.nngroup.com/articles/why-you-only-need-to-test-with-5-users/)                                                                                                                                                                                               |

## Étape 5 : Modèle de données et base SQLite

- [X] Attributs, types, clés et contraintes définis pour chaque entité
- [X] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [X] Fichier `schema.sql` écrit
- [X] Fichier `seed.sql` avec des données de démonstration
- [X] Base SQLite créée à partir des scripts
- [X] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

| Entité             | Clé primaire et contraintes principales                                                                                                                                        | Suppression logique ou physique                                                                                                                                                |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `role`            | `id`; `nom` obligatoire et unique.                                                                                                                                          | Pas de suppression logique. Suppression physique interdite si des utilisateurs utilisent ce rôle (`RESTRICT`).                                                              |
| `user`            | `id`; nom, prénom, email, mot de passe et rôle obligatoires; email unique; `role_id` référence `role.id`; `estvalid` vaut `0` ou `1`.                           | Suppression logique avec `estvalid` : `1` signifie actif, `0` désactivé. Suppression physique interdite si l’utilisateur est lié à une commande (`RESTRICT`).     |
| `categorie`       | `id`; nom obligatoire et unique.                                                                                                                                              | Pas de suppression logique. Suppression physique interdite si des produits lui sont associés (`RESTRICT`).                                                                  |
| `product`         | `id`; nom, prix et catégorie obligatoires; prix supérieur ou égal à zéro; `categorie_id` référence `categorie.id`.                                                 | Pas de suppression logique. Suppression physique interdite si le produit apparaît dans une ligne de commande (`RESTRICT`). Son historique de prix est supprimé en cascade. |
| `historique_prix` | `id`; `product_id` et `PU` obligatoires; `PU` supérieur ou égal à zéro; `product_id` référence `product.id`.                                                  | Pas de suppression logique. Suppression physique en cascade avec le produit (`CASCADE`).                                                                                     |
| `order`           | `id`; utilisateur, montant et date obligatoires; montant supérieur ou égal à zéro; date définie par défaut à la date courante; `client_id` référence `user.id`.  | Pas de suppression logique. La suppression physique entraîne celle des lignes associées (`CASCADE`).                                                                       |
| `orderline`       | `id`; commande, produit, quantité et prix obligatoires; quantité supérieure à zéro; prix supérieur ou égal à zéro; références vers `order.id` et `product.id`. | Pas de suppression logique. Suppression physique en cascade avec la commande. Un produit référencé ne peut pas être supprimé (`RESTRICT`).                              |

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction                                               | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------ | ---- | -------- | ---------------------------------------- |
| Liste                                                  | [x]  | 08-12-26 | ETU003970                                |
| Pagination                                             | [x]  | 08-12-26 | ETU003970                                |
| Détail                                                | [x]  | 08-12-26 | ETU003970                                |
| Page 404 pour un identifiant inexistant                | [x]  | 08-12-26 | ETU003970                                |
| Formulaire de création avec validation côté serveur | [x]  | 08-12-26 | ETU003970                                |
| Modification                                           | [x]  | 08-12-26 | ETU003970                                |
| Suppression avec confirmation                          | [x]  | 08-12-26 | ETU003970                                |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Le code suit une organisation MVC stricte : `app/config/routes.php` associe une URL et une méthode HTTP à une méthode de contrôleur, `ClientController` orchestre la validation et les redirections, `UserModel` centralise toutes les requêtes SQL, et les vues `app/views/clients/*` ne font qu'afficher. Le chargeur automatique de Flight évite tout `require`. Toute sortie HTML passe par `e()` (`htmlspecialchars`) pour éviter les injections.

La gestion des erreurs est séparée : un identifiant ou une adresse inexistante renvoie une page 404 personnalisée avec le code HTTP 404 ; les erreurs techniques (SQL, exceptions) restent dans Tracy (`app/log/`) et ne sont jamais affichées à l'écran. Les messages utilisateur passent par des messages flash en session, affichés une seule fois avec `role="status"` / `role="alert"` et une icône (pas la couleur seule).

La validation est exclusivement côté serveur : longueurs du nom et du prénom, format de l'e-mail, unicité de l'e-mail (en excluant l'enregistrement courant en modification) et mot de passe d'au moins 8 caractères haché avec `password_hash()`. En cas d'erreur, le formulaire est réaffiché avec la saisie conservée (`$_SESSION['old']`) et un message par champ.

Côté sécurité : le tri est limité à une liste blanche (`SORTABLE`), les identifiants sont castés en `int`, `role_id` et `estvalid` ne viennent jamais du formulaire (rôle « Utilisateur » lu en base, `estvalid = 1`), et la suppression est logique (`estvalid = 0`) pour conserver l'historique des commandes. Chaque formulaire porte un jeton CSRF roté et un jeton caché à usage unique anti double envoi, en plus du motif Post/Redirect/Get et de la désactivation du bouton.

La liste est paginée en SQL (`LIMIT`/`OFFSET` + `COUNT(*)`), la recherche et le tri se font en base, et l'état (`page`, `sort`, `q`) reste dans l'URL. La fiche client et ses commandes sont chargées en 2 requêtes pour éviter le N+1. L'accessibilité est prise en compte : échappement systématique, fil d'Ariane, `aria-sort` sur les colonnes triables, `aria-invalid` sur les champs en erreur et messages annoncés aux lecteurs d'écran.

---

## Étape 7 : Authentification et rôles

| Fonction                              | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------- | ---- | ---- | ---------------------------------------- |
| Inscription                           | [x]  | 08-12-26 | …                                     |
| Connexion avec mot de passe haché    | [x]  | 08-12-26 | …                                     |
| Déconnexion                          | [x]  | 08-12-26 | …                                     |
| Protection des pages selon le rôle   | [x]  | 08-12-26 | …                                     |
| Contrôle des droits sur chaque route | [x]  | 08-12-26 | …                                     |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Trois tentatives ont été faites avec le serveur PHP intégré, comptes de démonstration du `seed.sql` :

1. Un visiteur qui ouvre directement `/clients` est redirigé vers `/login` (code 303) avec un message flash : la page est bien protégée.
2. Connecté avec le compte `utilisateur@example.com`, l'ouverture de `/admin/users` renvoie le **code 403** et la page « Accès refusé » personnalisée : le contrôle de rôle s'applique bien côté serveur, même si l'adresse est saisie à la main.
3. Connecté avec `admin@example.com`, la même adresse `/admin/users` renvoie le code 200 : l'autorisation est bien accordée au rôle administrateur.

Un quatrième essai avec des identifiants inexistants affiche « Identifiants invalides. », sans préciser si l'e-mail existe. Le rôle est lu en base à la connexion puis conservé en session : un champ `role_id` ajouté au formulaire d'inscription est ignoré (la valeur est forcée à « Utilisateur »). Le test consistant à changer l'identifiant dans l'adresse (`/clients/12` → `/clients/13`) n'est pas un refus attendu ici : un utilisateur est un employé qui gère tous les clients de la structure, le contrôle porte donc sur le rôle et non sur la propriété de la donnée.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date     | Durée | Réalisé                                                                                                                                               | Reste à faire                        | Blocages |
| -------- | ------ | ------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------- | -------- |
| 08-12-26 | —     | Étape 6 : CRUD clients (liste paginée avec tri/recherche, détail + commandes, 404, création, modification, suppression logique) et feuille de style | Étape 7 : authentification et rôles | —       |

---

## Répartition globale du travail

| Membre   | Principales contributions |
| -------- | ------------------------- |
| Membre 1 | …                        |
| Membre 2 | …                        |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
