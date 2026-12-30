FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

# Temporary upstream security backports until Alpine ships a fixed libexpat.
FROM alpine:3.25 AS expat
RUN apk add --no-cache bash build-base cmake git patch
WORKDIR /src
ADD --checksum=sha256:4b85df712560046e50a272887c0d558ad0c58528dd49fd40cae3630993d4e813 https://codeload.github.com/libexpat/libexpat/tar.gz/refs/tags/R_2_11_0 /src/release.tar.gz
ADD --checksum=sha256:d6d8de93a4a3796eb45f7485e3782060fbd50678ca845d084c36d206c6792319 https://github.com/libexpat/libexpat/commit/ae1ada35c87169f48202ac37b007c27c92cc5a61.diff /src/137992.diff
ADD --checksum=sha256:40b43f4f7eab6f627d0d968fa11a46c845c8a170bdb1227c8694f1c980530df1 https://github.com/libexpat/libexpat/commit/d6febd894fd9e1df62af203d16bd478f7e7e50b4.diff /src/141595.diff
ADD --checksum=sha256:fb5eda8ffb053fded2bb1fb5e78d22aad9207665e46cf4a1161d01da42119751 https://github.com/libexpat/libexpat/commit/c878885fe8fbee8b63ab2d7068be70c83cd7f1b4.diff /src/141596.diff
RUN tar -xzf release.tar.gz --strip-components=1 \
    && git apply 137992.diff && git apply 141595.diff \
    && git apply --include='expat/lib/*' 141596.diff \
    && sed -n '/^diff --git a\/expat\/tests\//,$p' 141596.diff \
        | sed '/^   tcase_add_test(tc_misc, test_misc_xml_declaration_handler_suspension);/d;s/@@ -1582,4 +1667,6/@@ -1582,3 +1667,5/' \
        | patch -p1 --batch --fuzz=0 \
    && grep -q 'tcase_add_test(tc_misc, test_misc_cdata_entity_suspend_wellformed)' expat/tests/misc_tests.c \
    && grep -q 'tcase_add_test(tc_misc, test_misc_cdata_entity_suspend_malformed)' expat/tests/misc_tests.c \
    && cmake -S expat -B build -DCMAKE_BUILD_TYPE=Release -DEXPAT_BUILD_DOCS=OFF -DEXPAT_BUILD_EXAMPLES=OFF -DEXPAT_BUILD_TOOLS=OFF -DEXPAT_BUILD_TESTS=ON \
    && cmake --build build -j2 \
    && ctest --test-dir build --no-tests=error --output-on-failure \
    && cp -L build/libexpat.so /patched-expat.so

FROM alpine:3.25
RUN apk upgrade --no-cache && apk add --no-cache \
        apache2 ca-certificates icu-data-full \
        php84 php84-apache2 php84-bcmath php84-ctype php84-curl php84-dom php84-fileinfo \
        php84-iconv php84-intl php84-mbstring php84-opcache php84-openssl php84-pdo_pgsql \
        php84-pgsql php84-phar php84-session php84-simplexml php84-sodium php84-tokenizer php84-xml \
        php84-xmlreader php84-xmlwriter php84-zip \
    && ln -sf /usr/bin/php84 /usr/local/bin/php \
    && mkdir -p /run/apache2 /var/www/html/public \
    && printf '%s\n' 'expose_php=Off' 'display_errors=Off' 'log_errors=On' 'error_log=/dev/stderr' > /etc/php84/conf.d/99-lakbay.ini

# Fail closed on ABI or package changes. Re-evaluate the backports when this guard trips.
RUN apk info -e 'libexpat=2.11.0-r0' && test "$(readlink /usr/lib/libexpat.so.1)" = libexpat.so.1.14.0
COPY --from=expat /patched-expat.so /usr/lib/libexpat.so.1.14.0

RUN cat > /etc/apache2/httpd.conf <<'APACHE'
ServerRoot /var/www
ServerName localhost
Listen 10000
ServerTokens Prod
ServerSignature Off
TraceEnable Off
PidFile /run/apache2/httpd.pid
LoadModule mpm_prefork_module modules/mod_mpm_prefork.so
LoadModule unixd_module modules/mod_unixd.so
LoadModule authn_core_module modules/mod_authn_core.so
LoadModule authn_file_module modules/mod_authn_file.so
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_user_module modules/mod_authz_user.so
LoadModule auth_basic_module modules/mod_auth_basic.so
LoadModule log_config_module modules/mod_log_config.so
LoadModule headers_module modules/mod_headers.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule alias_module modules/mod_alias.so
LoadModule dir_module modules/mod_dir.so
LoadModule mime_module modules/mod_mime.so
LoadModule php_module modules/mod_php84.so
User apache
Group apache
TypesConfig /etc/apache2/mime.types
DirectoryIndex index.php
DocumentRoot /var/www/html/public
<Directory />
    AllowOverride None
    Require all denied
