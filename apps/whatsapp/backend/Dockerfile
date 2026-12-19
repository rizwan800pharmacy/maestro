FROM composer:2.8 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# Composer's image does not include every extension required by the runtime;
# the final PHP image installs them before the app is served.
RUN composer install --no-scripts --prefer-dist --no-interaction --no-progress --optimize-autoloader \
    --ignore-platform-req=ext-intl --ignore-platform-req=ext-pcntl

FROM php:8.3-cli
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libzip-dev libonig-dev libxml2-dev \
    && docker-php-ext-install bcmath intl mbstring pcntl pdo_mysql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN mkdir -p bootstrap/cache storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 8010
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8010"]
