# Shein.anay

Application de gestion (vente en ligne) réalisée en binôme avec FlightPHP et SQLite.

## Prérequis

- PHP 8.3.6 (avec l'extension `pdo_sqlite`, à activer dans `php.ini` en décommentant la ligne correspondante)
- Composer 2.7.1

## Base de données

Le fichier SQLite est `app/database.sqlite`. Le modèle de données est décrit dans deux fichiers :

- `db/schema.png` — schéma du modèle de données (7 tables : `role`, `user`, `categorie`, `product`, `historique_prix`, `order`, `orderline`).
- `db/schema.sql` — création des tables, clés, contraintes et `PRAGMA foreign_keys = ON`.
- `db/seed.sql` — jeu de données de démonstration (3 rôles, 3 comptes, 3 catégories, 5 produits, 2 commandes).

Les deux scripts SQL activent `PRAGMA foreign_keys = ON` : sans cela, SQLite ignore les clés étrangères. Le même pragma est appliqué à chaque connexion PDO de l'application dans `app/config/services.php`.

Pour (re)créer la base à partir des scripts :

```bash
rm -f app/database.sqlite
sqlite3 app/database.sqlite < db/schema.sql
sqlite3 app/database.sqlite < db/seed.sql
```

Le `README` sera complété avec le lancement de l'application et les comptes de démonstration au jalon final (étape 9).
