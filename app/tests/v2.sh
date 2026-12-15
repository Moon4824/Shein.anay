#!/usr/bin/env bash
set -euo pipefail

# Usage :
#   bash app/tests/v2.sh save    -> enregistre la référence de la v2
#   bash app/tests/v2.sh check   -> compare la v2 actuelle avec la référence

MODE="${1:-check}"
BASE="${BASE:-http://localhost:8000/api/v2}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "$SCRIPT_DIR/../.." && pwd)"
DB="$ROOT_DIR/app/database.sqlite"
REF_DIR="$SCRIPT_DIR/reference/v2"
WORK_DIR="/tmp/v2_current"

if [ "$MODE" = "save" ]; then
    mkdir -p "$REF_DIR"
    OUT="$REF_DIR"
else
    rm -rf "$WORK_DIR"
    mkdir -p "$WORK_DIR"
    OUT="$WORK_DIR"
fi

if [ "$MODE" = "check" ] && [ ! -d "$REF_DIR" ]; then
    echo "Référence absente : lancez d'abord : bash app/tests/v2.sh save"
    exit 1
fi

# Le serveur doit tourner (composer start)
if ! curl -s -o /dev/null "$BASE/orders"; then
    echo "Serveur injoignable sur $BASE (lancez 'composer start' dans un autre terminal)"
    exit 1
fi

# La base est restaurée à la fin : les tests sont reproductibles
# et ne laissent aucune commande de test dans la base.
cp "$DB" /tmp/v2_database_backup.sqlite
restore_db() {
    cp /tmp/v2_database_backup.sqlite "$DB"
}
trap restore_db EXIT

# $1 = nom du cas, le reste = arguments curl
appel() {
    local nom="$1"
    shift
    curl -s -o "$OUT/$nom.body" -D "$OUT/$nom.headers" -w "%{http_code}" "$@" > "$OUT/$nom.status"
    # Neutralise tous les horodatages (date_commande, etc.)
    sed -i -E 's/"[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}"/"<TIMESTAMP>"/g' "$OUT/$nom.body"
    grep -iE '^(HTTP/|Location:|Content-Type:)' "$OUT/$nom.headers" | tr -d '\r' > "$OUT/$nom.headers.clean"
    rm "$OUT/$nom.headers"
}

# 1. Liste (200, enveloppe data/meta)
appel liste "$BASE/orders"

# 2. Pagination (200, meta page/limite/total)
appel pagination "$BASE/orders?page=1&limite=1"

# 3. Filtre par statut (200)
appel filtre "$BASE/orders?statut=validated"

# 4. Filtre statut inconnu (400 format v2)
appel filtre_inconnu "$BASE/orders?statut=payee"

# 5. Un élément (200, data)
appel un "$BASE/orders/1"

# 6. Élément inexistant (404 format v2)
appel inexistant "$BASE/orders/99999"

# 7. Route inconnue sous /api/v2 (404 format v2)
appel route_inconnue "$BASE/inconnu"

# 8. Création (201 + Location)
appel creation -X POST "$BASE/orders" \
    -H "Content-Type: application/json" \
    -d '{"client_id":1,"lines":[{"product_id":1,"qte":1}]}'

ID=$(php -r '$j = json_decode(file_get_contents($argv[1]), true); echo is_array($j) ? ($j["data"]["id"] ?? "") : "";' "$OUT/creation.body")

# 9. Modification (200)
appel modification -X PUT "$BASE/orders/$ID" \
    -H "Content-Type: application/json" \
    -d '{"lines":[{"product_id":1,"qte":2}]}'

# 10. Modification d'un élément inexistant (404)
appel modification_inexistante -X PUT "$BASE/orders/99999" \
    -H "Content-Type: application/json" \
    -d '{"lines":[{"product_id":1,"qte":2}]}'

# 11. Validation invalide (400 format v2 avec champs)
appel validation -X POST "$BASE/orders" \
    -H "Content-Type: application/json" \
    -d '{"client_id":999999,"lines":[]}'

# 12. Corps JSON invalide (400 format v2)
appel corps_invalide -X POST "$BASE/orders" \
    -H "Content-Type: application/json" \
    -d 'not json'

# 13. Suppression (204)
appel suppression -X DELETE "$BASE/orders/$ID"

# 14. Lecture après suppression (404)
appel apres_suppression "$BASE/orders/$ID"

if [ "$MODE" = "check" ]; then
    if diff -ru "$REF_DIR" "$WORK_DIR"; then
        echo "OK : la v2 est identique à la référence."
    else
        echo "ÉCHEC : la v2 a changé (voir le diff ci-dessus)."
        exit 1
    fi
else
    echo "Référence enregistrée dans $REF_DIR"
fi
