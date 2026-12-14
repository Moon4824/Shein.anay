# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [X] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [X] Tri, recherche et filtres fonctionnent côté serveur
- [X] La suppression logique (`deleted_at`) fonctionne
- [X] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [X] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Le tableau de bord et les retours utilisateur sont en place, mais l’étape 7 (profil/paramètres : modification nom/e-mail, changement de mot de passe avec ancien mot de passe, test rôle non modifiable) n’est pas encore finalisée dans le code actuel. Quelques points de la démo niveau 2 (scénario complet étape 10) restent aussi à valider.

---

## Vue d'ensemble

| # | Étape                                             | Statut   | Date de fin |
| - | -------------------------------------------------- | -------- | ----------- |
| 1 | Mot de passe oublié                               | Terminé | 11-12-26    |
| 2 | Vérification de l'adresse e-mail                  | Terminé | 11-12-26    |
| 3 | Journal des actions sensibles                      | Terminé | 11-12-26    |
| 4 | Historique des changements de statut des commandes | Terminé | 11-12-26    |
| 5 | Tests de sécurité de la partie 1                 | Terminé | 14-12-26    |
| 6 | Jalon de la partie 1                               | Terminé | 14-12-26    |

---

## Étape 1 : Mot de passe oublié

| Fonction                                                   | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Page de demande de réinitialisation                       | [X]  | 11-12-26 | ETU 1                                    |
| Jeton aléatoire stocké avec une date d'expiration        | [X]  | 11-12-26 | ETU 1                                    |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [X]  | 11-12-26 | ETU 1                                    |
| Page de saisie du nouveau mot de passe                     | [X]  | 11-12-26 | ETU 1                                    |
| Jeton à usage unique, invalidé après emploi             | [X]  | 11-12-26 | ETU 1                                    |
| Message identique que le compte existe ou non              | [X]  | 11-12-26 | ETU 1                                    |
| Limite du nombre de demandes par adresse ou par période   | [X]  | 11-12-26 | ETU 1                                    |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 10 minutes. C’est court pour limiter le risque si le lien fuit, tout en laissant le temps de l’ouvrir pendant la démo/test.
- Jeton stocké en clair ou haché, avec la raison : Jeton **haché** (SHA-256) en base (`token_hash`). Le jeton brut n’est connu que dans le lien envoyé ; si la base fuit, le hash seul ne permet pas de réutiliser directement le lien.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : Envoi **simulé** en local : le lien est écrit dans `storage/logs/mail.log` et consultable côté interface via `/dev/mailbox` (outil de test).

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien de réinitialisation donne un accès sensible au compte, donc il ne doit pas rester valide longtemps (10 minutes ici). L’expiration limite la fenêtre d’attaque si le lien est intercepté ou consulté plus tard. L’usage unique empêche de réutiliser un lien déjà vu (historique, logs, partage), et on invalide aussi les anciens jetons après changement.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction                                                               | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [X]  | 11-12-26 | ETU 1                                    |
| Lien de vérification envoyé à l'inscription                         | [X]  | 11-12-26 | ETU 1                                    |
| Renvoi possible du lien                                                | [X]  | 11-12-26 | ETU 1                                    |
| Accès limité tant que l'adresse n'est pas vérifiée                 | [X]  | 11-12-26 | ETU 1                                    |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement  | [X]  | 11-12-26 | ETU 1                                    |
| Ancienne adresse conservée jusqu'à la confirmation                   | [X]  | 11-12-26 | ETU 1                                    |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte non vérifié **ne peut pas se connecter** (connexion bloquée avec message clair + lien de renvoi). Cette règle est simple à appliquer côté serveur (contrôle dans `login()`) et évite qu’un compte avec une adresse non maîtrisée accède à l’application. Le renvoi du lien est possible via `/verify-email/resend`. En simulation locale, les liens sont visibles dans `/dev/mailbox`.

---

## Étape 3 : Journal des actions sensibles

