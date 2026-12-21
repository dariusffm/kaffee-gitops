# Stage "basis": PHP 8.5 mit pdo_pgsql, Grundlage für Test (hier) und Laufzeit-Image (Schritt 4).
FROM php:8.5-fpm-alpine AS basis

RUN apk add --no-cache libpq \
    && apk add --no-cache --virtual .build-deps postgresql-dev \
    && docker-php-ext-install pdo_pgsql \
    && apk del .build-deps

WORKDIR /app

# Stage "test": der Quelltext wird beim Lauf eingehängt (siehe tests/integrationstests.sh).
# Composer steckt im Image, damit auf dem Rechner nur Docker nötig ist.
FROM basis AS test

COPY --from=composer:2.11.4 /usr/bin/composer /usr/local/bin/composer

CMD ["vendor/bin/phpunit"]
