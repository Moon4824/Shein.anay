# Suivi — TP Webservices REST avec versions

**Binôme** : ETU00367 & ETU003970
**Classe / promotion** :S5 P18B
**Dépôt Git** : [github.com/Moon4824/Shein.anay.git](https://github.com/Moon4824/Shein.anay.git)

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé                        | Statut   | Temps passé (min) | Commit (hash court) |
| ------ | -------------------------------- | -------- | ------------------ | ------------------- |
| 0      | Préparation                     | Fait     | 5 min              | 28113f6             |
| 1      | Isoler le modèle                | Fait     | 10 min             | 803f64f             |
| 2      | Première route API v1           | Fait     | 15 min             | df2739b             |
| 3      | Codes HTTP et erreurs JSON       | Fait     | 15 min             | f0fd3e1             |
| 4      | POST, PUT, DELETE                | Fait     | 15 min             | febcbec             |
| 5      | Validation et format d'erreur v1 | Fait     | 30 min             | f0e7e65             |
| 6      | Pourquoi versionner (exercice)   | Fait     | 30 min             | 9378c8e             |
| 7      | Version 2                        | Fait     | 45 min             | a165281             |
| 8      | Dépréciation de la v1          | Fait     | 20 min             | f71dd09             |
| 9      | Documentation                    | Fait     | 20 min             |                     |
| 10     | Facultatif                       | À faire |                    |                     |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/orders`

Commande :

```bash
curl -i http://localhost:8000/api/v1/orders
```

Réponse (extrait) :

```
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 17:04:24 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=4ed7181e41; expires=Wed, 15 Dec 2027 23:04:24 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

[{"id":2,"0":2,"client_id":1,"1":1,"montant":83.5,"2":83.5,"date":"2026-12-05 15:45:00","3":"2026-12-05 15:45:00","nom":"Martin","4":"Martin","prenom":"Alice","5":"Alice","email":"utilisateur@example.com","6":"utilisateur@example.com","statut":"delivered","7":"delivered","statut_libelle":"Livr\u00e9e","8":"Livr\u00e9e"},{"id":1,"0":1,"client_id":1,"1":1,"montant":44.4,"2":44.4,"date":"2026-12-01 10:30:00","3":"2026-12-01 10:30:00","nom":"Martin","4":"Martin","prenom":"Alice","5":"Alice","email":"utilisateur@example.com","6":"utilisateur@example.com","statut":"validated","7":"validated","statut_libelle":"Valid\u00e9e","8":"Valid\u00e9e"}]
```

### Partie 3 — 404 JSON

Commandes :

```bash
curl -i http://localhost:8000/api/v1/orders/99999
curl -i http://localhost:8000/api/v1/inconnu
```

Réponses (extraits) :

```
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 17:27:35 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=c7aa26dab6; expires=Wed, 15 Dec 2027 23:27:35 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"erreur":"Commande introuvable"}
```

```
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 17:28:02 GMT
Connection: close
X-Powered-By: PHP/8.3.6 
Set-Cookie: tracy-session=8ac06e23d9; expires=Wed, 15 Dec 2027 23:28:02 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

Commandes (adaptées à la ressource `orders` du projet) :

```bash
# Création (201 + Location)
curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"client_id":1,"lines":[{"product_id":1,"qte":1}]}'

# Modification (200)
curl -i -X PUT http://localhost:8000/api/v1/orders/4 \
  -H "Content-Type: application/json" \
  -d '{"lines":[{"product_id":2,"qte":1}]}'

# Suppression (204)
curl -i -X DELETE http://localhost:8000/api/v1/orders/4

# Corps JSON invalide (400)
curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" -d 'not json'
```

Résultats :

```
HTTP/1.1 201 Created
Host: localhost:8000
Date: Tue, 15 Dec 2026 17:40:50 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=92363e2e8c; expires=Wed, 15 Dec 2027 23:40:50 GMT; Max-Age=31557600; path=/; HttpOnly
Location: /api/v1/orders/4
Content-Type: application/json

{"id":4}

HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 17:41:33 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=125bbc2731; expires=Wed, 15 Dec 2027 23:41:33 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"id":4,"0":4,"client_id":1,"1":1,"montant":14.5,"2":14.5,"date":"2026-12-15 17:40:50","3":"2026-12-15 17:40:50","deleted_at":null,"4":null,"nom":"Martin","5":"Martin","prenom":"Alice","6":"Alice","email":"utilisateur@example.com","7":"utilisateur@example.com","statut":"draft","8":"draft","statut_libelle":"Brouillon","9":"Brouillon"}

HTTP/1.1 204 No Content
Host: localhost:8000
Date: Tue, 15 Dec 2026 17:42:24 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=146b963242; expires=Wed, 15 Dec 2027 23:42:24 GMT; Max-Age=31557600; path=/; HttpOnly
Content-type: text/html; charset=UTF-8

HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Tue, 15 Dec 2026 17:42:50 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=0bfa7737f7; expires=Wed, 15 Dec 2027 23:42:50 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"erreur":"Corps JSON invalide"}
```

### Partie 5 — Validation (400)

