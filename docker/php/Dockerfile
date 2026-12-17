FROM php:8.2-apache

ARG UID=1000
ARG GID=1000

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libzip-dev unzip git \
    && docker-php-ext-configure gd --with-jpeg --with-freetype --with-webp \
    && docker-php-ext-install pdo_mysql gd zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Apache corre con tu mismo UID para poder escribir en storage/ sin problemas de permisos
RUN groupmod -o -g ${GID} www-data && usermod -o -u ${UID} -g ${GID} www-data
RUN chown www-data:www-data /var/www

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/tecnoticias.ini
COPY docker/apache/tecnoticias.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/app
