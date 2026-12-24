# syntax=docker/dockerfile:1.7

# ==============================================================================
# Stage 1: Composer production dependencies
# ==============================================================================
FROM composer:2 AS composer_deps

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --ignore-platform-req=ext-pcntl \
    --ignore-platform-req=ext-posix

# ==============================================================================
# Stage 2: Frontend Vite + Tailwind CSS v4 production build
# ==============================================================================
FROM node:22-alpine AS frontend_assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
COPY --from=composer_deps /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN npm run build

# ==============================================================================
# Stage 3: Production Runtime (PHP 8.3 FPM + Nginx + Supervisor)
# ==============================================================================
FROM php:8.3-fpm-alpine AS runtime

WORKDIR /var/www/html

# Runtime OS packages + build dependencies for PHP extensions
RUN apk add --no-cache \
        nginx \
        supervisor \
        su-exec \
        curl \
        bash \
        postgresql-client \
        libpq \
        icu-libs \
        libzip \
        tzdata \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev \
        icu-dev \
        libzip-dev \
        linux-headers \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        pcntl \
        posix \
        intl \
        bcmath \
        zip \
        opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear /var/cache/apk/*

# PHP, OPcache, PHP-FPM, Nginx, and Supervisor configurations
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-teammatch.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/99-opcache.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-teammatch.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /run/nginx /var/log/supervisor

# Application source, Composer vendor, and compiled Vite assets
COPY --chown=www-data:www-data . .
COPY --from=composer_deps --chown=www-data:www-data /app/vendor ./vendor
COPY --from=frontend_assets --chown=www-data:www-data /app/public/build ./public/build

# Ensure Laravel writable directories exist and run package discovery
RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache \
    && su-exec www-data php artisan package:discover --ansi

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