```
curl -i -X POST http://localhost:8000/api/v1/orders   -H "Content-Type: application/json" -d '{"client":"","montant":-5}'

HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Tue, 15 Dec 2026 19:24:06 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=66fa033a2d; expires=Thu, 16 Dec 2027 01:24:06 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"erreur":"client_id : client existant obligatoire ; lines : au moins une ligne obligatoire"}
```

### Partie 7 — Liste v2 avec pagination et filtre

Commande :

```bash
curl -i "http://localhost:8000/api/v2/orders?page=1&limite=5&statut=validated"
```

Réponse (extrait) :

```
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 20:54:20 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=85c58a15b1; expires=Thu, 16 Dec 2027 02:54:20 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"data":[{"id":1,"client_id":1,"nom":"Martin","prenom":"Alice","email":"utilisateur@example.com","montant":{"valeur":44.4,"devise":"MGA"},"statut":"validated","statut_libelle":"Valid\u00e9e","date_commande":"2026-12-01 10:30:00"}],"meta":{"page":1,"limite":5,"total":1}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
curl -i http://localhost:8000/api/v1/orders | head -n 12000/api/v1/orders | head -n 12
  % Total    % Received % Xferd  Average Speed   Time    Time     Time  Current
                                 Dload  Upload   Total   Spent    Left  Speed
100   645    0   645    0     0  96658      0 --:--:-- --:--:-- --:--:--  104k
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 21:12:12 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=04de47c799; expires=Thu, 16 Dec 2027 03:12:12 GMT; Max-Age=31557600; path=/; HttpOnly
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/orders>; rel="successor-version"
Content-Type: application/json

[{"id":2,"0":2,"client_id":1,"1":1,"montant":83.5,"2":83.5,"date":"2026-12-05 15:45:00","3":"2026-12-05 15:45:00","nom":"Martin","4":"Martin","prenom":"Alice","5":"Alice","email":"utilisateur@example.com","6":"utilisateur@example.com","statut":"delivered","7":"delivered","statut_libelle":"Livr\u00e9e","8":"Livr\u00e9e"},{"id":1,"0":1,"client_id":1,"1":1,"montant":44.4,"2":44.4,"date":"2026-12-01 10:30:00","3":"2026-12-01 10:30:00","nom":"Martin","4":"Martin","prenom":"Alice","5":"Alice","email":"utilisateur@example.com","6":"utilisateur@example.com","statut":"validated","7":"validated","statut_libelle":"Valid\u00e9e","8":"Valid\u00e9e"}]
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement                                          | Compatible ou cassant | Justification (1 phrase)                                                                                                                                          |
| - | --------------------------------------------------- | --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1 | Ajouter le champ `email`                          | compatible            | (car on n'ajoute juste un champ ) Le client existant ignore les champs supplémentaires et continue de lire les anciens champs.                                   |
| 2 | Renommer `date_cmd` en `date_commande`          | cassant               | (car on l'utilise deja )  Le client existant lit date_cmd, qui n'existe plus après renommage (champ absent).                                                     |
| 3 | Passer `montant` à un objet `{valeur, devise}` | cassant               | (car on utilise formatNumber pour afficher montant)  Le client attend un nombre (montant) et ne peut plus l'utiliser directement si la valeur devient un objet.   |
| 4 | Ajouter le paramètre facultatif `?statut=`       | compatible            | (car c'est facultatif )   	Le paramètre est facultatif : les appels existants sans ?statut= gardent le même comportement.                                       |
| 5 | Entourer la liste d'un objet `{ "data": [...] }`  | cassant               | (car le client attend des tableaux )   Le client attend un tableau en racine ; avec un objet { "data": [...] }, son parcours/lecture échoue.                     |
| 6 | Renvoyer 404 au lieu d'une liste vide               | cassant               | (car le client peut comprendre que la liste vide signifie 200 )Le client traite 200 + liste vide comme un cas normal ; un 404 sera interprété comme une erreur. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Quand la table (les commandes) est vide, `OrderModel::allFor(0, true)` retourne un tableau PHP vide `[]` ; `Flight::json([])` renvoie `[]` avec l'en-tête `Content-Type: application/json`. Donc oui : c'est du JSON valide (un tableau vide, sans erreur).

**Partie 2 — Comparez la page `/orders` (web) et la réponse JSON : quelles données sont identiques, lesquelles diffèrent ?**

Réponse :

- Identiques : date, montant (valeur) et statut (libellé) de chaque commande.
- Différentes : la réponse JSON contient en plus `id`, `client_id`, `nom`, `prenom`, `email` (du client) et le statut sous forme de code + libellé ; le montant est numérique (`44.4`) dans le JSON alors que la page affiche « 44,40 Ar » ; la page est paginée (10 par page) alors que l'API v1 renvoie toutes les commandes d'un coup ; la page `/orders` nécessite une session, l'API v1 `/api/v1/orders` est accessible sans authentification.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que les deux contrôleurs appellent les mêmes méthodes du modèle `OrderModel` (`paginate`, `count`, `withClient`, `valider`, `create`, `updateLines`, `softDelete`). Tout le SQL reste dans `OrderModel` ; seule la sortie change, via les présentateurs `OrderPresenterV1` et `OrderPresenterV2`. La v1 et la v2 partagent donc exactement les mêmes requêtes et les mêmes règles métier.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Il suffit de modifier `OrderModel::valider()` dans **un seul fichier** (`app/models/OrderModel.php`). Comme le formulaire web, l'API v1 et l'API v2 appellent tous cette même méthode, la nouvelle règle s'applique automatiquement partout.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le **filtre facultatif `?statut=`** et la **pagination facultative** (`?page=&limite=`) : sans ces paramètres, la réponse v1 serait restée identique (mêmes données, même format). On ne l'a pas fait pour respecter la règle du TP : à partir du moment où la v2 existe, la v1 est figée (non-régression) et toute évolution de contrat passe par une nouvelle version.

---

## 5. Test de non-régression de la v1

| Appel testé               | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
| -------------------------- | ------------------------------------------------- | ---------------------------- |
| Liste                      | oui                                               | —                           |
| Un élément               | oui                                               | —                           |
| Élément inexistant (404) | oui                                               | —                           |
| Création                  | oui                                               | —                           |
| Validation (400)           | oui                                               | —                           |
| Suppression                | oui                                               | —                           |

> `app/tests/v1.sh` couvre en réalité 12 appels (liste, un élément, 404, route inconnue, création, modification, modification inexistante, validation, corps JSON invalide, suppression, lecture après suppression, suppression inexistante). Les scripts `v1.sh check` et `v2.sh check` passent tous les deux après la création de la v2.

---

## 6. Difficultés rencontrées

| Partie | Difficulté                                                                                                                                                                   | Solution trouvée (ou question restée ouverte)                                                                                                                                            |
| ------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 7      | Le test `diff` de non-régression échouait à cause du champ `date` (horodatage différent à chaque création) et de sa clé numérique en double dans la réponse v1.  | Neutraliser toutes les valeurs `AAAA-MM-JJ HH:MM:SS` avec `sed` avant de comparer, et restaurer `app/database.sqlite` à la fin du script pour que les `id` soient reproductibles. |
| 7      | `TypeError` dans `OrderPresenterV1::presenter()` : `OrderModel::allFor()` renvoie des objets `flight\util\Collection`, alors que `withClient()` renvoie un tableau. | Accepter `array                                                                                                                                                                            |
| 7      | Les essais `curl` manuels ont laissé une commande de test (`id=5`) en base.                                                                                              | Supprimer la commande et ses lignes/statuts, remettre les séquences SQLite à leur valeur d'origine, puis refaire la référence v1.                                                      |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé                 | Demande formulée (résumé)                                                                                                             | Réponse utilisée telle quelle, adaptée ou rejetée ?                                                         | Vérification faite (test, lecture, curl)                                                                   |
| ------ | ------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------- |
| 7      | OpenCode (DeepSeek V4.1 Flash) | Détailler la Partie 7, générer les présentateurs v1/v2, le contrôleur v2, le format d'erreur v2, les routes et les scripts de test. | Adaptée : code repris, puis corrigé après les erreurs de type `Collection` et de comparaison d'horodatage. | `php -l`, `curl` sur `/api/v2/orders`, `bash tests/v1.sh check` et `bash tests/v2.sh check` (OK). |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

