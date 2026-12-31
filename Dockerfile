# syntax=docker/dockerfile:1

# Versions épinglées : voir docs/adr/ADR-006-version-php.md
FROM composer:2.11.4 AS composer-bin

# Exécution : FrankenPHP, extensions PHP et utilisateur non-root. Ni git, ni unzip, ni composer.
FROM dunglas/frankenphp:1.14.3-php8.6 AS base

RUN install-php-extensions intl mbstring opcache pdo_pgsql zip

# Correctifs de sécurité des paquets Debian de l'image de base (par exemple linux-libc-dev, signalé par Trivy) :
# sans eux, le scan HIGH/CRITICAL de la CI échoue dès qu'un correctif amont paraît avant une nouvelle image FrankenPHP.
# hadolint ignore=DL3005
RUN apt-get update \
    && apt-get upgrade -y --no-install-recommends \
    && rm -rf /var/lib/apt/lists/*

# Utilisateur non-root ; Caddy écrit dans /data et /config.
RUN useradd --create-home --uid 10001 --shell /usr/sbin/nologin app \
    && mkdir -p /app /data/caddy /config/caddy \
    && chown -R app:app /app /data /config
WORKDIR /app
USER 10001

# Construction : outils nécessaires à composer (git, unzip), absents de l'image de production.
FROM base AS outils
USER 0
# hadolint ignore=DL3008
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
USER 10001

# Développement et tests. pcov (couverture) n'est pas publié pour PHP 8.6 : compilation depuis
# un commit épinglé du dépôt amont (à remplacer par install-php-extensions dès sa sortie).
FROM outils AS dev
USER 0
# hadolint ignore=DL3003,DL3008
RUN git clone --quiet https://github.com/krakjoe/pcov.git /tmp/pcov \
    && cd /tmp/pcov \
    && git checkout --quiet 3795c08561d69ca7f55f693492de59a65a6a182d \
    && phpize >/dev/null && ./configure >/dev/null && make -j"$(nproc)" >/dev/null && make install >/dev/null \
    && docker-php-ext-enable pcov \
    && rm -r /tmp/pcov
USER 10001
ENV APP_ENV=dev
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

FROM outils AS vendor
COPY --chown=app:app composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

# Compilation de l'application : autoload optimisé, cache et assets (une étape par RUN, mises en cache séparément).
FROM outils AS compilation
ENV APP_ENV=prod \
    APP_DEBUG=0
COPY --from=vendor --chown=app:app /app/vendor ./vendor
COPY --chown=app:app . .
RUN composer dump-autoload --classmap-authoritative --no-dev
# hadolint ignore=DL3059
RUN APP_SECRET=build php bin/console cache:warmup --env=prod
# hadolint ignore=DL3059
RUN php bin/console importmap:install --env=prod \
    && php bin/console asset-map:compile --env=prod

# Image de production : ni dev, ni outils ; fichier .env sans secret réel.
FROM base AS prod
ENV APP_ENV=prod \
    APP_DEBUG=0 \
    SERVER_NAME=:8080
COPY --from=compilation --chown=app:app /app /app
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD ["php", "-r", "exit(@file_get_contents('http://localhost:8080/sante') === false ? 1 : 0);"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
