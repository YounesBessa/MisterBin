# Production-style image of the MisterBin API (PHP 8.4 + Apache). Used by ../compose.demo.yaml.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs

FROM php:8.4-apache
# OPcache is built into PHP 8.5+ (installing it there fails), so only install it on older versions.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev \
 && docker-php-ext-install intl pdo_mysql \
 && if php -r 'exit(PHP_VERSION_ID < 80500 ? 0 : 1);'; then docker-php-ext-install opcache; fi \
 && rm -rf /var/lib/apt/lists/*
COPY docker/php.ini /usr/local/etc/php/conf.d/misterbin.ini
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/misterbin-entrypoint
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app
ENV APP_ENV=prod APP_DEBUG=0
COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN composer dump-autoload --classmap-authoritative --no-dev \
 && composer dump-env prod \
 && php bin/console assets:install public --no-interaction \
 && php bin/console cache:warmup \
 && chown -R www-data:www-data var \
 && chmod +x /usr/local/bin/misterbin-entrypoint

ENTRYPOINT ["misterbin-entrypoint"]
CMD ["apache2-foreground"]
