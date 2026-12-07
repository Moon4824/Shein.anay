# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ                                       | Valeur         |
| ------------------------------------------- | -------------- |
| Membre 1 (nom, prénom)                     | Iantra16       |
| ETU 1 (numéro étudiant du membre 1)       | ETU003970      |
| Membre 2 (nom, prénom)                     | Moon4824       |
| ETU 2 (numéro étudiant du membre 2)       | ETU003967      |
| Contexte choisi (gargote, papeterie, autre) | Vente en ligne |
| Nom du projet                               | Shein.anay     |
| Adresse du dépôt Git                      | …             |

**Entités à prévoir : User, Customer, Category, Product, Order, OrderLine. Une entité AuditLog (journal desLégende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape                                                | Statut   | Date de fin      |
| - | ----------------------------------------------------- | -------- | ---------------- |
| 1 | Organisation du binôme                               | En cours | …               |
| 2 | Environnement installé                               | Termine  | 07-12-26         |
| 3 | Premier « Hello » avec Flight                       | Termine  | 07-12-26 (10min) |
| 4 | Cahier des charges lu et note de recherche commencée | Termine  | 07-12-26 (1h)    |
| 5 | Modèle de données et base SQLite                    | À faire | …               |
| 6 | Première entité de bout en bout (clients)           | À faire | …               |
| 7 | Authentification et rôles                            | À faire | …               |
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
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action                            | Visiteur | Utilisateur | Gestionnaire | Administrateur |
| --------------------------------- | -------- | ----------- | ------------ | -------------- |
| consulter les listes des produits | oui      | oui         | oui          | oui            |
| effectuer un achat                | non      | oui         | non          | non            |
| necesssite une connexion          | non      | oui         | oui          | oui            |
| ajout/modifie/supprimer produit   | non      | non         | oui          | oui            |
| gerer les comptes et roles        | non      | non         | non          | oui            |

**Pistes de recherche traitées :**

| Piste                    | Réponse en 3 à 5 lignes                                                                                                                                                                                                                                                                                                                                                                                                                                 | Source consultée |
| ------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------- |
| Authentification         | On stocke les mdp en hash dans la bdd                                                                                                                                                                                                                                                                                                                                                                                                                     | Cours             |
| Autorisation             | authentification : pour se connecter, autorisation : depends des roles de chaque user connectes                                                                                                                                                                                                                                                                                                                                                           | Cours             |
| Navigation               | routes = 1 adresse par ecran , une adresse inexistante : afficher une page 404 personnalisee                                                                                                                                                                                                                                                                                                                                                              | Cours             |
| Liste                    | pagination cote serveur , sans tout charger, on trie et filtre en utilisant ajax                                                                                                                                                                                                                                                                                                                                                                          | Cours             |
| Detail                   | N+1 = requetes multiples pour une page, face a un identifiant inexistant : afficher une page 404 personnalisee avec message d'erreur clair                                                                                                                                                                                                                                                                                                                | Cours             |
| Formulaire               | On valide les donnees cote serveur, pour eviter un double envoi : mettre un champ caches pour verifier si c'est cliquer 2 fois : token cxfr                                                                                                                                                                                                                                                                                                              | Cours             |
| Suppression              | suppression logique en utilisant une corbeille, une donnee liee doit aussi etre supprimer , delete on cascade                                                                                                                                                                                                                                                                                                                                             | Cours             |
| Tableau de bord          | les indicateurs pour ce metier sont chiffre d'affaire, panier moyen, nbre de visiteurs, clients acquis. Pour les comparaison des donnees : diagrammes en barre, pour le suivi de l'evolution dans le temps : courbe, composition : camembert,                                                                                                                                                                                                             | Google            |
| Profil et parametres     | Ce qui demande une verification supplementaire : modification des donnees de compte : mdp, email; modification des roles                                                                                                                                                                                                                                                                                                                                  | Cours             |
| Retour utilisateur       | Pour chaque ecran, on doit prevoir un message de succes, d'erreur; indicateur de chargement, etat liste vide, notifs<br />Pour presenter une erreur sans detail technique : decriver l'action plutot que le bug                                                                                                                                                                                                                                           | Cours             |
| Comprendre l'utilisateur | un persona c'est le public cyble (enfant, adulte), un parcours utilisateru designe le flux des actions, des evenements que font face un utilisateur en commencant par l'ouverture de l'app, jusqu'a la fin                                                                                                                                                                                                                                                | Cours             |
| Structurer l'information | pour organiser un menu , on doit presenter un systeme d'orientation et non pas faire un inventaire du site : regrouper les entrees par logique utilisateur<br />Un tri par cartes montre aux utilisateurs de regrouper les informations d'une manière qui leur semble logique, en créant des groupes et des catégories logiques, fournissant aux concepteurs les données qui constituent l'architecture d'information idéale pour leur public cible | Cours & Google    |
| Identite visuelle        | Une charte graphique continet les règles visuelles et les composants de base qui assurent la cohérence d'un site ou d'une application                                                                                                                                                                                                                                                                                                                   | Google            |
| Mise en forme            | les pratiques courantes en design d'interface (UI) et éditorial reposent sur des systèmes mathématiques et visuels stricts, tels que la  **grille à 12 colonnes, le système d'espacement de 8 points et les échelles typographiques modulaires** , afin de garantir l'harmonie et la lisibilité                                                                                                                                              | Google            |
| Couleur et accessiblite  | contraste minimal recommance : niveau AA<br />taille pour une zone tactile : normes web WCAG                                                                                                                                                                                                                                                                                                                                                           | Google            |
| Composants coherents     | référentiel centralisé qui rassemble des règles, des composants réutilisables et une documentation partagée pour créer des interfaces numériques cohérentes                                                                                                                                                                                                                                                                                      | Google            |
| Retour visuel et etats   | les etats necessaires pour dessiner un composant : états d'interaction, les états de validation et les états système                                                                                                                                                                                                                                                                                                                                 | Google            |
| Prototyper et tester     | maquettes  existants : Figma, Adobe<br />pour mener un test avec peu d'utilisateurs il faut il faut miser sur des tests qualitatifs courts et ciblés avec des scénarios concrets et une observation neutre                                                                                                                                                                                                                                            | Cours & Google    |

## Étape 5 : Modèle de données et base SQLite

- [X] Attributs, types, clés et contraintes définis pour chaque entité
- [X] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [X] Fichier `schema.sql` écrit
- [X] Fichier `seed.sql` avec des données de démonstration
- [X] Base SQLite créée à partir des scripts
- [ ] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

| Entité | Clé primaire et contraintes principales | Suppression logique ou physique |
|---|---|---|
| `role` | `id`; `nom` obligatoire et unique. | Pas de suppression logique. Suppression physique interdite si des utilisateurs utilisent ce rôle (`RESTRICT`). |
| `user` | `id`; nom, prénom, email, mot de passe et rôle obligatoires; email unique; `role_id` référence `role.id`; `estvalid` vaut `0` ou `1`. | Suppression logique avec `estvalid` : `1` signifie actif, `0` désactivé. Suppression physique interdite si l’utilisateur est lié à une commande (`RESTRICT`). |
| `categorie` | `id`; nom obligatoire et unique. | Pas de suppression logique. Suppression physique interdite si des produits lui sont associés (`RESTRICT`). |
| `product` | `id`; nom, prix et catégorie obligatoires; prix supérieur ou égal à zéro; `categorie_id` référence `categorie.id`. | Pas de suppression logique. Suppression physique interdite si le produit apparaît dans une ligne de commande (`RESTRICT`). Son historique de prix est supprimé en cascade. |
| `historique_prix` | `id`; `product_id` et `PU` obligatoires; `PU` supérieur ou égal à zéro; `product_id` référence `product.id`. | Pas de suppression logique. Suppression physique en cascade avec le produit (`CASCADE`). |
| `order` | `id`; utilisateur, montant et date obligatoires; montant supérieur ou égal à zéro; date définie par défaut à la date courante; `client_id` référence `user.id`. | Pas de suppression logique. La suppression physique entraîne celle des lignes associées (`CASCADE`). |
| `orderline` | `id`; commande, produit, quantité et prix obligatoires; quantité supérieure à zéro; prix supérieur ou égal à zéro; références vers `order.id` et `product.id`. | Pas de suppression logique. Suppression physique en cascade avec la commande. Un produit référencé ne peut pas être supprimé (`RESTRICT`). |


**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction                                               | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------ | ---- | ---- | ---------------------------------------- |
| Liste                                                  | [ ]  | …   | …                                       |
| Pagination                                             | [ ]  | …   | …                                       |
| Détail                                                | [ ]  | …   | …                                       |
| Page 404 pour un identifiant inexistant                | [ ]  | …   | …                                       |
| Formulaire de création avec validation côté serveur | [ ]  | …   | …                                       |
| Modification                                           | [ ]  | …   | …                                       |
| Suppression avec confirmation                          | [ ]  | …   | …                                       |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction                              | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------- | ---- | ---- | ---------------------------------------- |
| Inscription                           | [ ]  | …   | …                                       |
| Connexion avec mot de passe haché    | [ ]  | …   | …                                       |
| Déconnexion                          | [ ]  | …   | …                                       |
| Protection des pages selon le rôle   | [ ]  | …   | …                                       |
| Contrôle des droits sur chaque route | [ ]  | …   | …                                       |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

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

| Date | Durée | Réalisé | Reste à faire | Blocages |
| ---- | ------ | --------- | -------------- | -------- |
| …   | …     | …        | …             | …       |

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
