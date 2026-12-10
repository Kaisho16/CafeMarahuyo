# PHP 8.4 + Apache with Microsoft's SQL Server drivers (sqlsrv / pdo_sqlsrv).
# Debian 12 (bookworm) packages of msodbcsql18 exist for amd64 and arm64,
# so this image builds natively on Apple Silicon and Intel Macs.
FROM php:8.4-apache-bookworm

ENV ACCEPT_EULA=Y \
    DEBIAN_FRONTEND=noninteractive

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends ca-certificates curl gnupg $PHPIZE_DEPS; \
    curl -fsSL https://packages.microsoft.com/keys/microsoft.asc | gpg --dearmor -o /usr/share/keyrings/microsoft-prod.gpg; \
    curl -fsSL https://packages.microsoft.com/config/debian/12/prod.list -o /etc/apt/sources.list.d/mssql-release.list; \
    apt-get update; \
    apt-get install -y --no-install-recommends msodbcsql18 unixodbc-dev; \
    pecl install sqlsrv-5.13.3 pdo_sqlsrv-5.13.3; \
    docker-php-ext-enable sqlsrv pdo_sqlsrv opcache; \
    rm -rf /var/lib/apt/lists/* /tmp/pear

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/apache-site.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod headers

WORKDIR /var/www/app
COPY app/ /var/www/app/
RUN chown -R www-data:www-data /var/www/app

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS -o /dev/null http://localhost/login.php || exit 1
