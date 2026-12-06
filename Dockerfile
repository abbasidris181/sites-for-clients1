FROM composer:2 AS composer

FROM php:8.6.0-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git libjpeg-dev libonig-dev libpng-dev libzip-dev unzip \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j4 bcmath gd mbstring pcntl pdo_mysql zip \
    && apt-get clean \
    && rm -r /var/lib/apt/lists

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

WORKDIR /app
