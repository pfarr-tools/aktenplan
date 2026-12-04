# syntax=docker/dockerfile:1.7

FROM php:8.4-fpm-bookworm AS php-base

ARG UID=1000
ARG GID=1000

ENV COMPOSER_HOME=/tmp/composer \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    XDG_CONFIG_HOME=/tmp/config

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        git \
        libcurl4-openssl-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libxml2-dev \
        libzip-dev \
        util-linux \
        unzip \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        curl \
        dom \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_mysql \
        simplexml \
        xml \
        xmlreader \
        xmlwriter \
        zip \
    && rm -rf /var/lib/apt/lists/*

COPY docker/app/php.ini /usr/local/etc/php/conf.d/zz-aktenplan.ini

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN groupmod -o -g "${GID}" www-data \
    && usermod -o -u "${UID}" -g www-data www-data \
    && mkdir -p /var/www/html /tmp/composer /tmp/composer-cache /tmp/config \
    && chown -R www-data:www-data /var/www/html /tmp/composer /tmp/composer-cache /tmp/config

WORKDIR /var/www/html

FROM php-base AS development

USER www-data
COPY --chmod=755 docker/app/entrypoint.sh /usr/local/bin/aktenplan-app-entrypoint

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-progress
RUN sha256sum composer.lock | cut -d ' ' -f 1 > vendor/.composer-lock.sha256

COPY --chown=www-data:www-data . .
RUN composer dump-autoload --no-interaction --no-scripts \
    && mkdir -p storage/framework/cache/data storage/framework/sessions \
       storage/framework/views storage/logs bootstrap/cache

ENTRYPOINT ["/usr/local/bin/aktenplan-app-entrypoint"]
CMD ["php-fpm", "-F"]

FROM node:22-bookworm-slim AS frontend-builder
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
COPY --from=development /var/www/html/vendor/tightenco/ziggy ./vendor/tightenco/ziggy
RUN npm run build

FROM php-base AS production
USER www-data
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress \
    --no-scripts --optimize-autoloader

COPY --chown=www-data:www-data . .
COPY --from=frontend-builder --chown=www-data:www-data /app/public/build ./public/build
RUN php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache/data storage/framework/sessions \
       storage/framework/views storage/logs bootstrap/cache

CMD ["php-fpm", "-F"]

FROM node:22-bookworm-slim AS node
WORKDIR /app
COPY package*.json ./
RUN apt-get update \
    && apt-get install -y --no-install-recommends util-linux \
    && rm -rf /var/lib/apt/lists/* \
    && npm ci \
    && sha256sum package-lock.json | cut -d ' ' -f 1 > node_modules/.aktenplan-lock.sha256
COPY --chmod=755 docker/vite/entrypoint.sh /usr/local/bin/aktenplan-vite-entrypoint
ENTRYPOINT ["/usr/local/bin/aktenplan-vite-entrypoint"]
