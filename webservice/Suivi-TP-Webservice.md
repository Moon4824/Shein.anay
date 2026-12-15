HTTP/1.1 201 Created
Host: localhost:8000
Date: Tue, 15 Dec 2026 17:40:50 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=92363e2e8c; expires=Wed, 15 Dec 2027 23:40:50 GMT; Max-Age=31557600; path=/; HttpOnly
Location: /api/v1/orders/4
Content-Type: application/json

{"id":4}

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
| 5      | Validation et format d'erreur v1 | Fait     |                    | f0e7e65             |
| 6      | Pourquoi versionner (exercice)   | À faire |                    |                     |
| 7      | Version 2                        | À faire |                    |                     |
| 8      | Dépréciation de la v1          | À faire |                    |                     |
| 9      | Documentation                    | À faire |                    |                     |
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

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement                                          | Compatible ou cassant | Justification (1 phrase)                                     |
| - | --------------------------------------------------- | --------------------- | ------------------------------------------------------------ |
| 1 | Ajouter le champ `email`                          | compatible            | (car on n'ajoute juste un champ ) Le client existant ignore les champs supplémentaires et continue de lire les anciens champs.                             |
| 2 | Renommer `date_cmd` en `date_commande`          | cassant               | (car on l'utilise deja )  Le client existant lit date_cmd, qui n'existe plus après renommage (champ absent).                                     |
| 3 | Passer `montant` à un objet `{valeur, devise}` | cassant               | (car on utilise formatNumber pour afficher montant)  Le client attend un nombre (montant) et ne peut plus l'utiliser directement si la valeur devient un objet.          |
| 4 | Ajouter le paramètre facultatif `?statut=`       | compatible            | (car c'est facultatif )   	Le paramètre est facultatif : les appels existants sans ?statut= gardent le même comportement.                                     |
| 5 | Entourer la liste d'un objet `{ "data": [...] }`  | cassant               | (car le client attend des tableaux )   Le client attend un tableau en racine ; avec un objet { "data": [...] }, son parcours/lecture échoue.                        |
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

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé               | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
| -------------------------- | ------------------------------------------------- | ---------------------------- |
| Liste                      |                                                   |                              |
| Un élément               |                                                   |                              |
| Élément inexistant (404) |                                                   |                              |
| Création                  |                                                   |                              |
| Validation (400)           |                                                   |                              |
| Suppression                |                                                   |                              |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
| ------ | ----------- | ----------------------------------------------- |
|        |             |                                                 |
|        |             |                                                 |
|        |             |                                                 |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
| ------ | -------------- | ---------------------------- | ------------------------------------------------------- | ----------------------------------------- |
|        |                |                              |                                                         |                                           |
|        |                |                              |                                                         |                                           |
|        |                |                              |                                                         |                                           |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
| ------ | ---------------------------------- | --------------------------------------- |
|        |                                    |                                         |
|        |                                    |                                         |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…
