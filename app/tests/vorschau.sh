#!/bin/sh
# Startet die App lokal zum Ansehen: Wegwerf-PostgreSQL, Migration, Startdaten, Tailwind-Build und PHP-Server.
# Aufruf aus app/:  sh tests/vorschau.sh      Dann http://127.0.0.1:3090 öffnen.
# Anmeldung: Benutzer "kaffeetrinker" oder "barista", Passwort "kaffee-demo" (nur für diese Vorschau).
# Mit Strg-C endet die Vorschau; Datenbank, Server und Netz werden wieder entfernt.
# Voraussetzung: nur Docker. Der erste Lauf lädt die Tailwind-Binary und die JavaScript-Pakete aus dem Netz.
set -eu
# Kein Dateinamen-Muster beim Aufteilen von $UMGEBUNG (die Datenbank-URL enthält ein ?).
set -f

PORT=3090
PASSWORT="kaffee-demo"
LAUF="$(od -An -N8 -tx1 /dev/urandom | tr -d ' \n')"
NETZ="kaffee-vorschau-netz-$LAUF"
DB="kaffee-vorschau-db-$LAUF"
SERVER="kaffee-vorschau-server-$LAUF"
LABEL="kaffee.vorschau=$LAUF"
DB_ID=""
NETZ_ID=""
SERVER_ID=""

# Entfernt nur, was dieser Lauf selbst angelegt hat.
cleanup() {
    trap - EXIT INT TERM
    if [ -n "$SERVER_ID" ]; then
        docker rm -f "$SERVER_ID" >/dev/null 2>&1 || true
    fi
    if [ -n "$DB_ID" ]; then
        docker rm -f "$DB_ID" >/dev/null 2>&1 || true
    fi
    if [ -n "$NETZ_ID" ]; then
        docker network rm "$NETZ_ID" >/dev/null 2>&1 || true
    fi
}
trap cleanup EXIT INT TERM

BILD_ID="$(docker build -q --target test .)"
NUTZER="$(id -u):$(id -g)"

# Der Hash des Demo-Passworts entsteht erst hier; im Repo steht nur das Passwort selbst.
HASH="$(docker run --rm --user "$NUTZER" "$BILD_ID" php -r "echo password_hash('$PASSWORT', PASSWORD_BCRYPT);")"

docker run --rm --user "$NUTZER" -e COMPOSER_HOME=/tmp/composer -v "$PWD":/app -w /app "$BILD_ID" \
    composer install --no-interaction --no-progress --no-scripts >/dev/null

NETZ_ID="$(docker network create --label "$LABEL" "$NETZ")"
DB_ID="$(docker run -d --name "$DB" --label "$LABEL" --network "$NETZ" \
    -e POSTGRES_USER=kaffee_vorschau -e POSTGRES_PASSWORD=nur-fuer-die-vorschau -e POSTGRES_DB=kaffee_vorschau \
    postgres:18)"

WARTEZEIT=0
until docker exec "$DB_ID" pg_isready -h 127.0.0.1 -U kaffee_vorschau -d kaffee_vorschau >/dev/null 2>&1; do
    if [ "$WARTEZEIT" -ge 60 ]; then
        echo "Abbruch: PostgreSQL ist nach 60 s nicht bereit." >&2
        exit 1
    fi
    sleep 1
    WARTEZEIT=$((WARTEZEIT + 1))
done

# Die App liest keine .env-Datei; alle Werte kommen aus der Umgebung des Containers.
UMGEBUNG="-e APP_ENV=dev -e APP_DEBUG=1 -e APP_SECRET=nur-fuer-die-vorschau-kein-geheimnis -e DEFAULT_URI=http://127.0.0.1:$PORT"
UMGEBUNG="$UMGEBUNG -e DATABASE_URL=postgresql://kaffee_vorschau:nur-fuer-die-vorschau@$DB:5432/kaffee_vorschau?serverVersion=18&charset=utf8"

# shellcheck disable=SC2086
docker run --rm --user "$NUTZER" --network "$NETZ" $UMGEBUNG -e KAFFEE_PASSWORT_HASH="$HASH" -v "$PWD":/app -w /app "$BILD_ID" \
    sh -c 'php bin/console doctrine:migrations:migrate --no-interaction >/dev/null \
        && php bin/console kaffee:startdaten \
        && php bin/console importmap:install \
        && php bin/console tailwind:build'

# shellcheck disable=SC2086
SERVER_ID="$(docker run -d --name "$SERVER" --label "$LABEL" --user "$NUTZER" --network "$NETZ" \
    -p "127.0.0.1:$PORT:$PORT" $UMGEBUNG -e KAFFEE_PASSWORT_HASH="$HASH" -e PHP_CLI_SERVER_WORKERS=4 \
    -v "$PWD":/app -w /app "$BILD_ID" php -S "0.0.0.0:$PORT" -t public)"

echo "Vorschau läuft: http://127.0.0.1:$PORT  (kaffeetrinker oder barista, Passwort: $PASSWORT). Beenden mit Strg-C."
docker logs -f "$SERVER_ID" &
wait $!