La première version de `OrderPresenterV1::presenter()` était typée `array $order`, alors que `OrderModel::allFor()` renvoie des objets `flight\util\Collection` (seul `withClient()` renvoie un tableau). La liste v1 plantait donc en `500` (`TypeError`). L'erreur a été corrigée en acceptant `array|Collection` dans les deux présentateurs et en convertissant la `Collection` avec `getData()` dans le présentateur v2.

---

## 8. Répartition du travail dans le binôme

| Membre    | Parties principalement réalisées                                                | Parties relues ou testées pour l'autre                       |
| --------- | --------------------------------------------------------------------------------- | ------------------------------------------------------------- |
| ETU003967 | Parties 0, 1, 2, 4, 7 (préparation, modèle partagé, routes v1, CRUD, v2)       | Parties 3, 5, 6, 8, 9 (relecture, tests curl, vérifications) |
| ETU003970 | Parties 3, 5, 6, 8, 9 (erreurs JSON, validation, versioning, dépréciation, doc) | Parties 0, 1, 2, 4, 7 (relecture, tests curl, vérifications) |

---

## 9. Bilan

**Trois notions retenues :**

1. Une API REST expose les mêmes ressources que l'application web, mais en JSON, avec des routes, des verbes HTTP et des codes de statut cohérents (200/201/204/400/404).
2. Le modèle (accès base + règles métier) doit être partagé entre le web et l'API : une seule implémentation, plusieurs couches de présentation (HTML/JSON), ce qui évite la duplication.
3. Versionner une API (v1/v2) permet de faire évoluer le contrat sans casser les clients existants ; les changements cassants imposent une nouvelle version et une politique de dépréciation claire (Sunset/headers/doc).

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Ajouter une authentification (token/API key) sur les routes `/api/*` et une validation plus stricte des payloads (schéma, types) avec des erreurs détaillées par champ, tout en conservant la compatibilité de la v1.

---
