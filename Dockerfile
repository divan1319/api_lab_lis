# Usa 8.3 o 8.4 para Laravel 12 (siempre versión alpine)
FROM php:8.3-fpm-alpine

# Instalar dependencias del sistema y herramientas de compilación para Redis
RUN apk add --no-cache \
    zip \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    icu-dev \
    oniguruma-dev \
    linux-headers \
    $PHPIZE_DEPS

# Instalar Redis a través de PECL
RUN pecl install redis \
    && docker-php-ext-enable redis

# Instalar extensiones de PHP
RUN docker-php-ext-install \
    pdo_mysql \
    pdo_pgsql \
    bcmath \
    gd \
    zip \
    intl \
    opcache

# Limpiar herramientas de compilación para reducir peso
RUN apk del $PHPIZE_DEPS

# Configuración de Opcache
COPY ./docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www
COPY . .

# BORRAR cualquier caché de servicios/paquetes previa que se haya colado desde el host
RUN rm -rf bootstrap/cache/*.php

# Optimización de Composer para PROD
RUN composer install --no-dev --optimize-autoloader

# Crear estructura de directorios que Laravel exige y asignar permisos
RUN mkdir -p storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

USER www-data
EXPOSE 9000
CMD ["php-fpm"]