| Fonction                                                                | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Table `AuditLog` ajoutée au schéma                                  | [X]  | 11-12-26 | Les deux                                 |
| Connexions échouées enregistrées                                     | [X]  | 11-12-26 | Les deux                                 |
| Suppressions (logiques et définitives) enregistrées                   | [X]  | 11-12-26 | Les deux                                 |
| Changements de rôle enregistrés                                       | [X]  | 11-12-26 | Les deux                                 |
| Écran `/admin/journal` réservé à l'administrateur                 | [X]  | 11-12-26 | Les deux                                 |
| Liste paginée avec filtre par action, utilisateur et date              | [X]  | 11-12-26 | Les deux                                 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [X]  | 11-12-26 | Les deux                                 |
| Reset et vérification e-mail ajoutés au journal                       | [X]  | 14-12-26 | Les deux                                 |

**Liste des actions journalisées et justification de chacune :**

| Action (code)                | Raison de la journaliser                                                                                                                     |
| ---------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| `login_failed`             | Détecter les tentatives d'intrusion et les comptes ciblés ; l'adresse e-mail est masquée et le mot de passe n'est jamais stocké.         |
| `login_success`            | Savoir qui s'est connecté et quand, utile pour reconstituer les actions d'un compte.                                                        |
| `role_changed`             | Un changement de rôle donne des droits supplémentaires : il doit pouvoir être attribué à un administrateur.                             |
| `account_toggled`          | Activer/désactiver un compte change son accès : l'action est sensible et doit être tracée.                                               |
| `product_soft_deleted`     | Une mise à la corbeille peut retirer un produit de la boutique par erreur ou par malveillance.                                              |
| `product_restored`         | La restauration rétablit un produit : on doit savoir qui l'a fait.                                                                          |
| `product_deleted`          | La suppression définitive est irréversible : c'est l'action la plus critique à tracer.                                                    |
| `order_soft_deleted`       | Une commande mise à la corbeille affecte le suivi client et le chiffre d'affaires.                                                          |
| `order_restored`           | Rétablit une commande : utile pour expliquer un retour dans les listes.                                                                     |
| `order_deleted`            | Suppression définitive d'une commande : irréversible, donc journalisée.                                                                   |
| `password_reset_requested` | Une demande de réinitialisation peut précéder une prise de contrôle du compte ; l'adresse est masquée et le jeton n'est jamais stocké. |
| `password_reset_completed` | Le mot de passe a changé : l'auteur et la date doivent pouvoir être retrouvés.                                                            |
| `email_verification_sent`  | Un lien de vérification a été envoyé à l'inscription ou lors d'un renvoi ; utile pour suivre les relances.                              |
| `email_verified`           | L'adresse est maintenant maîtrisée par le titulaire du compte : changement d'état de sécurité à tracer.                                |
| `email_change_requested`   | Une nouvelle adresse est en attente : on doit savoir qui a demandé le changement et vers quelle adresse (masquée).                         |

**Choix de conception :** la table s'appelle `audit_log` et stocke `user_id`
(nul pour une adresse inconnue), `action`, `target_type`, `target_id`, un court
`details` en JSON, l'IP et les 255 premiers caractères du navigateur. Le helper
`audit_log()` centralise l'écriture et refuse les clés sensibles (mot de passe,
jeton, CSRF, clé secrète) avant insertion. L'adresse e-mail est masquée
(`a***@example.com`). L'IP est conservée en clair pour cet exercice local ;
sur un vrai site il faudrait prévoir une durée de conservation et l'anonymiser.

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction                                                                        | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [X]  | 11-12-26 | ETU 1                                    |
| Enregistrement automatique à chaque changement de statut                       | [X]  | 11-12-26 | ETU 1                                    |
| Affichage chronologique dans le détail d'une commande                          | [X]  | 11-12-26 | ETU 1                                    |
| Transitions de statut autorisées définies et contrôlées côté serveur      | [X]  | 11-12-26 | ETU 1                                    |

**Transitions autorisées (à compléter) :**

| Statut de départ        | Statuts possibles ensuite    | Rôle autorisé                                                                                             |
| ------------------------ | ---------------------------- | ----------------------------------------------------------------------------------------------------------- |
| `draft` (brouillon)    | `validated`, `cancelled` | Gestionnaire / Administrateur (validation) ; propriétaire ou gestionnaire/admin selon action d’annulation |
| `validated` (validée) | `delivered`, `cancelled` | Gestionnaire / Administrateur                                                                               |
| `delivered` (livrée)  | Aucun                        | —                                                                                                          |
| `cancelled` (annulée) | Aucun                        | —                                                                                                          |

