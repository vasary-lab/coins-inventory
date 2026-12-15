# Build from the project root: docker build -f .docker/Dockerfile --target production .
ARG PHP_VERSION=8.5.13
ARG FRANKENPHP_VERSION=1.14.1
ARG COMPOSER_VERSION=2.11.3
ARG XDEBUG_VERSION=3.5.3

FROM composer:${COMPOSER_VERSION} AS composer-bin
FROM ghcr.io/mlocati/php-extension-installer:2.12.1 AS extension-installer

FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION}-alpine AS php-base
COPY --from=extension-installer /usr/bin/install-php-extensions /usr/local/bin/
WORKDIR /app
ENV FRANKENPHP_LISTEN=:80 \
    SERVER_NAME=:80 \
    CADDY_GLOBAL_OPTIONS="auto_https off"

RUN apk add --no-cache icu-libs libstdc++ \
    && install-php-extensions bcmath intl \
    && rm -rf /tmp/* /var/cache/apk/*

COPY .docker/php/app.ini /usr/local/etc/php/conf.d/10-app.ini

FROM php-base AS development
ARG XDEBUG_VERSION
ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_HOME=/tmp/composer
RUN install-php-extensions mbstring xdebug-${XDEBUG_VERSION}
COPY .docker/php/xdebug.ini /usr/local/etc/php/conf.d/20-xdebug.ini
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini" \
    && mkdir -p /data/caddy /config/caddy \
    && chmod -R a+rwX /data /config
COPY .docker/php/app.development.ini /usr/local/etc/php/conf.d/20-app.development.ini
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

FROM php-base AS vendor
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
    --no-interaction --no-progress

FROM vendor AS app-build
ENV APP_ENV=prod APP_DEBUG=0
COPY bin ./bin
COPY config ./config
COPY public ./public
COPY src ./src
COPY templates ./templates
COPY translations ./translations
COPY assets ./assets
# Assets are compiled here: Tailwind first (it downloads its standalone binary), then the importmap packages,
# then AssetMapper writes the versioned files to public/assets. The Tailwind binary and its output are not
# needed at runtime once public/assets exists, so they are removed from the image.
RUN touch .env \
    && composer dump-autoload --no-dev --classmap-authoritative \
    && export APP_SECRET=build DB_HOST=localhost DB_PORT=6379 DB_PASSWORD=build DB_USER=build \
    && php bin/console cache:warmup --env=prod \
    && php bin/console tailwind:build --minify \
    && php bin/console importmap:install \
    && php bin/console asset-map:compile \
    && rm -rf var/tailwind

FROM php-base AS production
ENV APP_ENV=prod APP_DEBUG=0
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && addgroup -S -g 10001 app \
    && adduser -S -D -H -u 10001 -G app app \
    && mkdir -p /app/var /data/caddy /config/caddy \
    && chown -R app:app /app/var /data /config
COPY .docker/php/app.production.ini /usr/local/etc/php/conf.d/20-app.production.ini
COPY --from=app-build /app /app
RUN chown -R app:app /app/var
USER app
HEALTHCHECK --interval=30s --timeout=3s --start-period=10s --retries=3 \
    CMD php -r '$s=@file_get_contents("http://127.0.0.1/api/maintenance/health"); exit($s === false ? 1 : 0);'
