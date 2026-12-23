# syntax=docker/dockerfile:1.7
#
# One image definition, three targets:
#   base  PHP-FPM with the extensions the store needs
#   dev   base + Composer, Node, PCOV for coverage; runs as the host user
#   prod  base + built assets and production dependencies, no dev tools

ARG PHP_VERSION=8.5
ARG NODE_VERSION=24

FROM node:${NODE_VERSION}-bookworm-slim AS node

# ---------------------------------------------------------------- base
FROM php:${PHP_VERSION}-fpm-bookworm AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions \
        bcmath \
        exif \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_pgsql \
        pgsql \
        redis \
        zip \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client unzip git \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-store.ini

WORKDIR /var/www/html

# ---------------------------------------------------------------- dev
FROM base AS dev

ARG UID=1000
ARG GID=1000

RUN install-php-extensions pcov

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

COPY docker/php/php.dev.ini /usr/local/etc/php/conf.d/zz-store-dev.ini

# Run as the host user so files written to the bind mount stay editable.
RUN groupadd --force --gid ${GID} store \
    && useradd --uid ${UID} --gid ${GID} --create-home --shell /bin/bash store \
    && sed -i 's/^user = www-data/user = store/; s/^group = www-data/group = store/' /usr/local/etc/php-fpm.d/www.conf \
    # A new named volume copies this directory's owner, so npm can write to it.
    && mkdir -p /var/www/html/node_modules \
    && chown store:store /var/www/html/node_modules

USER store

# ---------------------------------------------------------------- assets
FROM dev AS assets

USER root
COPY --chown=store:store . /var/www/html
USER store
RUN composer install --no-interaction --prefer-dist --no-progress \
    && npm ci \
    && npm run build

# ---------------------------------------------------------------- prod
FROM base AS prod

COPY docker/php/php.prod.ini /usr/local/etc/php/conf.d/zz-store-prod.ini
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY --chown=www-data:www-data . /var/www/html
COPY --from=assets --chown=www-data:www-data /var/www/html/public/build /var/www/html/public/build

RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader \
    && rm /usr/local/bin/composer

USER www-data
