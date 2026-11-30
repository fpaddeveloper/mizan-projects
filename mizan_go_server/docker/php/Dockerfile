# PHP 8.5.13 (minimal 8.5.12: patch untuk PHP2Shell, CVE-2026-109618 / CVE-2026-109619). Jangan turunkan versi.
# Sama dengan versi PHP di image FrankenPHP produksi (docker/prod/Dockerfile).
FROM php:8.5.13-fpm-alpine

RUN apk add --no-cache icu-libs libzip libpng libjpeg-turbo libwebp freetype libpq git unzip \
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

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-mizan.ini
COPY fpm-pool.conf /usr/local/etc/php-fpm.d/zz-mizan.conf

WORKDIR /var/www/html
