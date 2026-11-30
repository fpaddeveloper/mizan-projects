# Image production: kode ikut di dalam image (tanpa bind mount), dibangun dari root repo.
# Target "app" untuk PHP (app, reverb, queue, scheduler), target "web" untuk Caddy.
# app berjalan dengan Laravel Octane di FrankenPHP (port 8000): aplikasi tetap di memori antar request.

FROM composer:2 AS composer

# PHP 8.5.13 (minimal 8.5.12: patch untuk PHP2Shell, CVE-2026-109618 / CVE-2026-109619). Jangan turunkan versi.
FROM dunglas/frankenphp:1.14.0-php8.5.13-alpine AS php
RUN apk add --no-cache icu-libs libzip libpng libjpeg-turbo libwebp freetype libpq \
 && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libzip-dev libpng-dev \
      libjpeg-turbo-dev libwebp-dev freetype-dev postgresql-dev linux-headers \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl zip gd bcmath pcntl exif \
 && apk del .build-deps
# phpredis untuk cache dan queue di Redis (langkah sendiri supaya layer ekstensi di atas tetap ter-cache)
RUN apk add --no-cache --virtual .redis-deps $PHPIZE_DEPS \
 && pecl install redis-6.3.0 \
 && docker-php-ext-enable redis \
 && rm -rf /tmp/pear \
 && apk del .redis-deps
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-mizan.ini
COPY docker/prod/php-prod.ini /usr/local/etc/php/conf.d/zz-mizan-prod.ini
WORKDIR /var/www/html

FROM php AS vendor
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY src/composer.json src/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Tailwind juga membaca view pagination dari vendor
FROM node:24-alpine AS assets
WORKDIR /var/www/html
COPY src/package.json src/package-lock.json src/.npmrc ./
RUN npm ci
COPY src/ ./
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

FROM php AS app
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY --from=vendor /var/www/html/vendor ./vendor
COPY src/ ./
COPY --from=assets /var/www/html/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
 && php artisan package:discover --ansi \
 && rm -f public/hot public/storage \
 && ln -s /var/www/html/storage/app/public public/storage \
 && mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
 && chown -R www-data:www-data storage bootstrap/cache /data /config \
 && rm /usr/bin/composer
# Health check bawaan FrankenPHP (admin :2019) hanya lolos di container app; app memakai /up dari compose
HEALTHCHECK NONE
USER www-data

FROM caddy:2.10.2-alpine AS web
COPY docker/prod/Caddyfile /etc/caddy/Caddyfile
COPY --from=app /var/www/html/public /var/www/html/public
