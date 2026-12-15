# API REST Shein.anay

## Base URL

```text
http://localhost:8000
```

Le serveur utilise les ressources réelles de l'application : les routes portent sur les **commandes**, appelées `orders` dans le code.

## Versions disponibles

| Version | Préfixe | État |
| --- | --- | --- |
| v1 | `/api/v1` | Dépréciée |
| v2 | `/api/v2` | Stable |

La v1 répondra aux en-têtes suivants sur toutes ses routes :

```text
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/orders>; rel="successor-version"
```

Date de dépréciation : 16 décembre 2026.

Date de retrait prévue : 30 juin 2027.

## Authentification

Les routes API actuelles sont publiques dans cette version du TP. Elles ne demandent ni jeton de session ni connexion.

## Format JSON

Version 1 :

```json
{"erreur":"Commande introuvable"}
```

Version 2 :

```json
{
  "erreur": {
    "code": "INTROUVABLE",
    "message": "Commande introuvable",
    "champs": {}
  }
}
```

## Routes v1

### Lister les commandes

```bash
curl -i http://localhost:8000/api/v1/orders
```

- Méthode : `GET`
- Succès : `200 OK`, tableau JSON
- Erreurs : `404` pour une route inconnue

### Lire une commande

```bash
curl -i http://localhost:8000/api/v1/orders/1
```

- Méthode : `GET`
- Succès : `200 OK`
- Absence : `404 Not Found`

### Créer une commande

```bash
curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"client_id":1,"lines":[{"product_id":1,"qte":1}]}'
```

- Succès : `201 Created`
- En-tête : `Location: /api/v1/orders/<id>`
- Corps : `{"id":<id>}`
- Données invalides : `400 Bad Request`

### Modifier une commande

```bash
curl -i -X PUT http://localhost:8000/api/v1/orders/1 \
  -H "Content-Type: application/json" \
  -d '{"lines":[{"product_id":2,"qte":1}]}'
```

- Succès : `200 OK`
- Absence : `404 Not Found`
- Données invalides : `400 Bad Request`

### Supprimer une commande

```bash
curl -i -X DELETE http://localhost:8000/api/v1/orders/1
```

- Succès : `204 No Content`, sans corps
- Absence : `404 Not Found`

## Routes v2

### Lister avec pagination et filtre

```bash
curl -i "http://localhost:8000/api/v2/orders?page=1&limite=5&statut=validated"
```

Exemple de réponse :

```json
{
  "data": [
    {
      "id": 1,
      "client_id": 1,
      "nom": "Martin",
      "prenom": "Alice",
      "email": "utilisateur@example.com",
      "montant": {"valeur": 44.4, "devise": "MGA"},
      "statut": "validated",
      "statut_libelle": "Validée",
      "date_commande": "2026-12-01 10:30:00"
    }
  ],
  "meta": {"page": 1, "limite": 5, "total": 1}
}
```

- Paramètre `page` : page demandée, commence à 1
- Paramètre `limite` : nombre d'éléments, maximum 100
- Paramètre `statut` : statut optionnel
- Succès : `200 OK`
- Statut invalide : `400 Bad Request`

### Lire une commande

```bash
curl -i http://localhost:8000/api/v2/orders/1
```

- Succès : `200 OK`, enveloppé dans `data`
- Absence : `404 Not Found`

### Créer une commande

```bash
curl -i -X POST http://localhost:8000/api/v2/orders \
  -H "Content-Type: application/json" \
  -d '{"client_id":1,"lines":[{"product_id":1,"qte":1}]}'
```

- Succès : `201 Created` avec `Location`
- Données invalides : `400 Bad Request` avec détail champ par champ

### Modifier une commande

```bash
curl -i -X PUT http://localhost:8000/api/v2/orders/1 \
  -H "Content-Type: application/json" \
  -d '{"lines":[{"product_id":2,"qte":1}]}'
```

- Succès : `200 OK`
- Absence : `404 Not Found`
- Données invalides : `400 Bad Request`

### Supprimer une commande

```bash
curl -i -X DELETE http://localhost:8000/api/v2/orders/1
```

- Succès : `204 No Content`
- Absence : `404 Not Found`

## Différences v1 / v2

| Changement | v1 | v2 |
| --- | --- | --- |
| Enveloppe de liste | Tableau JSON | `{ "data": [...], "meta": {...} }` |
| Champ date | `date` | `date_commande` |
| Montant | Nombre | `{ "valeur": 44.4, "devise": "MGA" }` |
| Pagination | Absente | `page` et `limite` |
| Filtre | Aucun | `statut` |
| Erreurs | `{"erreur":"message"}` | `{"erreur":{"code","message","champs"}}` |

## Erreurs courantes

| Code | Sens |
| --- | --- |
| 200 | Lecture ou modification réussie |
| 201 | Création réussie |
| 204 | Suppression réussie, aucun corps |
| 400 | Corps JSON ou données invalides |
| 404 | Route ou ressource inexistante |

## Routes inconnues

Toute adresse commençant par `/api/v2` renvoie une erreur structurée v2 avec `404`. Les autres adresses commençant par `/api` renvoient une erreur v1 avec `404`.

Exemples :

```bash
curl -i http://localhost:8000/api/v1/inconnu
curl -i http://localhost:8000/api/v9/orders
curl -i http://localhost:8000/api/v2/inconnu
```

## Migration v1 vers v2

1. Remplacer `/api/v1/orders` par `/api/v2/orders`.
2. Lire les éléments dans `data` au lieu de la racine du tableau.
3. Lire `meta.page`, `meta.limite` et `meta.total` pour la pagination.
4. Utiliser `date_commande` à la place de `date`.
5. Lire le montant dans `montant.valeur` et `montant.devise`.
