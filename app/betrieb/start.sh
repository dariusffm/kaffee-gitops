#!/bin/bash
# Startet PHP-FPM und nginx in einem Container. tini (PID 1) reicht Signale hierher weiter.
# bash statt sh: "wait -n" kehrt in der ash von Alpine erst zurück, wenn ALLE Kinder fertig sind.
# Dann liefe der Container mit totem PHP-FPM weiter und nginx antwortete nur noch 502.
set -u

php-fpm --nodaemonize & fpm=$!
# -e: sonst sucht nginx vor dem Lesen der Konfiguration sein festes, nicht schreibbares Logverzeichnis.
nginx -e /dev/stderr & nginx=$!

# Sauber herunterfahren: Beide beantworten bei QUIT erst die laufenden Anfragen.
trap 'kill -QUIT "$nginx" "$fpm" 2>/dev/null; wait; exit 0' TERM INT

wait -n
echo "nginx oder PHP-FPM ist beendet, der Container hört auf." >&2
kill -TERM "$nginx" "$fpm" 2>/dev/null
wait
exit 1
