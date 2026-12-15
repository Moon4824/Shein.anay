# Shein.anay

Une petite boutique en ligne. Le projet utilise FlightPHP et une base SQLite.

## Ce qu'il faut

- PHP 8.3 ou plus
- Composer 2.7 ou plus
- L'extension SQLite de PHP

Pour vérifier l'extension, tapez :

```bash
php -m | grep pdo_sqlite
```

Si rien ne s'affiche, activez `pdo_sqlite` dans la configuration de PHP.

## Installer

Dans le dossier du projet :

```bash
composer install
```

## Créer la base

```bash
composer db:init
```

Cette commande crée le fichier `app/database.sqlite`. Elle ajoute les tables et quelques données pour essayer l'application, y compris les tables du niveau 3 : `audit_log` (journal), `password_reset_token`, `email_verification_token` et `order_status_history`.

Si la base existe déjà, la commande refuse de la remplacer. Pour recommencer :

1. Supprimez `app/database.sqlite`.
2. Relancez `composer db:init`.

Attention : vous perdrez les données que vous avez créées.

## Lancer le site

```bash
composer start
```

Ouvrez ensuite cette adresse : http://localhost:8000

Pour arrêter le serveur, appuyez sur `Ctrl+C` dans le terminal.

## Comptes pour essayer

Le mot de passe est toujours `pwd123`.

| Rôle | Adresse e-mail | Ce que le rôle peut faire |
| --- | --- | --- |
| Utilisateur | `utilisateur@example.com` | Voir les produits, passer commande, voir ses commandes |
| Gestionnaire | `gestionnaire@example.com` | Gérer les produits et les commandes |
| Administrateur | `admin@example.com` | Tout voir, gérer les comptes, le tableau de bord et le journal |

Ces comptes sont déjà vérifiés et peuvent se connecter directement. Pour tester un compte non vérifié, créez un nouveau compte avec `/register`.

Ces comptes sont faits pour les tests. Ne les utilisez pas sur un vrai site.

## E-mails simulés

Aucun e-mail n'est réellement envoyé (pas de SMTP). Les liens sont écrits dans `storage/logs/mail.log` et peuvent être lus dans le navigateur sur **`/dev/mailbox`** (30 derniers messages).

Pour repartir d'une boîte vide :

```bash
rm -f storage/logs/mail.log
```

Les jetons de réinitialisation expirent après **10 minutes**, ceux de vérification après **60 minutes**.

## Mot de passe oublié

1. Cliquez sur « Mot de passe oublié ? » depuis `/login`, ou ouvrez `/forgot-password`.
2. Saisissez une adresse e-mail. Le message affiché est **identique** que le compte existe ou non.
3. Récupérez le lien `/reset-password?token=...` dans `/dev/mailbox` (ou dans `storage/logs/mail.log`).
4. Choisissez un nouveau mot de passe (8 caractères minimum) et confirmez-le.

Le lien expire après 10 minutes et ne peut servir qu'une seule fois. Au maximum 3 demandes sont acceptées pour une même adresse en 15 minutes.

## Vérification de l'adresse e-mail

1. Inscrivez-vous sur `/register` avec une nouvelle adresse : le compte est créé **non vérifié**.
2. Récupérez le lien `/verify-email?token=...` dans `/dev/mailbox`.
3. Tant que l'adresse n'est pas vérifiée, la connexion est refusée avec un message clair et un lien vers `/verify-email/resend` pour renvoyer le message.
4. Ouvrez le lien de vérification, puis connectez-vous.

Depuis `/profile/email`, vous pouvez demander un changement d'adresse : l'ancienne adresse reste active jusqu'à la confirmation du nouveau lien.

## Historique des statuts de commande

Le détail d'une commande affiche l'historique des changements **ancien statut → nouveau statut** (table `order_status_history`). Seuls les gestionnaires et administrateurs peuvent changer le statut ; les transitions autorisées sont contrôlées côté serveur.

## Journal des actions sensibles

L'administrateur peut consulter le journal à l'adresse `/admin/journal` (menu
**Administration → Journal des actions**). La page est paginée et filtrable par
action, par utilisateur et par période.

Y sont enregistrées : les connexions réussies et échouées, les demandes et les
réussites de réinitialisation du mot de passe, l'envoi et la validation des liens
de vérification, les demandes de changement d'adresse e-mail, les changements de
rôle, l'activation/désactivation de comptes, ainsi que les mises à la corbeille,
les restaurations et les suppressions définitives de produits et de commandes.
Chaque ligne contient la date, l'auteur, l'action, la cible et un court contexte
(adresse e-mail masquée, adresse IP et début du navigateur).

**Aucun mot de passe ni jeton n'est écrit dans ce journal** : les valeurs
sensibles sont filtrées avant l'insertion. Pour essayer : connectez-vous en tant
qu'administrateur, provoquez un échec de connexion, changez un rôle, puis
ouvrez le journal.

## Corbeille et restauration

Les produits et les commandes supprimés restent dans `/products/trash` et
`/orders/trash`. Un gestionnaire ou un administrateur peut les restaurer ;
l'administrateur seul peut les supprimer définitivement. La corbeille n'est pas
vidée automatiquement et chaque suppression définitive est journalisée.

## Alertes du tableau de bord

Le tableau de bord affiche deux alertes avec un libellé et une icône :
**stock bas** (produit dont `stock <= seuil_alerte`, seuil par défaut 5) et
**commandes en retard** (statut `validated` dont la date de livraison prévue est
dépassée). Chaque alerte mène à une liste filtrée. Les alertes peuvent être
masquées par utilisateur via les préférences.

## Préférences utilisateur

À la première connexion, une modale propose le choix de la langue (`fr` / `en`)
et l'activation des notifications. Les réglages sont enregistrés côté serveur
et retrouvés depuis un autre navigateur. Une icône dans la barre de navigation
permet d'activer ou désactiver les notifications à tout moment.

## Perte de connexion

Si une requête échoue faute de réseau, un message clair s'affiche, les saisies du
formulaire sont conservées et un bouton « Réessayer » renvoie le même formulaire
avec le même jeton anti-doublon : aucune ligne dupliquée n'est créée.

## État des fonctionnalités

Aucune fonctionnalité prévue dans le cahier des charges n'est non terminée.
Seuls les **tests automatisés**, marqués optionnels, ne sont pas réalisés pour
l'instant ; les parcours critiques ont été vérifiés manuellement.
