# Stage 1: Install PHP production dependencies via Composer
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --ignore-platform-req=ext-intl

# Stage 2: Production PHP 8.4 + Apache runtime (PostgreSQL/Supabase & MySQL ready)
FROM php:8.4-apache

# Install system packages & PHP extensions required by CodeIgniter 4 + PostgreSQL + MySQL
RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev \
        libpq-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        intl \
        pgsql \
        pdo_pgsql \
        mysqli \
        pdo_mysql \
        gd \
        opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Harden Apache & PHP for production (0 information disclosure)
RUN { \
        echo "ServerTokens Prod"; \
        echo "ServerSignature Off"; \
        echo "TraceEnable Off"; \
    } > /etc/apache2/conf-available/security-hardening.conf \
    && a2enconf security-hardening \
    && { \
        echo "expose_php = Off"; \
        echo "display_errors = Off"; \
        echo "log_errors = On"; \
        echo "upload_max_filesize = 4M"; \
        echo "post_max_size = 12M"; \
        echo "session.cookie_httponly = 1"; \
        echo "session.use_strict_mode = 1"; \
        echo "opcache.enable = 1"; \
        echo "opcache.validate_timestamps = 0"; \
    } > /usr/local/etc/php/conf.d/shopease-prod.ini

# Point Apache DocumentRoot strictly to /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor

RUN mkdir -p writable/cache writable/logs writable/session writable/uploads/payments public/uploads/products \
    && chown -R www-data:www-data writable public/uploads \
    && chmod -R 755 writable public/uploads \
    && sed -i 's/\r$//' /var/www/html/docker-entrypoint.sh \
    && chmod +x /var/www/html/docker-entrypoint.sh

ENV PORT=8080
EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:' . (getenv('PORT') ?: 8080) . '/health') !== false ? 0 : 1);"

ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
