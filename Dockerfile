# Development runtime. The Lyceum Compose stack mounts the application source.
FROM node:24-bookworm AS node
FROM composer:2 AS composer
FROM php:8.4-fpm-bookworm

ENV COMPOSER_HOME=/tmp/composer \
    NPM_CONFIG_CACHE=/tmp/npm-cache

RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates git gosu supervisor unzip \
    && docker-php-ext-install -j"$(nproc)" opcache pcntl pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /var/www/html
EXPOSE 9000
