FROM php:8.2-fpm

# Установка системных библиотек и зависимостей
RUN apt-get update && apt-get install -y \
    git curl unzip zip \
    libpq-dev libxml2-dev \
    zlib1g-dev libpng-dev \
    libonig-dev libjpeg-dev libfreetype6-dev \
    libzip-dev pkg-config \
    && docker-php-ext-install pdo_pgsql mbstring zip xml

# Установка Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
