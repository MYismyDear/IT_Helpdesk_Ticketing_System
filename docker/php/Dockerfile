FROM php:8.6-apache

# Install system dependencies for required PHP extensions and Composer
RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev \
    libonig-dev \
    libzip-dev \
    unzip \
    git \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j"$(nproc)" \
        pdo \
        pdo_mysql \
        intl \
        mbstring \
        zip \
    && rm -rf /var/lib/apt/lists/*

# Install Composer 2 from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Enable required Apache modules for routing, security headers, and SSL readiness
RUN a2enmod rewrite headers ssl

# Harden Apache global server disclosure settings
RUN printf "ServerTokens Prod\nServerSignature Off\nTraceEnable Off\n" > /etc/apache2/conf-available/security-hardening.conf \
    && a2enconf security-hardening

# Configure custom VirtualHost pointing strictly to /var/www/html/public
COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf

# Configure hardened PHP settings
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-helpdesk.ini

WORKDIR /var/www/html

# Ensure writable storage directories exist with proper ownership
RUN mkdir -p /var/www/html/storage/uploads /var/www/html/storage/logs /var/www/html/storage/cache \
    && chown -R www-data:www-data /var/www/html/storage