</Directory>
<Directory /var/www/html/public>
    Options FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
<FilesMatch "^\.ht">
    Require all denied
</FilesMatch>
<Files "index.php">
    SetHandler application/x-httpd-php
</Files>
LogFormat "%t %m %>s %D" lakbay
CustomLog /dev/stdout lakbay
ErrorLog /dev/stderr
APACHE

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
        storage/logs storage/app/private bootstrap/cache research/exports \
    && composer install --no-dev --optimize-autoloader --no-interaction --no-scripts \
    && php artisan package:discover --ansi \
    && composer check-platform-reqs --no-dev \
    && chown -R apache:apache storage bootstrap/cache research/exports \
    && test -s public/build/manifest.json && test -s public/.htaccess \
    && test -s public/fonts/fonts.css && test -s public/fonts/Newsreader.ttf && test -s public/fonts/PlusJakartaSans.ttf \
    && test -s public/fonts/newsreader-OFL.txt && test -s public/fonts/plusjakartasans-OFL.txt \
    && test -s public/leaflet/leaflet.js && test -s public/leaflet/leaflet.css && test -s public/leaflet/LICENSE \
    && test -s public/notification-worker.js && test ! -e database/seeders/DemoCatalogSeeder.php

ENV PORT=10000 PGSSLROOTCERT=/etc/ssl/certs/ca-certificates.crt
EXPOSE 10000

# Docker releases are restricted until a separate public launch review.
RUN cat >> /etc/apache2/httpd.conf <<'APACHE'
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
    && printf 'AliasMatch "^/_health$" "/var/www/health/status"\n' >> /etc/apache2/httpd.conf \
    && httpd -t
RUN cat > /usr/local/bin/lakbay-start <<'SH'
#!/bin/sh
set -eu
# libpq checks HOME for optional client certificates after Apache drops privileges.
export HOME=/var/www
# Compare package versions and the backported library across independent builds.
printf 'Runtime packages %s, Expat %s\n' "$(apk --no-network --repositories-file /dev/null info -v | LC_ALL=C sort | sha256sum | cut -d' ' -f1)" "$(sha256sum /usr/lib/libexpat.so.1 | cut -d' ' -f1)"
test "${APP_ENV:-}" = production
test "${APP_DEBUG:-false}" = false
test -n "${APP_KEY:-}"
# Render mounts secrets for the startup user. Apache drops privileges before PHP runs.
if [ -s /etc/secrets/firebase-fcm.json ]; then
    export FCM_CREDENTIALS=/run/lakbay-fcm.json
    (umask 077; cp /etc/secrets/firebase-fcm.json "$FCM_CREDENTIALS")
    chown root:apache "$FCM_CREDENTIALS"
    chmod 0440 "$FCM_CREDENTIALS"
    echo 'FCM sender file staged for Apache'
else
    echo 'FCM sender file missing; foreground alerts only'
fi
# The original service remains available to visitors with device-local trips.
case "${LAKBAY_ACCESS:-restricted}:${APP_URL:-}" in
browse:https://lakbaylink-staging-c21.onrender.com|public:https://lakbaylink-staging-c21.onrender.com)
    export APP_URL=https://lakbaylink.ddnsfree.com
    ;;
esac
case "${LAKBAY_ACCESS:-restricted}" in
browse)
    case "${APP_URL:-}" in https://*) ;; *) exit 1 ;; esac
    unset STAGING_PASSWORD
    export SESSION_COOKIE=lakbay_browse_session SESSION_SECURE_COOKIE=true
    exec httpd -DFOREGROUND -DLAKBAY_PUBLIC
    ;;
public)
    test -z "${STAGING_PASSWORD:-}"
    case "${APP_URL:-}" in https://*) ;; *) exit 1 ;; esac
    exec httpd -DFOREGROUND -DLAKBAY_PUBLIC
    ;;
restricted) ;;
*) exit 1 ;;
esac
test "${#STAGING_PASSWORD}" -ge 24
umask 027
php -r '$p = getenv("STAGING_PASSWORD"); if (strlen($p)>72 || preg_match("/[[:cntrl:]]/", $p)) exit(1); echo "review:", password_hash($p, PASSWORD_BCRYPT), PHP_EOL;' > /run/lakbay-users
chown root:apache /run/lakbay-users
chmod 640 /run/lakbay-users
unset STAGING_PASSWORD
umask 022
exec httpd -DFOREGROUND
SH
RUN sed -i 's/\r$//' /usr/local/bin/lakbay-start
CMD ["sh", "/usr/local/bin/lakbay-start"]
