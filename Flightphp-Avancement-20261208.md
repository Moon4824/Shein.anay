# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                                                          |
| ------------------------------------------- | ------------------------------------------------------------------------------- |
| Membre 1 (user git)                         | Iantra16                                                                        |
| ETU 1 (numéro étudiant du membre 1)       | ETU003970                                                                       |
| Membre 2 (user git)                         | Moon4824                                                                        |
| ETU 2 (numéro étudiant du membre 2)       | ETU003967                                                                       |
| Contexte choisi (gargote, papeterie, autre) | Vente en ligne                                                                  |
| Nom du projet                               | Shein.anay                                                                      |
| Adresse du dépôt Git                      | [github.com/Moon4824/Shein.anay.git](https://github.com/Moon4824/Shein.anay.git) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [X] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [X] Les rôles et la protection des routes fonctionnent
- [X] Les clients : liste, détail, création, modification et suppression avec confirmation
- [X] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [X] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** rien

---

## Vue d'ensemble

| #  | Étape                                         | Statut   | Date de fin |
| -- | ---------------------------------------------- | -------- | ----------- |
| 1  | Produits et catégories                        | Terminé | 09-12-26    |
| 2  | Commandes et lignes de commande                | Terminé | 10-12-26    |
| 3  | Tri, recherche et filtres                      | Terminé | 10-12-26    |
| 4  | Formulaires complets                           | Terminé | 10-12-26    |
| 5  | Suppression logique et suppression définitive | Terminé | 11-12-26    |
| 6  | Tableau de bord                                | Terminé | 11-12-26    |
| 7  | Profil et paramètres                          | Terminé | 11-12-26    |
| 8  | Navigation et retours à l'utilisateur         | Terminé | 11-12-26    |
| 9  | Design finalisé                               | Terminé | 11-12-26    |
| 10 | Jalon final et démonstration                  | À faire | …          |

---

## Étape 1 : Produits et catégories

| Fonction                                                            | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Tables `Category` et `Product` ajoutées au schéma             | [x]  | 08-12-26 | ETU 1                                    |
| Liste des produits avec leur catégorie                             | [x]  | 09-12-26 | ETU1                                     |
| Détail d'un produit                                                | [x]  | 09-12-26 | ETU1                                     |
| Création et modification d'un produit (prix, stock, catégorie)    | [x]  | 09-12-26 | ETU1                                     |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x]  | 09-12-26 | ETU1                                     |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

- `product.categorie_id` référence `categorie(id)` en `RESTRICT` : on ne supprime pas une catégorie encore utilisée par des produits. `image_produit.product_id` et `historique_prix.product_id` référencent `product(id)` en `CASCADE` : les images et l'historique des prix suivent le produit, sans stocker de liste dans une colonne texte.
- Les contraintes `prix_unit >= 0`, `PU >= 0` et `stock >= 0` sont vérifiées par SQLite, pas seulement par le formulaire. À chaque changement de prix, l'ancienne ligne d'`historique_prix` est clôturée (`date_fin`) puis une nouvelle est insérée, afin de conserver les prix passés.
- `image_produit` est une table séparée parce qu'un produit a plusieurs images : le champ `rang` permet de choisir la première affichée dans les cartes. L'ancienne colonne `url_image` a été supprimée au profit de cette table.
- La suppression logique passe par `product.deleted_at` : les listes et le détail filtrent `deleted_at IS NULL`, ce qui garde le produit dans l'historique des commandes à venir.

---

## Étape 2 : Commandes et lignes de commande

| Fonction                                                                  | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Tables `Order` et `OrderLine` ajoutées au schéma                    | [x]  | 10-12-26 | ETU 2                                    |
| Création d'une commande avec plusieurs lignes                            | [x]  | 10-12-26 | ETU 2                                    |
| Prix unitaire copié dans la ligne (`unit_price`)                       | [x]  | 10-12-26 | ETU 2                                    |
| Total de la commande recalculé à chaque modification des lignes         | [x]  | 10-12-26 | ETU 2                                    |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x]  | 10-12-26 | ETU 2                                    |
| Liste et détail d'une commande avec le client et les lignes              | [x]  | 10-12-26 | ETU 2                                    |
| Un utilisateur ne modifie que ses propres commandes                       | [x]  | 10-12-26 | ETU 2                                    |
| Annulation d'une commande par le gestionnaire                             | [x]  | 10-12-26 | ETU 2                                    |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est `SUM(orderline.prix × orderline.qte)`, recalculé en SQL à chaque modification des lignes tant que la commande est en `draft`, puis figé après validation. Le prix unitaire est copié dans la ligne au moment de la création : si le prix du produit change ensuite, la commande ancienne garde son prix d'origine et l'historique reste exact. Le montant affiché dans le tableau de bord provient de la même requête que la liste des commandes.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Avec le compte `utilisateur@example.com`, l'ouverture de `/orders/1` après avoir remplacé temporairement son `client_id` par celui d'un autre client renvoie le **code 403** avec la page « Accès refusé » ; le compte gestionnaire ouvre la même commande en 200. La base a été restaurée après le test. Un second essai confirme qu'un utilisateur ne peut pas modifier une commande `delivered` (`GET /orders/3/edit` → 403), et qu'une tentative de création avec une quantité supérieure au stock est refusée avec le message « Stock insuffisant pour Robe fluide (10 disponible(s)). » sans créer la commande. Validation par le gestionnaire : le statut passe `draft → validated`, le stock de la référence passe de 12 à 10, puis `validated → delivered`.

