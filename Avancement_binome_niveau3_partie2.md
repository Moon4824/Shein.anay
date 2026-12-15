# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                                                          |
| ------------------------------------------- | ------------------------------------------------------------------------------- |
| Membre 1 (nom, prenom)                      | Iantra16                                                                        |
| ETU 1 (numéro étudiant du membre 1)       | ETU003970                                                                       |
| Membre 2 (nom, prenom)                      | Moon4824                                                                        |
| ETU 2 (numéro étudiant du membre 2)       | ETU003967                                                                       |
| Contexte choisi (gargote, papeterie, autre) | Vente en ligne                                                                  |
| Nom du projet                               | Shein.anay                                                                      |
| Adresse du dépôt Git                      | [github.com/Moon4824/Shein.anay.git](https://github.com/Moon4824/Shein.anay.git) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [X] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [X] Vérification de l'adresse e-mail fonctionnelle
- [X] Journal des actions sensibles consultable par l'administrateur
- [X] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Test “jeton reset expiré” non fait manuellement (mais expiration contrôlée en code). Le reste des fonctions partie 1 est en place.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11-12-26 |
| 2 | Alertes du tableau de bord | Terminé | 15-12-26 |
| 3 | Préférences de l'utilisateur | Terminé | 15-12-26 |
| 4 | Gestion de la perte de connexion | Terminé | 15-12-26 |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction                                                                    | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Écran de la corbeille (éléments dont `deleted_at` est rempli)          | [X]  | 11-12-26 | Les deux                                 |
| Restauration d'un élément                                                 | [X]  | 11-12-26 | Les deux                                 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [X]  | 11-12-26 | Les deux                                 |
| Restauration et suppression définitive écrites dans le journal            | [X]  | 15-12-26 | Les deux                                 |
| Règle appliquée aux données liées lors d'une restauration               | [X]  | 11-12-26 | Les deux                                 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

- **Produit** : la restauration remet seulement `deleted_at = NULL` sur le produit. Les images (`image_produit`) et l’historique des prix ne sont pas supprimés lors de la suppression logique, donc ils restent liés et redeviennent visibles avec le produit.
- **Commande** : la restauration remet seulement `deleted_at = NULL` sur la commande. Les lignes (`orderline`) et l’historique des statuts (`orders_status` / `order_status_history`) restent liés à la commande (pas supprimés en logique), donc la commande est restaurée avec ses données.
- **Client/utilisateur** : pas de corbeille `deleted_at` pour les comptes ; on utilise `estvalid` (désactivation/réactivation). La désactivation n’efface pas les commandes du client. (Question “restaurer un client restaure-t-il ses commandes ?” : non applicable tel quel, mais une réactivation de compte ne modifie pas les commandes.)

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Pas pour le moment. Un délai automatique peut supprimer définitivement des données utiles par erreur. On préfère une suppression définitive manuelle par l’administrateur, après vérification. Si le projet évolue, un délai (ex. 30 jours) pourrait être ajouté avec avertissement clair.

---

## Étape 2 : Alertes du tableau de bord

| Fonction                                                             | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| -------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Alerte de stock bas, avec un seuil défini                           | [X]  | 15-12-26 | ETU 1                                    |
| Alerte de commandes en retard                                        | [X]  | 15-12-26 | ETU 1                                    |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [X]  | 15-12-26 | ETU 1                                    |
| Lien de chaque alerte vers la liste filtrée correspondante          | [X]  | 15-12-26 | ETU 1                                    |
| Calcul des alertes réalisé côté base de données                 | [X]  | 15-12-26 | ETU 1                                    |

**Définitions retenues :**

- Seuil de stock bas : colonne `seuil_alerte` (INTEGER, défaut 5) ajoutée dans la table `product` (schéma + seed + formulaire produit). Chaque produit a son propre seuil ; l'alerte se déclenche quand `stock <= seuil_alerte`.
- Critère d'une commande en retard : commande non supprimée (`deleted_at IS NULL`) dont le statut courant (dernière ligne de `orders_status`) est `draft` ou `validated`, et dont la date est antérieure ou égale à `date('now', '-3 day')` (plus de 3 jours sans livraison/annulation). Les commandes `delivered` et `cancelled` sont exclues.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Nombre de produits en stock bas (alerte du tableau de bord)
SELECT COUNT(*)
FROM product p
WHERE p.deleted_at IS NULL
  AND p.stock <= p.seuil_alerte;

-- Liste correspondante (pour le lien vers la liste filtrée)
SELECT p.id, p.nom, p.stock, p.seuil_alerte, c.nom AS categorie
FROM product p
JOIN categorie c ON c.id = p.categorie_id
WHERE p.deleted_at IS NULL
  AND p.stock <= p.seuil_alerte
ORDER BY p.stock ASC, p.nom ASC;
```

**Requête SQL de l'alerte de commandes en retard (à coller) :**

```sql
-- Commandes en retard : brouillon/validée depuis plus de 3 jours
SELECT t.id, t.date, t.montant, t.nom, t.prenom, t.statut
FROM (
    SELECT o.id, o."date", o.montant, u.nom, u.prenom,
           (SELECT os.code FROM orders_status s
            JOIN order_status os ON os.id = s.status_id
            WHERE s.order_id = o.id ORDER BY s."date" DESC, s.id DESC LIMIT 1) AS statut
    FROM "order" o
    JOIN user u ON u.id = o.client_id
    WHERE o.deleted_at IS NULL
) t
WHERE t.statut IN ('draft', 'validated')
  AND date(t."date") <= date('now', '-3 day')
ORDER BY t."date" ASC, t.id ASC;
```

**Liens des alertes :** l'alerte stock pointe vers `/products?stock=low` (filtre SQL ajouté côté produits). L'alerte commandes en retard pointe vers les listes filtrées `/orders?statut=validated` et `/orders?statut=draft`, et chaque commande listée pointe vers son détail `/orders/{id}`. Chaque alerte affiche un texte explicite et une icône (pas la couleur seule).

---

## Étape 3 : Préférences de l'utilisateur

| Fonction                                                                                | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma            | [X]  | 15-12-26 | Les deux                                 |
| Choix de la langue (au moins deux langues pour les libellés principaux)                | [X]  | 15-12-26 | Les deux                                 |
| Activation et désactivation des notifications                                          | [X]  | 15-12-26 | Les deux                                 |
| Préférences enregistrées côté serveur                                              | [X]  | 15-12-26 | Les deux                                 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [X]  | 15-12-26 | Les deux                                 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Fichiers `app/lang/fr.php` et `app/lang/en.php` (tableaux clé → libellé) et helper
`t('cle')`. La langue est lue dans la session, avec `fr` par défaut. Sont traduits
les libellés principaux : noms des pages, menu/navigation et fil d'Ariane. Les
données produits et commandes restent telles quelles. Justification : aucune
dépendance, facile à étendre, et le changement de langue est immédiatement
visible dans la navigation. (Décision du 15-12-26.)

**Choix complémentaires (décisions du 15-12-26) :**

- Table `user_preference(user_id, langue, notifications)` : une ligne par
  utilisateur, uniquement les deux réglages exigés, avec `fr` et notifications
  activées comme valeurs par défaut.
- Aucune ligne n'est créée à l'inscription. Après connexion, un drapeau en
  session affiche une modale sur la page d'arrivée : choix de la langue, case
  notifications, boutons « Enregistrer » et « Ignorer ». « Ignorer » ferme la
  modale pour la session seulement ; la demande revient au prochain login tant
  qu'aucune ligne n'existe. « Enregistrer » crée la ligne et recharge la page
  avec la nouvelle langue.
- Une icône de notification est présente dans la barre de navigation : un clic
  bascule directement le réglage (formulaire POST protégé par CSRF) et l'état
  visuel de l'icône suit la valeur enregistrée. La modale, l'icône et les alertes
  utilisent donc le même réglage, sans duplication.
- Au login, les préférences sont relues depuis la base puis placées en session :
  elles sont retrouvées après déconnexion et connexion depuis un autre
  navigateur.
- Notifications désactivées : les alertes du tableau de bord (stock bas,
  commandes en retard) ne sont plus affichées pour cet utilisateur. Les e-mails
  de sécurité (réinitialisation, vérification) ne sont pas concernés.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction                                                   | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Message clair lorsqu'une requête échoue faute de réseau | [X]  | 15-12-26 | ETU 1                                    |
| Saisie du formulaire conservée après l'échec            | [X]  | 15-12-26 | ETU 1                                    |
| Bouton pour réessayer                                     | [X]  | 15-12-26 | ETU 1                                    |
| Détection de l'état en ligne ou hors ligne               | [X]  | 15-12-26 | ETU 1                                    |
| Aucun doublon créé lorsque l'utilisateur réessaie       | [X]  | 15-12-26 | ETU 1                                    |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Méthode : ouvrir les outils du navigateur, onglet Network, passer en `Offline`, soumettre un formulaire POST (ex. création/modification produit), puis vérifier : message « Connexion perdue... », champs conservés, bouton « Réessayer ». Remettre le réseau en ligne, cliquer « Réessayer », puis contrôler qu'aucune ligne en double n'est créée (le `_form_token` à usage unique est renvoyé tel quel ; si la première requête a déjà été traitée, le serveur répond « déjà effectuée »).
Résultat : implémentation en place (bandeau hors ligne/en ligne, interception
fetch des POST, retry avec même token). Test manuel navigateur offline à
finaliser lors de la démo.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Un nouvel essai peut créer un doublon si la première requête a bien été traitée par le serveur mais que la réponse ne revient jamais au navigateur : l'utilisateur croit à un échec et renvoie le formulaire.
Pour l'éviter, chaque formulaire d'action porte un jeton `_form_token` à usage unique, consommé dès le POST : un second envoi avec le même jeton est refusé, donc aucune ligne supplémentaire n'est créée.
Le bouton « Réessayer » renvoie donc le même formulaire avec le même jeton ; si le serveur répond « déjà effectuée », on affiche un message clair et un lien vers la liste au lieu de recommencer.

---

## Étape 5 : Contrôle qualité final

- [X] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git — vérifié le 15-12-26 : `pwd123` reste le mot de passe de démo documenté, les comptes sont stockés en bcrypt, `storage/logs/mail.log` est ignoré, aucune clé API ni jeton brut dans les fichiers suivis.
- [X] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences) — 15-12-26 : `/admin/journal`, `/dashboard`, `/clients` → 403 sauf admin ; corbeilles → 403 pour utilisateur, 200 gestionnaire/admin ; `/preferences` et `/profile` → 200 pour tout utilisateur connecté.
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [X] Parcours principaux relus par le binôme sur téléphone et sur ordinateur — 15-12-26 : mobile 367 px (produits, tableau de bord, journal, commandes : aucun débordement horizontal, tableaux scrollables) et desktop 1440 px (navigation, filtres, grille produits et connexion corrects) ; aucune erreur console.
- [X] Liste des fonctions non terminées, avec leur état, rédigée dans le `README` — 15-12-26 : aucune fonction prévue non terminée, tests automatisés optionnels non faits (section « État des fonctionnalités »).
- [ ] (Optionnel) Tests automatisés sur les parcours critiques — **non faits pour l'instant** (décision du 15-12-26)

**Contenu prévu dans le README (décision du 15-12-26) :** aucune fonctionnalité
prévue non terminée ; seuls les tests automatisés, marqués optionnels dans
l'énoncé, ne sont pas réalisés.

**Faiblesses connues du projet, expliquées honnêtement :** aucune faiblesse
bloquante identifiée par le binôme. Les choix assumés (limite anti-abus en
session, IP conservée en clair dans le journal, envoi d'e-mail simulé, corbeille
vidée manuellement) sont expliqués aux étapes correspondantes.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` à jour (installation, lancement, comptes de démonstration) — 15-12-26 : ajout des sections corbeille, alertes, préférences, perte de connexion et état des fonctionnalités.
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Choix du jalon final (décisions du 15-12-26) :** la note de recherche sera un
fichier `docs/note_de_recherche.md` ne citant que les sources réellement
utilisées (PHP, SQLite, FlightPHP, MDN pour `navigator.onLine`). Le scénario de
démonstration suit l'ordre des 8 cases ci-dessous : alerte de stock montrée en
passant un produit à 3 via le formulaire, persistance de la langue vérifiée en
navigation privée, et adresse du dernier commit remplie en toute fin (elle change
à chaque commit).

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé          | Demande faite (résumée)                                                                          | Vérification effectuée                                                                                                                       | Modifications apportées au résultat                                                                                           |
| ------ | ----------------------- | -------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| 1      | OpenCode (assistant IA) | Cadrer les décisions corbeille/restauration, vérifier le code existant et proposer les libellés | Tests HTTP réels (403, suppression, restauration, suppression définitive) et requêtes SQL de contrôle                                      | Ajout du libellé « vidage manuel » dans les deux corbeilles et des index `deleted_at`                                      |
| 3      | OpenCode (assistant IA) | Cadrer les préférences, proposer la structure de table, la modale et l'icône de bascule         | Tests HTTP réels : modale au 1er login, langue conservée, « Ignorer » reposé au login suivant, bascule notifications et alertes masquées | Ajout de `user_preference`, `fr.php`/`en.php`, `t()`, `PreferencesController`, modale et icône dans les deux headers |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date     | Durée  | Réalisé                                                                                                                                                                                                          | Reste à faire                | Blocages |
| -------- | ------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------- | -------- |
| 15-12-26 | ~40 min | Brainstorming des 6 étapes, rédaction de `todo3-P2.md`, puis étape 1 : libellés des corbeilles, index `deleted_at`, tests de suppression/restauration et de droits                                         | Étapes 2 à 6 de la partie 2 | Aucun    |
| 15-12-26 | ~1 h    | Étape 3 : table `user_preference`, fichiers de langue, helper `t()`, contrôleur et routes `/preferences`, modale après connexion, icône de bascule, masquage des alertes ; tests lingua et notifications | Étapes 4 à 6 de la partie 2 | Aucun    |

---

## Répartition du travail pour la partie 2

| Membre           | Principales contributions |
| ---------------- | ------------------------- |
| Membre 1 (ETU 1) | …                        |
| Membre 2 (ETU 2) | …                        |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
