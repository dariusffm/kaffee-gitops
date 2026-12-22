# Basis-Images sind fest über den Digest; der Tag davor ist nur für Menschen.
# Ausnahme: die apk-Pakete (nginx, tini ...) kommen in der Version, die Alpine gerade ausliefert.

# Stage "basis": PHP 8.5 mit pdo_pgsql, Grundlage für Test und Laufzeit.
FROM php:8.5-fpm-alpine@sha256:5773ad51c021843cfb14c27c52b65ac090eb246ff49e46431379dee1b4cefe9c AS basis

RUN apk add --no-cache libpq \
    && apk add --no-cache --virtual .build-deps postgresql-dev \
    && docker-php-ext-install pdo_pgsql \
    && apk del .build-deps

WORKDIR /app

# Stage "test": der Quelltext wird beim Lauf eingehängt (siehe tests/integrationstests.sh).
# Composer steckt im Image, damit auf dem Rechner nur Docker nötig ist.
FROM basis AS test

COPY --from=composer:2.11.4@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e /usr/bin/composer /usr/local/bin/composer

# Die Tailwind-Binary (musl) braucht libstdc++; sie läuft hier (tests/vorschau.sh) und in der Stage "bau".
RUN apk add --no-cache libstdc++ libgcc

CMD ["vendor/bin/phpunit"]

# Stage "bau": Pakete ohne Dev-Anteil, CSS, JavaScript und der fertige Symfony-Cache.
FROM test AS bau

ENV APP_ENV=prod APP_DEBUG=0 APP_SHARE_DIR=/tmp/kaffee COMPOSER_ALLOW_SUPERUSER=1

# Tailwind vorab mit fester Prüfsumme (aus sha256sums.txt des Releases). Das Bundle findet die Datei dann vor
# und lädt nichts nach. Version wie in config/packages/symfonycasts_tailwind.yaml.
ARG TARGETARCH
ARG TAILWIND_VERSION=v4.1.18
ARG TAILWIND_SHA256_amd64=23ccf6c95db9161e4dbff19b5a2d4bb3be12d40067e2d0463ba794b0d9d1bd66
ARG TAILWIND_SHA256_arm64=d91db14d9fd70292cc4b924e26242499219d998c2e8ee57aaafbd75edb0602f7
RUN if [ "$TARGETARCH" = arm64 ]; then name=arm64 sum="$TAILWIND_SHA256_arm64"; else name=x64 sum="$TAILWIND_SHA256_amd64"; fi \
    && datei="var/tailwind/$TAILWIND_VERSION/tailwindcss-linux-$name-musl" \
    && mkdir -p "$(dirname "$datei")" \
    && curl -fsSL -o "$datei" "https://github.com/tailwindlabs/tailwindcss/releases/download/$TAILWIND_VERSION/tailwindcss-linux-$name-musl" \
    && echo "$sum  $datei" | sha256sum -c - \
    && chmod +x "$datei"

# Erst nur die Paketlisten: Solange sie gleich bleiben, nimmt Docker diesen Schritt aus dem Cache.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress

COPY . .
# Die Werte gelten nur in diesem Schritt. Die echten kommen zur Laufzeit aus dem Kubernetes-Secret.
# betrieb/importmap.sha256 hält fest, welches JavaScript wir ausliefern. Nach einem Update neu erzeugen.
RUN export APP_SECRET=nur-beim-bau DEFAULT_URI=http://localhost KAFFEE_PASSWORT_HASH=nur-beim-bau \
        DATABASE_URL='postgresql://unbenutzt@localhost/unbenutzt?serverVersion=18' \
    && composer dump-autoload --no-dev --classmap-authoritative \
    && php bin/console importmap:install \
    && sha256sum -c betrieb/importmap.sha256 \
    && php bin/console tailwind:build --minify \
    && php bin/console asset-map:compile \
    && php bin/console cache:clear \
    && rm -rf var/tailwind var/log assets/vendor

# Stage "laufzeit": nginx und PHP-FPM in einem Container, ohne root.
FROM basis AS laufzeit

RUN apk add --no-cache bash nginx tini

COPY betrieb/nginx.conf /etc/nginx/nginx.conf
COPY betrieb/nginx-php.conf /etc/nginx/kaffee-php.conf
COPY betrieb/php-fpm.conf /usr/local/etc/php-fpm.d/zzz-kaffee.conf
COPY betrieb/php.ini /usr/local/etc/php/conf.d/kaffee.ini
COPY betrieb/start.sh /usr/local/bin/kaffee-start
# Gehört root und bleibt für die App nur lesbar.
COPY --from=bau /app /app

# Schreibbar ist nur /tmp: Sitzungen, Zähler der Anmeldebremse, Sockets.
ENV APP_ENV=prod APP_DEBUG=0 APP_SHARE_DIR=/tmp/kaffee
# www-data als Nummer, damit Kubernetes "nicht root" prüfen kann.
USER 82:82
EXPOSE 8080
# Das PHP-Image verlangt SIGQUIT zum Stoppen. Das ignoriert bash, der Container liefe bis zum harten Abschuss weiter.
STOPSIGNAL SIGTERM
ENTRYPOINT ["tini", "--", "bash", "/usr/local/bin/kaffee-start"]