---

## Étape 3 : Tri, recherche et filtres

| Fonction                                                                | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Tri par colonne sur l'ensemble des données (côté serveur)            | [x]  | 10-12-26 | ETU 1                                    |
| Recherche textuelle avec délai de déclenchement                       | [x]  | 10-12-26 | ETU 1                                    |
| Filtres (statut, date, catégorie)                                      | [x]  | 10-12-26 | ETU 1                                    |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x]  | 10-12-26 | ETU 1                                    |
| Message clair quand aucun résultat ne correspond                       | [x]  | 10-12-26 | ETU 1                                    |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire GET (`/products` ou `/orders`) envoie les paramètres dans l'URL (`q`, `cat`/`statut`, `from`, `to`, `sort`, `dir`, `page`). Le contrôleur les lit, les normalise (tri via liste blanche `SORTABLE`, bornes/page) puis appelle `Model::count()` et `Model::paginate()`. Le modèle construit un `WHERE` préparé (`LIKE :q`, `BETWEEN :from AND :to` / bornes de date, filtre catégorie/statut) et exécute le `SELECT ... ORDER BY <colonne blanche> LIMIT :limit OFFSET :offset` ; sans JS la page se recharge, avec JS l'API `/api/...` renvoie le HTML déjà rendu.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 204 produits actifs (200 produits de test + 4 existants) dans une copie SQLite temporaire ; même requête que la liste (COUNT + SELECT avec JOIN catégorie, LIKE, filtre catégorie/prix, tri, LIMIT 12) exécutée 20 fois : moyenne **0,94 ms** par itération.

---

## Étape 4 : Formulaires complets

- [X] Message d'erreur affiché près du champ concerné
- [X] Saisie conservée après une erreur
- [X] Protection contre le double envoi (bouton désactivé ou jeton)
- [X] Validation côté serveur au moins aussi stricte que côté client
- [X] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire             | Règles de validation                                                                                                                                                  | Message d'erreur affiché                                                                                                                                                                   |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Connexion              | Email non vide + mot de passe vérifié côté serveur ; blocage après tentatives répétées (session)                                                               | « Identifiants invalides. » / « Trop de tentatives, réessayez plus tard... »                                                                                                           |
| Inscription            | nom/prénom 2-100, email valide (<=255) et unique, mot de passe >= 8 ; rôle forcé à Utilisateur côté serveur                                                      | « Le nom doit faire entre 2 et 100 caractères. », « Adresse e-mail invalide. », « Cette adresse est déjà utilisée. », « Le mot de passe doit contenir au moins 8 caractères. » |
| Client (admin/gestion) | nom/prénom 2-100, email valide (<=255) et unique (hors client modifié), mot de passe >= 8 à la création                                                            | Mêmes messages que l'inscription                                                                                                                                                           |
| Produit                | nom 2-100, prix numérique >= 0, stock entier >= 0, catégorie existante, images vides ignorées / URL valide ou chemin local `/assets/images/products/...` existant | « Le prix doit être un nombre positif ou nul. », « Le stock doit être un entier positif ou nul. », « Choisissez une catégorie existante. », « Indiquez une URL valide... »       |
| Commande               | client valide (gestionnaire), au moins 1 ligne valide, produit existant, quantité > 0, stock suffisant ; statut/total recalculés côté serveur                      | « Choisissez un client valide. », « Ajoutez au moins une ligne valide. », « Stock insuffisant pour ... », « Ligne de commande invalide. »                                           |
| Profil                 | À implémenter (Étape 7) : nom/prénom 2-100, email valide/unique sauf soi, pas de modification du rôle                                                             | À implémenter                                                                                                                                                                             |
| Mot de passe           | À implémenter (Étape 7) : ancien mot de passe correct, nouveau >= 8, confirmation identique                                                                         | À implémenter                                                                                                                                                                             |

