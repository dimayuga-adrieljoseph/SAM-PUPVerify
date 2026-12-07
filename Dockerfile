# Stage 1: Build frontend assets with Vite
FROM node:24-alpine AS assets

WORKDIR /app

COPY package.json ./
COPY package-lock.json* ./
RUN npm install --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# Stage 2: PHP 8.5 + Apache runtime
FROM php:8.5-apache

WORKDIR /var/www/html

# Install system dependencies and PHP extensions required by Laravel + MySQL
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        bcmath \
        intl \
        zip \
    && rm -rf /var/lib/apt/lists/*

# Ensure only mpm_prefork is loaded (required by mod_php) and enable rewrite/headers
RUN a2dismod mpm_event mpm_worker || true \
    && a2enmod mpm_prefork rewrite headers

# Configure Apache VirtualHost for Laravel's public/ directory
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy composer files first for better Docker layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts

# Copy application source
COPY . .

# Copy compiled frontend assets from Stage 1
COPY --from=assets /app/public/build ./public/build

# Run optimized autoloader & package discovery
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi

# Prepare entrypoint (normalize CRLF -> LF for Windows checkouts)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

# Ensure Laravel writable directories have proper ownership
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 80

CMD ["/usr/local/bin/entrypoint.sh"]
