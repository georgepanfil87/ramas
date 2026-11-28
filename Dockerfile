# syntax=docker/dockerfile:1

############################################
# Stage 1: build the Vite assets (Node only lives here)
############################################
FROM node:24-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY vite.config.ts tsconfig.json ./
COPY resources ./resources
COPY public ./public
RUN npm run build

############################################
# Stage 2: production image (PHP-FPM + Nginx)
############################################
FROM serversideup/php:8.6-fpm-nginx AS production

ENV AUTORUN_ENABLED=false \
    PHP_OPCACHE_ENABLE=1 \
    HEALTHCHECK_PATH=/up \
    LOG_CHANNEL=stderr

WORKDIR /var/www/html

# Dependencies first, for layer caching. No dev packages in the image.
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY --chown=www-data:www-data . .
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
RUN composer install --no-dev --optimize-autoloader --prefer-dist --no-interaction --no-progress

USER root
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/ramas-entrypoint
COPY --chmod=755 docker/entrypoint.d/60-ramas-laravel.sh /etc/entrypoint.d/60-ramas-laravel.sh
USER www-data

ENTRYPOINT ["ramas-entrypoint"]
CMD ["/init"]
