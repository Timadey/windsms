# One image, used by the web, worker and scheduler services in docker-compose.yml.
FROM serversideup/php:8.4-fpm-nginx-v5.2.9 AS base
ENV PHP_OPCACHE_ENABLE=1 \
    HEALTHCHECK_PATH=/up \
    SHOW_WELCOME_MESSAGE=false

# Building the pages needs both Node and PHP, because Wayfinder reads the Laravel routes.
FROM base AS build
USER root
COPY --from=node:22-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
WORKDIR /build

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && VITE_APP_NAME=WindSMS npm run build \
    && rm -rf node_modules

FROM base
COPY --from=build --chown=www-data:www-data /build /var/www/html
