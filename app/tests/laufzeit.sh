#!/bin/sh
# Prüft das Laufzeit-Image so, wie Kubernetes es startet: nicht root, Dateisystem schreibgeschützt,
# keine Capabilities. Aufruf aus app/:  sh tests/laufzeit.sh      Voraussetzung: nur Docker.
set -eu

LAUF="$(od -An -N8 -tx1 /dev/urandom | tr -d ' \n')"
LABEL="kaffee.laufzeittest=$LAUF"
NETZ="kaffee-laufzeit-$LAUF"
DB="kaffee-laufzeit-db-$LAUF"
PASSWORT="nur-fuer-tests"
SCHLECHT=0

# Entfernt nur Container und Netz mit der Kennung dieses Laufs.
aufraeumen() {
    trap - EXIT INT TERM
    docker ps -aq --filter "label=$LABEL" | xargs docker rm -f -v >/dev/null 2>&1 || true
    docker network rm "$NETZ" >/dev/null 2>&1 || true
}
trap aufraeumen EXIT
trap 'aufraeumen; exit 130' INT TERM

ok() { echo "  ok      $1"; }
schlecht() { echo "  FEHLER  $1"; SCHLECHT=1; }
# pruefe <Beschreibung> <erwartet> <tatsächlich>
pruefe() { if [ "$2" = "$3" ]; then ok "$1"; else schlecht "$1 (erwartet: $2, war: $3)"; fi; }

BILD="$(docker build -q --target laufzeit .)"
docker network create --label "$LABEL" "$NETZ" >/dev/null
docker run -d --name "$DB" --label "$LABEL" --network "$NETZ" \
    -e POSTGRES_USER=kaffee -e POSTGRES_PASSWORD="$PASSWORT" -e POSTGRES_DB=kaffee postgres:18 >/dev/null
HASH="$(printf '%s' "$PASSWORT" | docker run --rm -i --entrypoint php "$BILD" -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_BCRYPT, ["cost" => 4]);')"

# app <Docker-Optionen und Image-Argumente>: dieselben Schranken wie im Pod.
app() {
    docker run --label "$LABEL" --network "$NETZ" --read-only --tmpfs /tmp:mode=1777 --cap-drop ALL \
        --security-opt no-new-privileges -e APP_SECRET=nur-fuer-tests -e DEFAULT_URI=http://localhost \
        -e DATABASE_URL="postgresql://kaffee:$PASSWORT@$DB:5432/kaffee?serverVersion=18&charset=utf8" \
        -e KAFFEE_PASSWORT_HASH="$HASH" "$@"
}
konsole() { app --rm --entrypoint php "$BILD" bin/console "$@"; }
im() { docker exec "$APP" "$@"; }
status() { im curl -s -o /dev/null -m 10 -w '%{http_code}' "$@" || true; }

warte_auf() { # <Beschreibung> <Befehl ...>
    was=$1; shift; i=0
    until "$@" >/dev/null 2>&1; do
        i=$((i + 1))
        [ "$i" -lt 60 ] || { echo "Abbruch: $was nicht bereit." >&2; docker logs "${APP:-$DB}" >&2 || true; exit 1; }
        sleep 0.5
    done
}

warte_auf Datenbank docker exec "$DB" pg_isready -h 127.0.0.1 -U kaffee -d kaffee

echo "S9  Migration und Startdaten"
konsole doctrine:migrations:migrate --no-interaction --allow-no-migration >/dev/null && ok "Migration läuft im Laufzeit-Image" || schlecht "Migration scheitert"
# Argo CD startet den Job bei jedem Sync neu, auch wenn das Schema schon steht.
konsole doctrine:migrations:migrate --no-interaction --allow-no-migration >/dev/null 2>&1 && ok "zweite Migration gelingt" || schlecht "zweite Migration scheitert"
konsole kaffee:startdaten >/dev/null 2>&1 & ERSTER=$!
konsole kaffee:startdaten >/dev/null 2>&1 & ZWEITER=$!
GELUNGEN=0
wait "$ERSTER" && GELUNGEN=$((GELUNGEN + 1)) || true
wait "$ZWEITER" && GELUNGEN=$((GELUNGEN + 1)) || true
[ "$GELUNGEN" -ge 1 ] && ok "von zwei gleichzeitigen Läufen gelingt mindestens einer ($GELUNGEN)" || schlecht "kein Lauf gelungen"
konsole kaffee:startdaten >/dev/null && ok "Wiederholung gelingt" || schlecht "Wiederholung scheitert"
pruefe "genau zwei Maschinen" 2 "$(docker exec "$DB" psql -h 127.0.0.1 -U kaffee -d kaffee -Atc 'SELECT count(*) FROM maschine')"

APP="$(app -d "$BILD")"
warte_auf App im curl -fsS -m 2 http://127.0.0.1:8080/lebt

