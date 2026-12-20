# syntax=docker/dockerfile:1
# Production image for Render (free web service). Nginx + PHP-FPM in one container.

# 1) Composer deps, only so the Vite build can resolve the Filament theme CSS in vendor/.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs

# 2) Front-end assets (Tailwind v4 + Filament theme).
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# 3) Runtime. serversideup/php ships Nginx + FPM tuned for Laravel and runs
#    migrations/caches on boot via its AUTORUN_* env vars (set in render.yaml).
FROM serversideup/php:8.4-fpm-nginx
USER root
RUN install-php-extensions intl gd exif bcmath
USER www-data
WORKDIR /var/www/html

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

# Scripts were skipped above (no app code yet); run discovery and publish Filament's JS/CSS now.
RUN composer dump-autoload --optimize --no-dev \
 && php artisan package:discover --ansi \
 && php artisan filament:assets
