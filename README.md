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

Cette commande crée le fichier `app/database.sqlite`. Elle ajoute les tables et quelques données pour essayer l'application.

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
| Administrateur | `admin@example.com` | Tout voir, gérer les comptes et le tableau de bord |

Ces comptes sont faits pour les tests. Ne les utilisez pas sur un vrai site.

## Journal des actions sensibles

L'administrateur peut consulter le journal à l'adresse `/admin/journal` (menu
**Administration → Journal des actions**). La page est paginée et filtrable par
action, par utilisateur et par période.

Y sont enregistrées : les connexions réussies et échouées, les changements de
rôle, l'activation/désactivation de comptes, ainsi que les mises à la corbeille,
les restaurations et les suppressions définitives de produits et de commandes.
Chaque ligne contient la date, l'auteur, l'action, la cible et un court contexte
(adresse e-mail masquée, adresse IP et début du navigateur).

**Aucun mot de passe ni jeton n'est écrit dans ce journal** : les valeurs
sensibles sont filtrées avant l'insertion. Pour essayer : connectez-vous en tant
qu'administrateur, provoquez un échec de connexion, changez un rôle, puis
ouvrez le journal.