**Note :** Table ajoutée : `order_status_history` (`order_id`, `user_id`, `ancien_statut`, `nouveau_statut`, `date`). `OrderModel::changeStatus()` enregistre automatiquement l’ancien et le nouveau statut à chaque transition. L’historique est affiché dans le détail commande (ordre chronologique). La table existante `orders_status` est conservée car elle est utilisée pour le statut courant des commandes.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test                                                   | Résultat attendu                         | Résultat constaté                                                                                                                                                              |
| ------------------------------------------------------ | ----------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Jeton de réinitialisation expiré                     | Refusé avec un message clair             | OK (14-12-26) : `expires_at` passé dans le passé via SQL, lien ouvert → page « Lien invalide », mot de passe inchangé                                                    |
| Jeton de réinitialisation déjà utilisé             | Refusé                                   | OK (11-12-26) : lien réutilisé refusé, page « Lien invalide ou expiré »                                                                                                    |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | OK (11-12-26) : même message affiché, « Si un compte correspond… »                                                                                                          |
| Plusieurs demandes rapprochées                        | Limite appliquée                         | OK (11-12-26) : 3 demandes acceptées, la 4e bloquée avec message de limite                                                                                                     |
| Accès au journal avec un compte non administrateur    | Refus (403)                               | OK (14-12-26) : 403 avec `utilisateur@example.com`, visiteur redirigé vers `/login`, admin : 200                                                                            |
| Changement de statut non autorisé par un utilisateur  | Refus                                     | OK (14-12-26) : **403** avec page « Accès refusé » et statut inchangé ; correction appliquée à `forbidden()` (et aux `notFound()` qui avaient le même défaut) |
| Vérif e-mail : token expiré / invalide / usurpé     | Refus avec message clair                  | OK (14-12-26, ETU 2) : les trois cas sont refusés avec un message clair ; un lien valide a ensuite permis de vérifier le compte                                                |
| Compte non vérifié : accès bloqué                  | Refus + message clair                     | OK (11-12-26) : connexion refusée avec message et lien de renvoi, aucune session créée                                                                                        |
| Aucun mot de passe / jeton dans les logs et l'audit    | 0 occurrence                              | OK (14-12-26) : 0 occurrence dans `audit_log` ; le lien est volontairement dans `mail.log` (boîte simulée)                                                                 |

**Autres tests réalisés :** Vérification e-mail (étape 2) : inscription → compte non vérifié créé + lien de vérification loggé ; tentative de connexion avant vérification refusée avec message clair ; renvoi du lien OK ; validation du lien OK puis connexion possible ; changement d’email demandé depuis `/profile/email` → ancienne adresse conservée, `pending_email` rempli, nouveau lien envoyé, remplacement effectué seulement après confirmation.

**Vérifications complémentaires du 14-12-26 :** base recréée depuis `schema.sql` + `seed.sql` (toutes les tables présentes) ; token de reset expiré refusé ; `/admin/journal` refusé à un utilisateur (403) ; changement de statut refusé à un utilisateur (403 après correction) ; route inconnue et produit inexistant → 404 ; recherche de mots de passe/jetons dans `audit_log` : aucune occurrence. Les jetons de vérification e-mail expiré, invalide et à adresse usurpée ont aussi été refusés avec un message clair (14-12-26, ETU 2) ; un lien valide a ensuite permis de vérifier le compte de test.

---

## Étape 6 : Jalon de la partie 1

