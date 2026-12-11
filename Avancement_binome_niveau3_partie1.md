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
| 1 | Mot de passe oublié                               | À faire | …          |
| 2 | Vérification de l'adresse e-mail                  | À faire | …          |
| 3 | Journal des actions sensibles                      | Terminé | 11-12-26    |
| 4 | Historique des changements de statut des commandes | En cours | …          |
| 5 | Tests de sécurité de la partie 1                 | À faire | …          |
| 6 | Jalon de la partie 1                               | À faire | …          |

---

## Étape 1 : Mot de passe oublié

| Fonction                                                   | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Page de demande de réinitialisation                       | [ ]  | …   | …                                       |
| Jeton aléatoire stocké avec une date d'expiration        | [ ]  | …   | …                                       |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [ ]  | …   | …                                       |
| Page de saisie du nouveau mot de passe                     | [ ]  | …   | …                                       |
| Jeton à usage unique, invalidé après emploi             | [ ]  | …   | …                                       |
| Message identique que le compte existe ou non              | [ ]  | …   | …                                       |
| Limite du nombre de demandes par adresse ou par période   | [ ]  | …   | …                                       |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : …
- Jeton stocké en clair ou haché, avec la raison : …
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : …

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

…

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction                                                               | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ ]  | …   | …                                       |
| Lien de vérification envoyé à l'inscription                         | [ ]  | …   | …                                       |
| Renvoi possible du lien                                                | [ ]  | …   | …                                       |
| Accès limité tant que l'adresse n'est pas vérifiée                 | [ ]  | …   | …                                       |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement  | [ ]  | …   | …                                       |
| Ancienne adresse conservée jusqu'à la confirmation                   | [ ]  | …   | …                                       |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

…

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

**Liste des actions journalisées et justification de chacune :**

| Action (code)            | Raison de la journaliser                                                                                                             |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------ |
| `login_failed`         | Détecter les tentatives d'intrusion et les comptes ciblés ; l'adresse e-mail est masquée et le mot de passe n'est jamais stocké. |
| `login_success`        | Savoir qui s'est connecté et quand, utile pour reconstituer les actions d'un compte.                                                |
| `role_changed`         | Un changement de rôle donne des droits supplémentaires : il doit pouvoir être attribué à un administrateur.                     |
| `account_toggled`      | Activer/désactiver un compte change son accès : l'action est sensible et doit être tracée.                                       |
| `product_soft_deleted` | Une mise à la corbeille peut retirer un produit de la boutique par erreur ou par malveillance.                                      |
| `product_restored`     | La restauration rétablit un produit : on doit savoir qui l'a fait.                                                                  |
| `product_deleted`      | La suppression définitive est irréversible : c'est l'action la plus critique à tracer.                                            |
| `order_soft_deleted`   | Une commande mise à la corbeille affecte le suivi client et le chiffre d'affaires.                                                  |
| `order_restored`       | Rétablit une commande : utile pour expliquer un retour dans les listes.                                                             |
| `order_deleted`        | Suppression définitive d'une commande : irréversible, donc journalisée.                                                           |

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
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ]  | 10-12-26 | Les deux                                 |
| Enregistrement automatique à chaque changement de statut                       | [X]  | 10-12-26 | Les deux                                 |
| Affichage chronologique dans le détail d'une commande                          | [X]  | 10-12-26 | Les deux                                 |
| Transitions de statut autorisées définies et contrôlées côté serveur      | [X]  | 10-12-26 | Les deux                                 |

**Transitions autorisées (à compléter) :**

| Statut de départ        | Statuts possibles ensuite    | Rôle autorisé                                                                                             |
| ------------------------ | ---------------------------- | ----------------------------------------------------------------------------------------------------------- |
| `draft` (brouillon)    | `validated`, `cancelled` | Gestionnaire / Administrateur (validation) ; propriétaire ou gestionnaire/admin selon action d’annulation |
| `validated` (validée) | `delivered`, `cancelled` | Gestionnaire / Administrateur                                                                               |
| `delivered` (livrée)  | Aucun                        | —                                                                                                          |
| `cancelled` (annulée) | Aucun                        | —                                                                                                          |

**Note :** Le projet enregistre déjà un historique dans `orders_status` (commande, utilisateur auteur, statut, date, commentaire) avec affichage chronologique dans le détail commande. La structure ne stocke pas encore explicitement “ancien statut / nouveau statut” dans deux colonnes dédiées ; à adapter si l’énoncé exige ce format exact.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test                                                   | Résultat attendu                         | Résultat constaté                                                                                                                     |
| ------------------------------------------------------ | ----------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Jeton de réinitialisation expiré                     | Refusé avec un message clair             | …                                                                                                                                      |
| Jeton de réinitialisation déjà utilisé             | Refusé                                   | …                                                                                                                                      |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | …                                                                                                                                      |
| Plusieurs demandes rapprochées                        | Limite appliquée                         | …                                                                                                                                      |
| Accès au journal avec un compte non administrateur    | Refus (403)                               | Refus (403) vérifié le 11-12-26 avec le compte `utilisateur@example.com` ; un visiteur non connecté est redirigé vers `/login`. |
| Changement de statut non autorisé par un utilisateur  | Refus                                     | À tester/formaliser dans le cadre niveau 3 (les transitions sont déjà contrôlées côté serveur)                                   |

**Autres tests réalisés :** …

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
