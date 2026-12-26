FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM php:8.4-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates libpq-dev libicu-dev libzip-dev unzip \
    && docker-php-ext-install -j2 pdo_pgsql pgsql intl zip opcache \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && sed -i 's/^Listen 80$/Listen 10000/' /etc/apache2/ports.conf \
    && printf '%s\n' '<VirtualHost *:10000>' 'DocumentRoot /var/www/html/public' \
        'LogFormat "%t %m %>s %D" lakbay' 'CustomLog /proc/self/fd/1 lakbay' \
        'ErrorLog /proc/self/fd/2' '</VirtualHost>' > /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' '<Directory /var/www/html/public>' 'Options -Indexes' 'AllowOverride All' '</Directory>' > /etc/apache2/conf-enabled/lakbaylink.conf \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && apache2ctl configtest

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
        storage/logs storage/app/private bootstrap/cache research/exports \
    && composer install --no-dev --optimize-autoloader --no-interaction --no-scripts \
    && php artisan package:discover --ansi \
    && composer check-platform-reqs --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache research/exports \
    && test -s public/build/manifest.json && test -s public/.htaccess

ENV PORT=10000 PGSSLROOTCERT=/etc/ssl/certs/ca-certificates.crt
EXPOSE 10000
CMD ["apache2-foreground"]
