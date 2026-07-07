# Dev image only — php artisan serve, not production (no fpm/nginx/opcache tuning yet).
FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev unzip \
    && docker-php-ext-install pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

EXPOSE 8081

# vendor comes from the mounted volume; install if absent, migrate, then serve.
# Uses `php -S` (not `php artisan serve`) so the request handler inherits the full
# container env — see server.php for why.
CMD ["sh", "-c", "composer install --no-interaction --prefer-dist && php artisan migrate --force && php -S 0.0.0.0:8081 -t public server.php"]
