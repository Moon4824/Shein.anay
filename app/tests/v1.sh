#!/usr/bin/env bash
set -euo pipefail

# Usage :
#   bash app/tests/v1.sh save    -> enregistre la référence de la v1
#   bash app/tests/v1.sh check   -> compare la v1 actuelle avec la référence

MODE="${1:-check}"
BASE="${BASE:-http://localhost:8000/api/v1}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "$SCRIPT_DIR/../.." && pwd)"
DB="$ROOT_DIR/app/database.sqlite"
REF_DIR="$SCRIPT_DIR/reference/v1"
WORK_DIR="/tmp/v1_current"

if [ "$MODE" = "save" ]; then
    mkdir -p "$REF_DIR"
    OUT="$REF_DIR"
else
    rm -rf "$WORK_DIR"
    mkdir -p "$WORK_DIR"
    OUT="$WORK_DIR"
fi

if [ "$MODE" = "check" ] && [ ! -d "$REF_DIR" ]; then
    echo "Référence absente : lancez d'abord : bash app/tests/v1.sh save"
    exit 1
fi

# Le serveur doit tourner (composer start)
if ! curl -s -o /dev/null "$BASE/orders"; then
    echo "Serveur injoignable sur $BASE (lancez 'composer start' dans un autre terminal)"
    exit 1
fi

# La base est restaurée à la fin : les tests sont reproductibles
# et ne laissent aucune commande de test dans la base.
cp "$DB" /tmp/v1_database_backup.sqlite
restore_db() {
    cp /tmp/v1_database_backup.sqlite "$DB"
}
trap restore_db EXIT

# $1 = nom du cas, le reste = arguments curl
appel() {
    local nom="$1"
    shift
    curl -s -o "$OUT/$nom.body" -D "$OUT/$nom.headers" -w "%{http_code}" "$@" > "$OUT/$nom.status"
    # Neutralise tous les horodatages (y compris les clés numériques en double de la v1)
    sed -i -E 's/"[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}"/"<TIMESTAMP>"/g' "$OUT/$nom.body"
    grep -iE '^(HTTP/|Location:|Content-Type:)' "$OUT/$nom.headers" | tr -d '\r' > "$OUT/$nom.headers.clean"
    rm "$OUT/$nom.headers"
}

# 1. Liste (200)
appel liste "$BASE/orders"

# 2. Un élément (200)
appel un "$BASE/orders/1"

# 3. Élément inexistant (404 JSON)
appel inexistant "$BASE/orders/99999"

# 4. Route inconnue sous /api (404 JSON)
appel route_inconnue "$BASE/inconnu"

# 5. Création (201 + Location)
appel creation -X POST "$BASE/orders" \
    -H "Content-Type: application/json" \
    -d '{"client_id":1,"lines":[{"product_id":1,"qte":1}]}'

ID=$(php -r '$j = json_decode(file_get_contents($argv[1]), true); echo is_array($j) ? ($j["id"] ?? "") : "";' "$OUT/creation.body")

# 6. Modification (200)
appel modification -X PUT "$BASE/orders/$ID" \
    -H "Content-Type: application/json" \
    -d '{"lines":[{"product_id":1,"qte":2}]}'

# 7. Modification d'un élément inexistant (404)
appel modification_inexistante -X PUT "$BASE/orders/99999" \
    -H "Content-Type: application/json" \
    -d '{"lines":[{"product_id":1,"qte":2}]}'

# 8. Validation invalide (400 + format d'erreur v1)
appel validation -X POST "$BASE/orders" \
    -H "Content-Type: application/json" \
    -d '{"client_id":999999,"lines":[]}'

# 9. Corps JSON invalide (400)
appel corps_invalide -X POST "$BASE/orders" \
    -H "Content-Type: application/json" \
    -d 'not json'

# 10. Suppression (204)
appel suppression -X DELETE "$BASE/orders/$ID"

# 11. Lecture après suppression (404)
appel apres_suppression "$BASE/orders/$ID"

# 12. Suppression d'un élément inexistant (404)
appel suppression_inexistante -X DELETE "$BASE/orders/99999"

if [ "$MODE" = "check" ]; then
    if diff -ru "$REF_DIR" "$WORK_DIR"; then
        echo "OK : la v1 est identique à la référence."
    else
        echo "ÉCHEC : la v1 a changé (voir le diff ci-dessus)."
        exit 1
    fi
else
    echo "Référence enregistrée dans $REF_DIR"
fi