echo "S1  nicht root, Seite mit CSS und JavaScript"
pruefe "kein Prozess als root" 0 "$(im sh -c 'cat /proc/[0-9]*/status 2>/dev/null | grep "^Uid:" | grep -cw 0 || true')"
SEITE="$(im curl -s http://127.0.0.1:8080/anmelden)"
CSS="$(printf '%s' "$SEITE" | grep -o '/assets/[^"]*\.css' | head -1)"
JS="$(printf '%s' "$SEITE" | grep -o '/assets/[^"]*\.js' | head -1)"
pruefe "Anmeldeseite" 200 "$(status http://127.0.0.1:8080/anmelden)"
pruefe "CSS ${CSS:-fehlt}" 200 "$(status "http://127.0.0.1:8080${CSS:-/assets/fehlt.css}")"
pruefe "JavaScript ${JS:-fehlt}" 200 "$(status "http://127.0.0.1:8080${JS:-/assets/fehlt.js}")"
pruefe "Gesundheit" 200 "$(status http://127.0.0.1:8080/gesundheit)"
pruefe "fehlende Datei unter /assets" 404 "$(status http://127.0.0.1:8080/assets/fehlt.css)"

echo "S4  nichts Überflüssiges im Image"
for pfad in tests vendor/phpunit /usr/local/bin/composer .env var/tailwind; do
    if im test -e "$pfad"; then schlecht "$pfad liegt im Image"; else ok "$pfad fehlt"; fi
done
pruefe "keine Zugangsdaten in den Image-Variablen" 0 \
    "$(docker image inspect -f '{{json .Config.Env}}' "$BILD" | grep -cE 'APP_SECRET|DATABASE_URL|PASSWORT' || true)"

echo "S6  Anmeldebremse trotz gefälschter Absender"
versuch() { # <laufende Nummer> <Passwort>
    im curl -s -L -c "/tmp/c$1" -b "/tmp/c$1" -H "X-Forwarded-For: 203.0.113.$1" -H 'Origin: http://127.0.0.1:8080' \
        --data-urlencode _username=barista --data-urlencode "_password=$2" --data-urlencode _csrf_token=csrf-token \
        http://127.0.0.1:8080/anmelden
}
versuch 1 "$PASSWORT" | grep -q 'Abmelden' && ok "richtiges Passwort meldet an" || schlecht "richtiges Passwort meldet nicht an"
for n in 2 3 4 5 6; do versuch "$n" falsch >/dev/null; done
versuch 7 "$PASSWORT" | grep -q 'Zu viele Anmeldeversuche' && ok "nach 5 Fehlversuchen gesperrt" || schlecht "Bremse greift nicht"

echo "S5  Datenbank hängt"
docker pause "$DB" >/dev/null
ANTWORT="$(im curl -s -o /dev/null -m 10 -w '%{http_code} %{time_total}' http://127.0.0.1:8080/gesundheit || true)"
pruefe "/gesundheit meldet 503" 503 "${ANTWORT% *}"
[ "$(echo "${ANTWORT#* }" | cut -d. -f1)" -lt 4 ] && ok "nach ${ANTWORT#* } s" || schlecht "erst nach ${ANTWORT#* } s"
pruefe "/lebt antwortet weiter" 200 "$(status http://127.0.0.1:8080/lebt)"
docker unpause "$DB" >/dev/null
# Schlimmster Fall: Alle PHP-Prozesse der App hängen. STOP hält sie an, CONT lässt sie weiterlaufen.
im pkill -STOP -f 'pool www *$'
pruefe "/lebt antwortet, wenn alle PHP-Prozesse hängen" 200 "$(status http://127.0.0.1:8080/lebt)"
pruefe "die App selbst antwortet dabei nicht" 000 "$(status -m 3 http://127.0.0.1:8080/anmelden)"
im pkill -CONT -f 'pool www *$'

echo "S3  SIGTERM"
START="$(date +%s)"
docker stop -t 20 "$APP" >/dev/null
DAUER=$(($(date +%s) - START))
[ "$DAUER" -le 10 ] && ok "beendet nach $DAUER s" || schlecht "erst nach $DAUER s"
pruefe "Exit-Code nach SIGTERM" 0 "$(docker inspect -f '{{.State.ExitCode}}' "$APP")"

echo "S2  stirbt ein Prozess, stirbt der Container"
for opfer in nginx php-fpm; do
    APP="$(app -d "$BILD")"
    warte_auf App im curl -fsS -m 2 http://127.0.0.1:8080/lebt
    # Der älteste Prozess dieses Namens ist der Hauptprozess.
    im sh -c "kill -9 \$(pgrep -o $opfer)"
    i=0
    while [ "$(docker inspect -f '{{.State.Running}}' "$APP")" = true ] && [ "$i" -lt 20 ]; do i=$((i + 1)); sleep 0.5; done
    CODE="$(docker inspect -f '{{.State.Running}} {{.State.ExitCode}}' "$APP")"
    case "$CODE" in true*|"false 0") schlecht "$opfer tot: $CODE" ;; *) ok "$opfer tot: Exit-Code ${CODE#* }" ;; esac
done

[ "$SCHLECHT" -eq 0 ] || { echo "Es gab Fehler."; exit 1; }
echo "Alles in Ordnung."
