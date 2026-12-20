# syntax=docker/dockerfile:1
# Composer stage: only used to provide the composer binary (vendor/ fallback).
FROM composer:2 AS composer

FROM php:8.3-apache

# --- System libraries required to build the PHP extensions ---
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libzip-dev \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libicu-dev \
        libonig-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        mysqli \
        pdo_mysql \
        gd \
        zip \
        mbstring \
        intl \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# --- Apache: enable mod_rewrite and allow .htaccess overrides ---
RUN a2enmod rewrite \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' \
        /etc/apache2/apache2.conf \
        /etc/apache2/sites-available/*.conf

# --- Recommended PHP settings (opcache + reasonable upload limits) ---
RUN printf '%s\n' \
        'opcache.enable=1' \
        'opcache.memory_consumption=128' \
        'opcache.max_accelerated_files=10000' \
        'opcache.validate_timestamps=1' \
        'opcache.revalidate_freq=2' \
        'upload_max_filesize=32M' \
        'post_max_size=32M' \
        > /usr/local/etc/php/conf.d/zz-app.ini

# Composer binary for the fallback install below.
COPY --from=composer /usr/bin/composer /usr/local/bin/composer

# Document root = project root (plain MVC entry points live here, no /public).
WORKDIR /var/www/html
COPY . /var/www/html

# Install dependencies only when vendor/ is missing (vendor/ is normally committed/present).
RUN if [ ! -f /var/www/html/vendor/autoload.php ]; then \
        composer install --no-dev --no-interaction --no-progress \
            --prefer-dist --optimize-autoloader; \
    fi \
    && mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 80
