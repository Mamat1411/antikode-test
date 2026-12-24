# syntax=docker/dockerfile:1

# Development image. Source code is bind-mounted, not copied into the image.
# It carries PHP and Node because the Wayfinder Vite plugin runs artisan.
FROM php:8.5-fpm-trixie

RUN apt-get update \
    && apt-get install -y --no-install-recommends git libpq-dev unzip \
    && docker-php-ext-install pdo_pgsql pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY --from=node:24-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && npm install --global --prefix /usr/local pnpm@12.30.1

# Match the host user so files written into the bind mount keep its ownership.
ARG UID=1000
ARG GID=1000
RUN groupmod --non-unique --gid "$GID" www-data \
    && usermod --non-unique --uid "$UID" www-data \
    && mkdir -p /app/node_modules \
    && chown -R www-data:www-data /app

ENV HOME=/tmp
# Keeps the pnpm store inside the node_modules volume, out of the source tree.
ENV pnpm_config_store_dir=/app/node_modules/.pnpm-store

WORKDIR /app

USER www-data