- [X] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails) — 14-12-26
- [X] `schema.sql` et `seed.sql` à jour
- [X] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :`d7151e0`**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé          | Demande faite (résumée)                                                                         | Vérification effectuée                                                                                      | Modifications apportées au résultat                                                                                                                               |
| ------ | ----------------------- | ------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 5      | OpenCode (assistant IA) | Aider à repérer ce qui était fini, à cocher les cases TODO/MD et à corriger le code du refus | Relecture du code, tests HTTP réels (jeton expiré, 403, 404, refus de statut) et requêtes SQL              | Diagnostic du bug 200 au lieu de 403, correction avec `Flight::halt()` dans les contrôleurs et la route 404, précision sur le lien volontaire dans `mail.log` |
| 6      | OpenCode (assistant IA) | Aider à compléter ce MD (bilan, usage de l'IA, journal de séance) et le README                 | Relecture des faits : liste des commits, résultats des 9 tests, contenu du README et de la base recréée    | Rédaction du bilan du binôme et des points à reprendre avec l'enseignant                                                                                         |
| 3      | OpenCode (assistant IA) | Brancher les événements reset et vérification dans `audit_log`                               | Tests HTTP réels (demande/reset, inscription/validation, changement d'adresse) et requêtes SQL de contrôle | Ajout de 5 actions avec libellés, e-mails masqués et aucun secret dans les détails                                                                               |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors de l'étape 5, une première version utilisait `Flight::response()->status(403)` puis `render('errors/403')`. La page affichait bien « Accès refusé », donc le résultat semblait correct à l'écran, mais un test avec `curl -w '%{http_code}'` renvoyait **200 au lieu de 403**. On a repéré l'erreur en vérifiant le code HTTP réel et non seulement le contenu de la page. Correction : `Flight::halt(403, Flight::view()->fetch('errors/403', ...))`, appliquée aussi aux pages 404.

---

## Journal de séance

Une ligne par séance de travail.

| Date     | Durée  | Réalisé                                                                                                                                                                                                                                                                                                              | Reste à faire        | Blocages |
| -------- | ------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------- | -------- |
| 14-12-26 | ~50 min | Reprise des tests de sécurité : token reset expiré, accès au journal, changement de statut, recherche de secrets ; trois cas de jetons de vérification testés par ETU 2 ; mise à jour des cases de `todo-3.md` et de ce MD ; correction des codes 403/404 (`halt()` au lieu de `status()` + `render()`) | Commit final de ce MD | Aucun    |

---

## Répartition du travail pour la partie 1

| Membre           | Principales contributions                                                                                                                                          |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Membre 1 (ETU 1) | Étapes 1 et 2 (mot de passe oublié, vérification e-mail) et étape 4 (historique des statuts) ; participation à l'étape 3 (journal)                           |
| Membre 2 (ETU 2) | Étape 3 (journal des actions, à deux) et tests de sécurité de la partie 1, dont les trois cas de jetons de vérification (expiré, invalide, adresse usurpée) |

---

## Bilan du binôme

**Points réussis :** Les trois fonctions de la partie 1 sont démontrables : réinitialisation du mot de passe avec jeton haché, expirant et à usage unique, vérification de l'adresse e-mail avec conservation de l'ancienne adresse jusqu'à confirmation, et journal des actions consultable par l'administrateur. L'historique des statuts de commande est affiché dans le détail, et les 9 tests de sécurité de la partie 1 ont été réalisés. La base SQLite peut être recréée de zéro et le README documente l'installation, les comptes de démonstration et la boîte mail simulée.

**Difficultés principales du projet :** Gérer le cycle de vie des jetons (expiration, usage unique, hachage) et le changement d'adresse en attente sans écraser l'ancienne adresse. Distinguer la boîte mail simulée, où le lien contient le jeton volontairement, du journal d'audit où aucun secret ne doit apparaître. Recréer la base SQLite après chaque évolution du schéma. Enfin, le piège du code HTTP : `status(403)` suivi de `render()` affichait la bonne page mais renvoyait 200, ce qui ne se voyait pas dans le navigateur.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routes GET/POST regroupées et protégées par des middlewares (session, rôle, CSRF), données `$_GET`/`$_POST` validées côté serveur, jetons anti double envoi, requêtes SQL préparées avec `Flight::db()`, clés étrangères, index et transactions SQLite, gestion des sessions et redirections, et importance des codes de statut HTTP dans une réponse.

**Points à reprendre avec l'enseignant :** La conservation de l'adresse IP en clair dans `audit_log` (durée de conservation et anonymisation à prévoir), la limite anti-abus stockée en session contournable en supprimant le cookie, le passage d'un envoi d'e-mail simulé à du SMTP réel, l'intérêt de journaliser aussi les demandes de reset et les vérifications d'e-mail, et la cohabitation des tables `orders_status` (statut courant) et `order_status_history` (ancien → nouveau).
