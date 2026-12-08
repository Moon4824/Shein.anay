# Shein.anay

Application de gestion de vente en ligne réalisée avec FlightPHP et SQLite.

## Prérequis

- PHP 8.3 ou supérieur, avec l'extension `pdo_sqlite` activée.
- Composer 2.7 ou supérieur.

Vérifier que l'extension PDO SQLite est activée :

```bash
php -m | grep -i pdo_sqlite
```

Si aucune ligne n'est affichée, activer `pdo_sqlite` dans la configuration PHP utilisée par le terminal, puis relancer la vérification.

## Installation

Depuis la racine du projet, installer les dépendances PHP :

```bash
composer install
```

Si Composer n'est pas installé sur Debian ou Ubuntu :

```bash
sudo apt install composer
```

La configuration `app/config/config.php` est déjà fournie et pointe vers la base SQLite `app/database.sqlite`.

## Base de données

Le schéma est défini dans `db/schema.sql`. Les données de démonstration sont dans `db/seed.sql` : trois comptes, trois catégories, cinq produits et deux commandes. Après `composer install`, créez la base et chargez les données avec le script :

```bash
composer db:init
```

Le script crée `app/database.sqlite` et refuse d'écraser une base déjà présente. Pour repartir de zéro, supprimez d'abord `app/database.sqlite`, puis relancez `composer db:init`. Cette suppression efface toutes les données locales de la base.

## Lancement

Depuis la racine du projet :

```bash
composer start
```

Ouvrir ensuite [http://localhost:8000](http://localhost:8000). Pour arrêter le serveur, utiliser `Ctrl+C` dans le terminal.

Le serveur PHP intégré est prévu pour le développement local, pas pour un déploiement en production.

## Comptes de démonstration

Le mot de passe des trois comptes est `pwd123` :

| Rôle | Adresse e-mail |
| --- | --- |
| Utilisateur | `utilisateur@example.com` |
| Gestionnaire | `gestionnaire@example.com` |
| Administrateur | `admin@example.com` |

Ces identifiants sont réservés au développement et ne doivent pas être utilisés en production.
