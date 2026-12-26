FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM php:8.4-apache-trixie
RUN apt-get update && apt-get upgrade -y --no-install-recommends && apt-get install -y --no-install-recommends \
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

# Docker releases are restricted until a separate public launch review.
RUN a2enmod headers && cat > /etc/apache2/conf-enabled/staging.conf <<'APACHE'
<IfDefine !LAKBAY_PUBLIC>
<Location "/">
    AuthType Basic
    AuthName "LakbayLink staging"
    AuthUserFile /run/lakbay-users
    Require valid-user
    Header always set X-Robots-Tag "noindex, nofollow"
</Location>
</IfDefine>
<Files "index.php">
    RequestHeader unset Authorization
</Files>
<LocationMatch "^/_health$">
    Require all granted
    Header always set X-Robots-Tag "noindex, nofollow"
</LocationMatch>
APACHE
RUN mkdir -p /var/www/health && printf 'ok\n' > /var/www/health/status \
    && printf 'AliasMatch "^/_health$" "/var/www/health/status"\n' >> /etc/apache2/conf-enabled/staging.conf \
    && apache2ctl configtest
RUN cat > /usr/local/bin/lakbay-start <<'SH'
#!/bin/sh
set -eu
test "${APP_ENV:-}" = production
test "${APP_DEBUG:-false}" = false
test -n "${APP_KEY:-}"
case "${LAKBAY_ACCESS:-restricted}" in
public)
    test -z "${STAGING_PASSWORD:-}"
    case "${APP_URL:-}" in https://*) ;; *) exit 1 ;; esac
    exec apache2-foreground -DLAKBAY_PUBLIC
    ;;
restricted) ;;
*) exit 1 ;;
esac
test "${#STAGING_PASSWORD}" -ge 24
umask 027
php -r '$p = getenv("STAGING_PASSWORD"); if (strlen($p)>72 || preg_match("/[[:cntrl:]]/", $p)) exit(1); echo "review:", password_hash($p, PASSWORD_BCRYPT), PHP_EOL;' > /run/lakbay-users
chown root:www-data /run/lakbay-users
chmod 640 /run/lakbay-users
unset STAGING_PASSWORD
umask 022
exec apache2-foreground
SH
RUN sed -i 's/\r$//' /usr/local/bin/lakbay-start
CMD ["sh", "/usr/local/bin/lakbay-start"]
