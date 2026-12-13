FROM composer:2 AS composer
FROM php:8.3-fpm

ARG HTTP_PROXY
ARG HTTPS_PROXY
ARG NO_PROXY

RUN apt-get update && \
    apt-get install -y --no-install-recommends \
        libzip-dev \
        libicu-dev \
        libpng-dev \
        libxml2-dev \
        libonig-dev \
        unzip \
        git && \
    docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        zip \
        intl \
        gd \
        mbstring && \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY docker/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

COPY . .

RUN composer install --no-interaction --prefer-dist --optimize-autoloader && \
    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache && \
    chown -R www-data:www-data storage bootstrap/cache

USER www-data

CMD ["php-fpm"]
