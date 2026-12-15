# Stage 1: Build production frontend assets (Vite 8 + Tailwind CSS 4)
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# Stage 2: PHP 8.4 + Apache production runtime for Render Free Web Service
FROM php:8.4-apache

ENV DEBIAN_FRONTEND=noninteractive

# Install system dependencies, CA certs (required for TiDB Cloud TLS), and PHP 8.4 extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    git \
    unzip \
    libicu-dev \
    libonig-dev \
    libzip-dev \
    && update-ca-certificates \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy tuned Apache & PHP production configs (sized for Render 512MB Free Tier)
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/apache/mpm_prefork.conf /etc/apache2/mods-available/mpm_prefork.conf
COPY docker/php/production.ini /usr/local/etc/php/conf.d/99-inventra-production.ini

WORKDIR /var/www/html

# Install production PHP dependencies first for better Docker layer caching
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# Copy Laravel application source
COPY . .

# Copy compiled Vite production assets from Stage 1
COPY --from=assets /app/public/build /var/www/html/public/build

# Run package discovery and ensure writable runtime directories
RUN php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Normalize line endings on entrypoint script (safe when built from Windows)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
