# HealthBook - PHP 8.4 + Apache image (demo / production-like)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader

FROM php:8.4-apache
# OPcache is built into PHP 8.5+ (installing it there fails), so only install it on older versions.
RUN docker-php-ext-install pdo_mysql \
    && if php -r 'exit(PHP_VERSION_ID < 80500 ? 0 : 1);'; then docker-php-ext-install opcache; fi \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod headers
COPY docker/php.ini "$PHP_INI_DIR/conf.d/healthbook.ini"
COPY docker/apache.conf /etc/apache2/conf-available/healthbook.conf
RUN a2enconf healthbook

WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN rm -f inc/config.php \
    && chown -R www-data:www-data storage

EXPOSE 80