---

## Étape 5 : Suppression logique et suppression définitive

- [X] Champ `deleted_at` présent sur les entités concernées
- [X] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [X] Les listes et les recherches ignorent les lignes supprimées
- [X] Suppression définitive réservée à l'administrateur
- [X] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La suppression **normale** est logique : on remplit `deleted_at` sur `product` et `order`, jamais de `DELETE`. Les listes, fiches, recherches et filtres ajoutent `deleted_at IS NULL` ; les lignes restent donc consultables dans la corbeille et dans l'historique, et un produit supprimé reste lisible dans les anciennes commandes. La suppression **définitive** est réservée à l'administrateur (routes du groupe `$admin` et vérification `is_admin()` dans les contrôleurs). Pour les données liées, deux règles : les dépendances pures suivent leur parent en `CASCADE` (`image_produit` et `historique_prix` avec le produit ; `orderline` et `orders_status` avec la commande), tandis que les références qui portent un historique métier restent en `RESTRICT` (`orderline.product_id`) : un produit apparaissant dans une commande ne peut pas être effacé, même définitivement, et un message clair est affiché. `user` conserve `estvalid` au lieu de `deleted_at` : la désactivation d'un compte ne suit pas le même cycle que la corbeille des produits et commandes. Ces règles ont été vérifiées le 11-12-26 par les scénarios de suppression logique, restauration, suppression définitive et blocage `RESTRICT` ; la base de démonstration a ensuite été régénérée à l'état initial.

---

## Étape 6 : Tableau de bord

| Fonction                                     | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| -------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Commandes du jour                            | [x]  | 11-12-26 | ETU 2                                    |
| Chiffre d'affaires                           | [x]  | 11-12-26 | ETU 2                                    |
| Commandes en attente                         | [x]  | 11-12-26 | ETU 2                                    |
| Choix de la période                         | [x]  | 11-12-26 | ETU 2                                    |
| Graphique d'évolution adapté à la donnée | [x]  | 11-12-26 | ETU 2                                    |
| Totaux identiques à ceux des listes         | [x]  | 11-12-26 | ETU 2                                    |

**Type de graphique choisi et justification :** Courbe (Chart.js en local) pour visualiser l’évolution du chiffre d’affaires sur la période. Le regroupement se fait par jour, ou par mois quand la période couvre plusieurs mois. Un tableau de secours est affiché (`details`) pour garder les valeurs lisibles.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
-- Les commandes du dashboard sont récupérées via la même logique que la liste
-- (OrderModel::paginate / count) avec filtres période + exclusion deleted_at.
-- Exemple de base :
SELECT o.id, o.client_id, o.montant, o."date", o.deleted_at
FROM "order" o
WHERE o.deleted_at IS NULL
  AND date(o."date") BETWEEN :from AND :to
ORDER BY o."date" DESC;

