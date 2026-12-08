# PUPVerify – Laravel 13 API + Apache 2.4 (PHP 8.5) Runtime Image
# Build context: repository root (.)
FROM php:8.5-apache

WORKDIR /var/www/html

# Install system dependencies and PHP extensions required by Laravel + MySQL + Redis
RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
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

# Ensure only mpm_prefork is loaded (required by mod_php) and enable rewrite/headers/deflate
RUN rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork rewrite headers deflate

# Configure Apache VirtualHost, tuned MPM pool, and production PHP OPcache/upload limits
COPY infrastructure/apache/apache.conf /etc/apache2/sites-available/000-default.conf
COPY infrastructure/apache/mpm_prefork.conf /etc/apache2/mods-available/mpm_prefork.conf
COPY infrastructure/apache/php-prod.ini /usr/local/etc/php/conf.d/99-pupverify-prod.ini

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy composer files first for optimal Docker layer caching
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts

# Copy Laravel application source
COPY backend/ .

# Run optimized autoloader & package discovery
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi

# Prepare entrypoint (normalize CRLF -> LF for Windows checkouts)
COPY infrastructure/apache/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

# Ensure Laravel writable directories have proper ownership
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 80

CMD ["/usr/local/bin/entrypoint.sh"]
