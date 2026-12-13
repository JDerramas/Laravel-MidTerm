FROM node:22-alpine AS frontend-assets

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM php:8.3-apache

# Install system dependencies and required PHP extensions for Laravel (including opcache for 3x faster execution)
RUN apt-get update && apt-get install -y \
    git \
    curl \
    ca-certificates \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Configure PHP OPcache for production speed
RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.enable_cli=1'; \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.interned_strings_buffer=8'; \
    echo 'opcache.max_accelerated_files=10000'; \
    echo 'opcache.revalidate_freq=0'; \
    echo 'opcache.validate_timestamps=0'; \
    echo 'opcache.save_comments=1'; \
} > /usr/local/etc/php/conf.d/opcache-recommended.ini

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy application code
COPY . /var/www/html
COPY --from=frontend-assets /app/public/build /var/www/html/public/build

# Install Composer dependencies
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Point Apache DocumentRoot to Laravel's public directory
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/000-default.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Enable Apache mod_rewrite and headers
RUN a2enmod rewrite headers

# Default Production Environment Variables (TiDB Cloud & App Key)
ENV APP_NAME="ICS Merch Store" \
    APP_ENV=production \
    APP_KEY=base64:nA4qtVjXQldhv5uq2+GX0b8Mutklw5wP9woAQCjWotM= \
    APP_DEBUG=false \
    PAYMENT_SANDBOX_ENABLED=true \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=mysql \
    DB_HOST=gateway01.ap-southeast-1.prod.aws.tidbcloud.com \
    DB_PORT=4000 \
    DB_DATABASE=my_laravel \
    DB_USERNAME=2Myo9Z5wk3AswFy.root \
    DB_PASSWORD=Jf5bnPqoLUSWfIap \
    MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt \
    MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=false \
    SESSION_DRIVER=file \
    SESSION_LIFETIME=60 \
    CACHE_STORE=file \
    APP_URL=https://laravel-midterm-8n2y.onrender.com \
    ONEPASS_ISSUER_URL=https://onepass-gdbe.onrender.com \
    ONEPASS_REDIRECT_URI=https://laravel-midterm-8n2y.onrender.com/oauth/callback

# Setup directory structure and permissions for storage, database, uploads, and bootstrap/cache
RUN mkdir -p /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache \
    /var/www/html/public/uploads/receipts \
    && touch /var/www/html/database/database.sqlite \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database /var/www/html/public/uploads \
    && chmod -R 777 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database /var/www/html/public/uploads

# Dynamic port binding for Render ($PORT or default 80)
EXPOSE 80 10000

# Cache configuration, routes, views, and auto-run migrations for Render cloud deployment
CMD sh -c "if [ -f /etc/secrets/.env ]; then cp /etc/secrets/.env /var/www/html/.env; fi && touch /var/www/html/database/database.sqlite && sed -i \"s/80/\${PORT:-80}/g\" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache && apache2-foreground"
