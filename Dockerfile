# syntax=docker/dockerfile:1
FROM dunglas/frankenphp:1-php8.4

# Install required PHP extensions for Laravel 13 + MySQL 8
RUN install-php-extensions \
    pdo_mysql \
    mbstring \
    bcmath \
    intl \
    opcache \
    zip

# Use production PHP settings
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app

# Install Composer from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy composer manifests first for Docker layer caching
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# Copy application source (respecting .dockerignore)
COPY . .

# Run package discovery and ensure writable framework directories
RUN mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && php artisan package:discover --ansi \
    && chmod -R 775 storage bootstrap/cache

ENV APP_NAME=INVENTRA
ENV APP_ENV=production
ENV APP_DEBUG=false
ENV LOG_CHANNEL=stderr
ENV LOG_LEVEL=warning
ENV SESSION_DRIVER=database
ENV CACHE_STORE=database
ENV QUEUE_CONNECTION=sync
ENV APP_CONFIG_CACHE=/tmp/config.php
ENV APP_EVENTS_CACHE=/tmp/events.php
ENV APP_PACKAGES_CACHE=/tmp/packages.php
ENV APP_ROUTES_CACHE=/tmp/routes.php
ENV APP_SERVICES_CACHE=/tmp/services.php
ENV VIEW_COMPILED_PATH=/tmp/views

EXPOSE 8080

CMD ["sh", "-c", "mkdir -p /tmp/views && exec frankenphp run --config /app/Caddyfile"]
