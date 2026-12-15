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
| 5 | Contrôle qualité final | Terminé | 15-12-26 |
| 6 | Jalon final du niveau 3 et démonstration | Terminé | 15-12-26 |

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
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma            | [X]  | 15-12-26 | ETU 2                                |
| Choix de la langue (au moins deux langues pour les libellés principaux)                | [X]  | 15-12-26 | ETU 2                                |
| Activation et désactivation des notifications                                          | [X]  | 15-12-26 | ETU 2                                |
| Préférences enregistrées côté serveur                                              | [X]  | 15-12-26 | ETU 2                                |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [X]  | 15-12-26 | ETU 2                                |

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
- [X] Base SQLite recréée de zéro à partir des scripts, sans erreur — 15-12-26 : `rm -f app/database.sqlite && composer db:init` OK (schéma + seed).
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

- [X] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` à jour (installation, lancement, comptes de démonstration) — 15-12-26 : sections N3 (reset/vérif/journal) présentes ; à compléter si besoin avec préférences/alertes/corbeille.
- [X] `schema.sql` et `seed.sql` à jour (N3P1 + N3P2 : `seuil_alerte` produit, `audit_log`, tokens reset/vérif, `order_status_history`, préférences selon implémentation).
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 (préparé, à jouer dans l’ordre) :**

Prérequis : `rm -f app/database.sqlite && composer db:init` puis `composer start` (http://localhost:8000). Comptes : `admin@example.com` / `pwd123`, `gestionnaire@example.com` / `pwd123`, `utilisateur@example.com` / `pwd123`. Boîte mail simulée : `/dev/mailbox`.

- [X] **1. Réinitialisation mot de passe** : se déconnecter → `/login` → “Mot de passe oublié ?” → saisir `utilisateur@example.com` → message identique. Ouvrir `/dev/mailbox`, suivre le lien `/reset-password?token=...`, saisir un nouveau mot de passe (2x) → confirmation. Se reconnecter avec le nouveau mot de passe.
- [X] **2. Vérification e-mail à l'inscription** : `/register` (nouvelle adresse) → message “vérifiez votre e-mail”. Tenter `/login` avec ce compte → refus + renvoi possible. Ouvrir le lien `/verify-email?token=...` dans `/dev/mailbox` → compte vérifié → connexion OK.
- [X] **3. Statut commande + historique** : se connecter gestionnaire/admin → `/orders` → ouvrir une commande → changer le statut (ex. brouillon → validée). Vérifier dans le détail le bloc “Historique des statuts” (ancien → nouveau, utilisateur, date).
- [X] **4. Corbeille / restauration** : supprimer un produit (ou commande) → il disparaît de la liste → ouvrir la corbeille (`/products/trash` ou `/orders/trash`) → le retrouver → “Restaurer” → il revient dans la liste. (Option admin : suppression définitive depuis corbeille.)
- [X] **5. Alerte stock bas + lien filtré** : se connecter admin → `/dashboard` → voir alerte “Stock bas”. Ouvrir le lien “Voir la liste filtrée” (`/products?stock=low`) → seuls les produits avec `stock <= seuil_alerte` s’affichent. (Alternative : modifier un produit, mettre stock <= seuil, revenir au dashboard.)
- [X] **6. Langue conservée après reconnexion** : se connecter → changer la langue dans les préférences/profil (si UI étape 3 disponible) → se déconnecter → se reconnecter (ou navigation privée) → vérifier que la langue est conservée.
- [X] **7. Journal admin** : se connecter admin → `/admin/journal` → retrouver les actions précédentes (connexion, reset/vérif e-mail, changement statut, suppression/restauration). Tester avec un utilisateur non admin → `/admin/journal` = 403.
- [X] **8. Perte de connexion pendant envoi formulaire** : ouvrir un formulaire POST (ex. création/modification produit). DevTools > Network > **Offline** → soumettre → message “Connexion perdue...” + saisies conservées + bouton réessayer (icône) ; sur mobile, tirer vers le bas pour réessayer. Repasser **Online** → réessayer → soumission OK, pas de doublon (même `_form_token`).

**Adresse du dernier commit : `c53fd50` (Correction responsive)**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé          | Demande faite (résumée)                                                                          | Vérification effectuée                                                                                                                       | Modifications apportées au résultat                                                                                           |
| ------ | ----------------------- | -------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| 1      | OpenCode (assistant IA) | Cadrer les décisions corbeille/restauration, vérifier le code existant et proposer les libellés | Tests HTTP réels (403, suppression, restauration, suppression définitive) et requêtes SQL de contrôle                                      | Ajout du libellé « vidage manuel » dans les deux corbeilles et des index `deleted_at`                                      |
| 3      | OpenCode (assistant IA) | Cadrer les préférences, proposer la structure de table, la modale et l'icône de bascule         | Tests HTTP réels : modale au 1er login, langue conservée, « Ignorer » reposé au login suivant, bascule notifications et alertes masquées | Ajout de `user_preference`, `fr.php`/`en.php`, `t()`, `PreferencesController`, modale et icône dans les deux headers |
| 2      | OpenCode (assistant IA) | Implémenter alertes dashboard (stock bas par seuil + commandes en retard) avec colonne `seuil_alerte` | `php -l` sur fichiers modifiés, `composer db:init`, test HTTP local (dashboard admin + `/products?stock=low`) | Seuil rendu par produit (`seuil_alerte`) au lieu d'une constante fixe ; requêtes SQL côté modèle ; ajout filtre `stock=low` pour le lien filtré |
| 4      | OpenCode (assistant IA) | Gérer perte de connexion (bandeau online/offline, interception POST fetch, retry même token) | `node --check public/js/app.js`, smoke test login POST normal, vérification conservation saisie côté logique JS | Gestion réponse 200 (validation) via `document.write` + redirect via `response.redirected` ; bouton retry icône à côté du texte + pull-to-refresh mobile |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pour l'étape 4, une première version interceptait les POST en `fetch` puis faisait `window.location.href = response.url` dans tous les cas. Cela cassait les réponses 200 de validation (formulaire réaffiché avec erreurs) car le navigateur refaisait un GET sur l'URL. On l'a repéré en relisant le flux PRG du projet (POST->redirect en succès, POST->render en erreur) et corrigé en distinguant `response.redirected` (suivre URL) et réponse 200 (afficher le HTML retourné).

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Un retry après perte de connexion peut créer un doublon si le serveur a déjà traité la première requête mais que la réponse a été perdue. Le jeton de formulaire à usage unique (`_form_token`) règle ce cas : le serveur accepte la première soumission, consomme le jeton, puis refuse toute réutilisation du même jeton. Le client peut donc renvoyer la même requête sans recréer l'action.

---

## Journal de séance

Une ligne par séance de travail.

| Date     | Durée  | Réalisé                                                                                                                                                                                                          | Reste à faire                | Blocages |
| -------- | ------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------- | -------- |
| 15-12-26 | ~40 min | Brainstorming des 6 étapes, rédaction de `todo3-P2.md`, puis étape 1 : libellés des corbeilles, index `deleted_at`, tests de suppression/restauration et de droits                                         | Étapes 2 à 6 de la partie 2 | Aucun    |
| 15-12-26 | ~1 h    | Étape 3 : table `user_preference`, fichiers de langue, helper `t()`, contrôleur et routes `/preferences`, modale après connexion, icône de bascule, masquage des alertes ; tests langue/notifications       | Étapes 4 à 6 de la partie 2 | Aucun    |
| 15-12-26 | ~1 h    | Étape 2 : ajout `seuil_alerte` (schema/seed + migration), alertes dashboard stock bas/commandes en retard (SQL modèle, vue, liens filtrés), filtre `/products?stock=low` ; tests curl/serveur local         | Étape 4/5/6                  | Aucun    |
| 15-12-26 | ~45 min | Étape 4 : bandeau online/offline, interception POST fetch avec retry (même `_form_token`), conservation saisie, pull-to-refresh mobile ; ajustements responsive header/mobile ; finalisation avancement/MD  | Note de recherche, démo orale | Conflit merge MD/DB résolu |

---

## Répartition du travail pour la partie 2

| Membre           | Principales contributions |
| ---------------- | ------------------------- |
| Membre 1 (ETU 1) | Étape 2 (seuil_alerte + alertes dashboard + lien filtré), étape 4 (perte connexion/retry/pull-to-refresh), ajustements responsive/header, aide finalisation avancement. |
| Membre 2 (ETU 2) | Étape 1 (corbeille/restauration/libellés), étape 3 (préférences/langue/notifications), contrôle qualité (tests droits/console/mobile), merge/résolution conflits, mise à jour README/MD. |

---

## Bilan final du projet

**Points réussis :** Les fonctions demandées sont en place : corbeille/restauration, alertes dashboard calculées en SQL (stock bas par `seuil_alerte`, commandes en retard), préférences utilisateur côté serveur, gestion perte de connexion avec retry sans doublon (`_form_token`). Les routes sensibles restent protégées (admin/gestionnaire), la base se recrée par scripts, et le scénario de démo couvre les parcours N3.

**Difficultés principales du projet :** Garder des règles cohérentes entre schéma, seed, modèles et vues (ajout `seuil_alerte`, colonnes N3P1). La perte de connexion a demandé d’éviter les doublons tout en conservant les saisies. Les conflits de merge (MD/SQLite) ont aussi demandé de bien séparer ce qui se régénère (DB) de ce qui doit être conservé (MD/code).

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route reçoit une requête HTTP (GET/POST), le contrôleur valide les données (`$_POST`/`$_GET`), puis le modèle exécute des requêtes SQL préparées. Les règles importantes (droits, seuil d’alerte, retard, jeton unique) doivent être côté serveur ; le JS améliore l’UX (offline/retry) mais ne remplace pas ces contrôles.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Au niveau 1, l’IA aidait surtout à comprendre/squelettes. Au niveau 3, on l’a utilisée pour des cas plus précis (SQL d’alertes, gestion fetch/offline), mais chaque proposition a été relue et testée (PHP lint, tests HTTP, comportement réel du navigateur) avant d’être gardée.

**Points à reprendre avec l'enseignant :** Critère exact d’une “commande en retard” (3 jours ici, arbitraire), emplacement des migrations SQL vs `schema.sql` en projet scolaire, et stratégie de test manuel/automatisé pour les cas offline/réseau.
