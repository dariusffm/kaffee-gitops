#!/bin/sh
# Startet alle Tests (Unit + Integration) gegen eine Wegwerf-PostgreSQL-18 in Docker.
# Aufruf aus app/:  sh tests/integrationstests.sh [phpunit-Argumente]
# Voraussetzung: nur Docker. composer install läuft im Test-Image.
set -eu

# Jeder Lauf bekommt eigene, zufällige Namen; so zerstören sich parallele Läufe nicht gegenseitig,
# auch nicht in getrennten PID-Namespaces (dort sind PID und Sekunde nicht eindeutig).
LAUF="$(od -An -N8 -tx1 /dev/urandom | tr -d ' \n')"
NETZ="kaffee-test-netz-$LAUF"
DB="kaffee-test-db-$LAUF"
LABEL="kaffee.testlauf=$LAUF"
DB_ID=""
NETZ_ID=""

# Entfernt nur, was dieser Lauf selbst erfolgreich angelegt hat (Docker-IDs werden erst nach dem Anlegen gesetzt).
cleanup() {
    if [ -n "$DB_ID" ]; then
        docker rm -f "$DB_ID" >/dev/null 2>&1 || true
    fi
    if [ -n "$NETZ_ID" ]; then
        docker network rm "$NETZ_ID" >/dev/null 2>&1 || true
    fi
}
trap cleanup EXIT

# Die Image-ID statt eines festen Tags: ein paralleler Build kann sie nicht überschreiben.
BILD_ID="$(docker build -q --target test .)"
# Mit der eigenen Benutzer-ID, damit vendor/ und var/ unter Linux nicht root gehören.
# --no-scripts: cache:clear bräuchte die App-Umgebungswerte; PHPUnit baut den Kernel ohnehin selbst.
NUTZER="$(id -u):$(id -g)"
docker run --rm --user "$NUTZER" -e COMPOSER_HOME=/tmp/composer \
    -v "$PWD":/app -w /app "$BILD_ID" composer install --no-interaction --no-progress --no-scripts >/dev/null
# base.html.twig bindet die JavaScript-Pakete ein; ohne assets/vendor/ (nicht im Repo) antwortet jede Seite mit 500.
# Der Befehl braucht keine Datenbank, die App nur gesetzte Umgebungswerte.
docker run --rm --user "$NUTZER" -e APP_ENV=test -e APP_SECRET=nur-fuer-tests-kein-geheimnis \
    -e DEFAULT_URI=http://localhost -e DATABASE_URL="postgresql://unbenutzt@localhost/unbenutzt?serverVersion=18" \
    -e KAFFEE_PASSWORT_HASH=unbenutzt \
    -v "$PWD":/app -w /app "$BILD_ID" php bin/console importmap:install >/dev/null
NETZ_ID="$(docker network create --label "$LABEL" "$NETZ")"
# Die Zugangsdaten sind Testwerte der Wegwerf-DB und stehen so auch in phpunit.dist.xml.
# Der Netzwerk-Alias kaffee-test-db ist der Hostname aus phpunit.dist.xml; er gilt nur in diesem Lauf-Netz.
DB_ID="$(docker run -d --name "$DB" --label "$LABEL" --network "$NETZ" --network-alias kaffee-test-db \
    -e POSTGRES_USER=kaffee_test -e POSTGRES_PASSWORD=nur-fuer-tests -e POSTGRES_DB=kaffee_test \
    postgres:18)"

BEREIT_ZEITLIMIT=60
WARTEZEIT=0
until docker exec "$DB_ID" pg_isready -h 127.0.0.1 -U kaffee_test -d kaffee_test >/dev/null 2>&1; do
    if [ "$WARTEZEIT" -ge "$BEREIT_ZEITLIMIT" ]; then
        echo "Abbruch: PostgreSQL ist nach ${BEREIT_ZEITLIMIT} s nicht bereit. Log des Containers:" >&2
        docker logs "$DB_ID" >&2 || true
        exit 1
    fi
    sleep 1
    WARTEZEIT=$((WARTEZEIT + 1))
done

# KAFFEE_WEGWERF_DATENBANK=ja gibt den Tests frei, das Schema zu löschen; nur dieses Skript setzt es.
docker run --rm --user "$NUTZER" --label "$LABEL" --network "$NETZ" -e KAFFEE_WEGWERF_DATENBANK=ja \
    -v "$PWD":/app -w /app "$BILD_ID" vendor/bin/phpunit "$@"