-- Le statut courant est récupéré via la sous-requête sur orders_status
-- (ORDER BY date DESC, id DESC LIMIT 1), puis les totaux (CA, en attente,
-- commandes du jour, panier moyen) sont calculés sur le même jeu de commandes.
```

## Étape 7 : Profil et paramètres

- [X] Modification du nom et de l'e-mail
- [X] Changement de mot de passe avec saisie de l'ancien
- [X] Aucun champ « rôle » accepté dans une requête de profil
- [X] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Deux routes distinctes, réservées à tout utilisateur connecté : `GET/POST /profile` (nom, prénom, e-mail) et `GET/POST /profile/password`. Toute modification sensible exige le mot de passe actuel. Avec le compte `admin@example.com` (rôle `administrateur`, `role_id = 3`), un `POST /profile` contenant `role_id=1` a bien modifié l'e-mail mais a laissé le rôle à **3** en base : le champ forgé est ignoré, `UserModel::updateProfile()` n'écrit que `nom`, `prenom` et `email`. Un `POST /profile` avec un mauvais mot de passe actuel affiche « Mot de passe actuel incorrect. » et ne modifie rien. Le changement de mot de passe vérifie l'ancien hash, exige 8 caractères et la confirmation, puis régénère l'identifiant de session (`session_regenerate_id(true)`) sans déconnecter l'utilisateur. Le rôle est affiché en lecture seule sur la page de profil. Base restaurée après les tests.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [X] Fil d'Ariane sur les écrans de détail et de formulaire
- [X] Retour arrière et rafraîchissement sans perte de contexte
- [X] Message de succès et d'erreur après chaque action
- [X] Indicateur de chargement ou retour visuel après une action
- [X] État « liste vide » avec consigne
- [X] Aucune trace technique affichée à l'utilisateur
- [X] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** `/products?cat=2&sort=prix_unit&dir=asc&q=chemise&page=1` (rafraîchissement : filtres conservés, breadcrumb affiché) ; `/orders?statut=validated&sort=date&dir=desc&page=1` (rafraîchissement : filtres conservés, breadcrumb affiché). API AJAX vérifiée (`/api/products?...` renvoie JSON avec HTML). Dashboard non implémenté (étape 6, autre membre).

---

## Étape 9 : Design finalisé

- [X] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [X] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [X] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses (dans le MD du niveau 1)

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** [6d295594fc65a2ed8e1b0af8f62c9251b544dc17](https://github.com/Moon4824/Shein.anay/commit/6d295594fc65a2ed8e1b0af8f62c9251b544dc17) (`6d29559` — « last modif »)

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape                  | Outil utilisé          | Demande faite (résumée)                                                                                 | Vérification effectuée                                                                                                | Modifications apportées au résultat                                                                                                                                                               |
| ----------------------- | ----------------------- | --------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Niveau 1, étape 4      | OpenCode (IA)           | Analyser le PDF et proposer les 18 pistes de recherche                                                    | Comparaison avec les sources OWASP / MDN / NN/g                                                                         | Réponses réécrites en 3-5 lignes avec sources ; point ouvert sur les droits                                                                                                                      |
| Niveau 1, étape 5      | OpenCode (IA)           | Audit de `schema.sql`, `seed.sql` et de la connexion PDO                                              | Contraintes comparées ligne par ligne, `php -l`, `git status`                                                      | `PRAGMA foreign_keys` ajouté sur la connexion PDO ; README complété ; `statut` reporté                                                                                                      |
| Niveau 1, étapes 6-7   | OpenCode (IA)           | Squelettes MVC pour les clients puis l'authentification                                                   | Recopiation à la main, `php -l`, tests navigateur et curl                                                            | Ajout du fil d'Ariane, retrait du jeton anti double envoi sur l'auth, `is_admin()` sans paramètre                                                                                                |
| Niveau 1, suivi         | OpenCode (IA)           | Reconstituer journal et répartition à partir de `git log`                                             | Dates, auteurs et messages comparés aux cases du MD                                                                    | 3 séances datées, commits cités, blocages marqués résolus                                                                                                                                      |
| Niveau 2, brainstorming | OpenCode (IA)           | Confronter le MD niveau 2, `note.md` et le schéma existant                                             | 19 décisions validées une par une                                                                                     | `TODO_NIVEAU2.md` : schéma étendu, statuts, panier, suppression, AJAX, tableau de bord                                                                                                          |
| Niveau 2, prérequis    | OpenCode (IA)           | Squelettes pour session revalidée, anti force brute et rehash                                            | Tests curl : compte désactivé, 6 échecs, hash de coût 4                                                             | Base restaurée depuis Git après les tests ; compteur ramené à 1 min par le binôme                                                                                                              |
| Niveau 2, étape 2      | OpenCode (IA)           | Squelettes panier, commandes, lignes et statuts                                                           | Tests du parcours complet et des droits                                                                                 | Bug `lastInsertId()` corrigé ; `OrderModel::create()` retourne l'id de la commande                                                                                                             |
| Niveau 2, étape 5      | OpenCode (IA)           | Corbeille, suppression définitive et règles de données liées                                          | Tests : restauration, 403 gestionnaire, refus `RESTRICT`, cascade                                                     | Règle documentée dans le MD ; base régénérée après les tests                                                                                                                                 |
| Niveau 2, étape 6      | OpenCode (IA)           | Modèle/contrôleur/vue du tableau de bord et script Chart.js                                             | Toutes les valeurs comparées à la liste `/orders` ; `node --check`                                                | Courbe par jour ou par mois, Chart.js téléchargé localement, bug de regroupement mensuel corrigé, puis restriction finale de `/dashboard` au seul administrateur et retrait de `/mes-stats` |
| Étape 3 (UI/liste)     | Assistant IA (OpenCode) | Aide pour structurer le tri/recherche/filtres et l’AJAX JSON (fetch + fallback sans JS)                  | Tests manuels sur `/products` et `/orders`, vérification des paramètres URL, test de l’endpoint JSON avec curl   | Adaptation aux noms de routes/modèles du projet, correction des filtres et conservation du contexte (page/sort/q/cat/statut)                                                                       |
| Étape 4 / formulaires  | Assistant IA (OpenCode) | Aide pour ajouter les erreurs par champ, `old()` et la protection anti double soumission                | Test manuel des formulaires (erreur puis correction), vérification des messages et du comportement après rechargement | Ajustement des messages en français, adaptation au système de session/flash déjà en place                                                                                                       |
| Debug / UI              | Assistant IA (OpenCode) | Aide pour corriger des bugs (route `/products/create`, upload images, affichage sidebar/rôles/comptes) | `php -l` sur les fichiers modifiés, tests avec serveur PHP local + curl/navigateur                                   | Correction manuelle du code proposé (route publique déplacée après routes spécifiques, correction `current_user()` inexistant, simplification de l’affichage)                               |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Dans la déconnexion, l'IA avait écrit `setcookie(nom, '', time() - 42000, [options])` : le tableau d'options était en 4ᵉ position, alors que PHP 8.3 attend le tableau en 3ᵉ position avec la clé `expires`. Résultat : `TypeError` et un **500** sur `POST /logout`, repérés dans la sortie du serveur PHP intégré et la page Tracy. Corrigé en passant le tableau en 3ᵉ argument. Autre exemple : l'IA proposait `return false` dans un middleware, ce qui fait écraser notre vue 403 par un « Forbidden » brut ; le test curl l'a montré, nous avons utilisé `Flight::halt(403, vue)`. Enfin, l'IA calculait l'id de la nouvelle commande avec `lastInsertId()` alors que la transaction insère ensuite une ligne `orders_status` : l'id obtenu était 6 au lieu de 3 ; le modèle retourne maintenant explicitement `[erreur, id_commande]`.

Autre exemple (partie UI) : lors de l’ajout de la page admin “Comptes et rôles”, une proposition utilisait une fonction `current_user()` qui n’existait pas dans le projet. L’erreur a été repérée tout de suite avec une erreur PHP 500 en test local (`Call to undefined function current_user()`), puis corrigée en utilisant la session existante (`$_SESSION['user']`).

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

`PRAGMA foreign_keys = ON` agit **par connexion**, pas une fois pour toutes sur le fichier : l'écrire dans `schema.sql` ne protège que le script d'initialisation, il faut aussi l'activer sur la connexion PDO de l'application. Nous avons aussi retenu que masquer un lien n'est pas une autorisation : la décision doit être reprise côté serveur à chaque requête. Enfin, pour le tableau de bord, nous avons compris que les totaux doivent venir de la **même requête** que la liste, sinon deux écrans peuvent afficher des chiffres différents.

## Journal de séance

Une ligne par séance de travail. Les durées sont estimées ; les fusions de branches sont comptées dans la séance concernée.

| Date     | Durée | Réalisé                                                                                                                                                                                                                                                                                                                                                                                                  | Reste à faire                                                                                      | Blocages                                                                                                              |
| -------- | ------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| 08-12-26 | ≈ 2 h | Prérequis niveau 2 : `SessionGuard` (session revalidée en base), anti force brute sur la connexion, rehash automatique du mot de passe, tests manuels (compte désactivé, changement de rôle en base, tentatives de connexion, rehash). Mise à jour des routes/middlewares.                                                                                                                         | Étapes 1 et 2 (produits/catégories, commandes)                                                    | Ajustements sur la gestion de session/CSRF lors des tests : corrigés                                                 |
| 09-12-26 | ≈ 3 h | Étape 1 : schéma produits/catégories/images/stock, modèles, contrôleurs, vues produits, historique de prix, régénération base (`composer db:init`). Début d’intégration UI.                                                                                                                                                                                                                   | Étape 2 (panier/commandes/statuts)                                                                 | Conflits de routes / ajustements d’affichage : corrigés                                                             |
| 10-12-26 | ≈ 4 h | Étape 2 : panier session, commandes/lignes, statuts (`orders_status`), contrôles d’accès, tests droits/stock. Étape 3 : tri/recherche/filtres/pagination sur produits et commandes, endpoints JSON `/api/products` et `/api/orders`, AJAX avec debounce + `history.replaceState` + fallback sans JS. Étape 4/8 (début) : retours formulaires et navigation.                                 | Finaliser formulaires (étape 4), suppression logique (étape 5), dashboard                         | Quelques bugs de filtres/affichage lors des tests : corrigés                                                         |
| 11-12-26 | ≈ 4 h | Étape 4 : erreurs par champ, conservation des saisies (`old()`), protection double soumission (JS + `form_token`). Étape 5/6 déjà intégrées côté code (corbeilles/suppression définitive, dashboard). Étape 8/9 : breadcrumb/layout, messages/états vides, charte/maquettes, upload images produits, gestion catégories (CRUD), page admin Comptes & rôles (changement rôle/activation). | Étape 7 (profil), finaliser étape 9 (contraste/test externe), compléter démonstration étape 10 | Régressions corrigées en test (route `/products/create`, helper session `current_user()`, popup images produit) |

---

## Répartition globale du travail

| Membre               | Principales contributions                                                                                                                                                                                                                                                                                           |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Membre 1 —  (ETU1) | Intégration UI/layout (navbar/sidebar/footer), étape 3 (tri/recherche/filtres/AJAX produits-commandes), améliorations formulaires (erreurs champ par champ, saisies conservées), upload images produits, gestion catégories, page admin comptes/rôles, corrections UI (breadcrumb, popup images, navigation). |
| Membre 2 —  (ETU2) | Base niveau 2/prérequis sécurité (session revalidée, anti force brute, rehash), étapes 2/5/6 côté backend (panier/commandes/statuts, suppression logique/corbeille/suppression définitive, dashboard avec indicateurs/graphique), corrections backend/routes, schéma/seed/tests fonctionnels.              |

---

## Bilan du binôme

**Points réussis :** Mise en place d’un parcours niveau 2 cohérent (produits/catégories, commandes avec statuts, tri/recherche/filtres, suppression logique/corbeille, dashboard). Les formulaires sont plus robustes (validation serveur, erreurs par champ, conservation des saisies, protection double soumission) et l’interface est plus claire (navigation par rôle, breadcrumb, messages, états vides).

**Difficultés principales du projet :** Garder la cohérence entre routes, contrôleurs, modèles, vues et règles de sécurité (droits, CSRF, validation serveur, AJAX/fallback). Les bugs rencontrés venaient souvent de détails d’intégration (ordre des routes, helper inexistant, état du formulaire, affichage CSS/JS).

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route (méthode + URL) doit cibler le bon contrôleur, et l’ordre des routes peut éviter les conflits (`/products/create` avant `/products/@id`). Les données GET/POST doivent être validées côté serveur même avec des contraintes HTML. Les accès base doivent utiliser des requêtes préparées et respecter les règles métier (droits, statut, stock, suppression logique).

**Points à reprendre avec l'enseignant :** Validation finale du tableau de bord selon les attendus de l’énoncé (totaux/période/graphique), étape 7 (profil/mot de passe), et vérification complète du scénario de démonstration étape 10 (tests de droits, suppression, cohérence des totaux).
