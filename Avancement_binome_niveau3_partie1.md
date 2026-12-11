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
| 3 | Journal des actions sensibles                      | À faire | …          |
| 4 | Historique des changements de statut des commandes | Terminé | 11-12-26    |
| 5 | Tests de sécurité de la partie 1                 | À faire | …          |
| 6 | Jalon de la partie 1                               | À faire | …          |

---

## Étape 1 : Mot de passe oublié

| Fonction                                                   | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Page de demande de réinitialisation                        | [X]  | 11-12-26 | ETU 1                                    |
| Jeton aléatoire stocké avec une date d'expiration        | [X]  | 11-12-26 | ETU 1                                    |
| Lien de réinitialisation envoyé (envoi réel ou simulé)  | [X]  | 11-12-26 | ETU 1                                    |
| Page de saisie du nouveau mot de passe                     | [X]  | 11-12-26 | ETU 1                                    |
| Jeton à usage unique, invalidé après emploi               | [X]  | 11-12-26 | ETU 1                                    |
| Message identique que le compte existe ou non              | [X]  | 11-12-26 | ETU 1                                    |
| Limite du nombre de demandes par adresse ou par période  | [X]  | 11-12-26 | ETU 1                                    |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure. C’est assez court pour limiter le risque si le lien fuit, mais suffisant pour tester et utiliser le lien sans stress.
- Jeton stocké en clair ou haché, avec la raison : Jeton **haché** (SHA-256) en base (`token_hash`). Le jeton brut n’est connu que dans le lien envoyé ; si la base fuit, le hash seul ne permet pas de réutiliser directement le lien.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : Envoi **simulé** en local : le lien est écrit dans `storage/logs/mail.log` et consultable côté interface via `/dev/mailbox` (outil de test).

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien de réinitialisation donne un accès sensible au compte, donc il ne doit pas rester valide longtemps. L’expiration limite la fenêtre d’attaque si le lien est intercepté ou consulté plus tard. L’usage unique empêche de réutiliser un lien déjà vu (historique, logs, partage), et on invalide aussi les anciens jetons après changement.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction                                                       | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [X]  | 11-12-26 | ETU 1                                    |
| Lien de vérification envoyé à l'inscription                  | [X]  | 11-12-26 | ETU 1                                    |
| Renvoi possible du lien                                        | [X]  | 11-12-26 | ETU 1                                    |
| Accès limité tant que l'adresse n'est pas vérifiée           | [X]  | 11-12-26 | ETU 1                                    |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [X]  | 11-12-26 | ETU 1                                    |
| Ancienne adresse conservée jusqu'à la confirmation           | [X]  | 11-12-26 | ETU 1                                    |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte non vérifié **ne peut pas se connecter** (connexion bloquée avec message clair + lien de renvoi). Cette règle est simple à appliquer côté serveur (contrôle dans `login()`) et évite qu’un compte avec une adresse non maîtrisée accède à l’application. Le renvoi du lien est possible via `/verify-email/resend`. En simulation locale, les liens sont visibles dans `/dev/mailbox`.

---

## Étape 3 : Journal des actions sensibles

| Fonction                                                                | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Table `AuditLog` ajoutée au schéma                                  | [ ]  | …   | …                                       |
| Connexions échouées enregistrées                                     | [ ]  | …   | …                                       |
| Suppressions (logiques et définitives) enregistrées                   | [ ]  | …   | …                                       |
| Changements de rôle enregistrés                                       | [ ]  | …   | …                                       |
| Écran `/admin/journal` réservé à l'administrateur                 | [ ]  | …   | …                                       |
| Liste paginée avec filtre par action, utilisateur et date              | [ ]  | …   | …                                       |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ]  | …   | …                                       |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
| ------ | ------------------------ |
| …     | …                       |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction                                                                        | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [X]  | 11-12-26 | ETU 1                                    |
| Enregistrement automatique à chaque changement de statut                        | [X]  | 11-12-26 | ETU 1                                    |
| Affichage chronologique dans le détail d'une commande                           | [X]  | 11-12-26 | ETU 1                                    |
| Transitions de statut autorisées définies et contrôlées côté serveur            | [X]  | 11-12-26 | ETU 1                                    |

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

| Test                                                   | Résultat attendu                         | Résultat constaté                                                                                   |
| ------------------------------------------------------ | ----------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| Jeton de réinitialisation expiré                     | Refusé avec un message clair             | Non testé manuellement (contrôle prévu par code : `expires_at` vérifié)                              |
| Jeton de réinitialisation déjà utilisé               | Refusé                                   | OK (lien réutilisé refusé : page “Lien invalide ou expiré”)                                          |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | OK (même message affiché : “Si un compte correspond…” )                                               |
| Plusieurs demandes rapprochées                       | Limite appliquée                         | OK (3 demandes acceptées, la 4e bloquée avec message de limite)                                        |
| Accès au journal avec un compte non administrateur    | Refus (403)                               | …                                                                                                    |
| Changement de statut non autorisé par un utilisateur  | Refus                                     | À tester/formaliser dans le cadre niveau 3 (les transitions sont déjà contrôlées côté serveur) |

**Autres tests réalisés :** Vérification e-mail (étape 2) : inscription → compte non vérifié créé + lien de vérification loggé ; tentative de connexion avant vérification refusée avec message clair ; renvoi du lien OK ; validation du lien OK puis connexion possible ; changement d’email demandé depuis `/profile/email` → ancienne adresse conservée, `pending_email` rempli, nouveau lien envoyé, remplacement effectué seulement après confirmation.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
| ------ | -------------- | ------------------------- | ------------------------ | ------------------------------------- |
| …     | …             | …                        | …                       | …                                    |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
| ---- | ------ | --------- | -------------- | -------- |
| …   | …     | …        | …             | …       |

---

## Répartition du travail pour la partie 1

| Membre           | Principales contributions |
| ---------------- | ------------------------- |
| Membre 1 (ETU 1) | …                        |
| Membre 2 (ETU 2) | …                        |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
