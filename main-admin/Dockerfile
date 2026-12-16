# Stage 1: Build Vite frontend assets for Laravel Admin & Company dashboards
FROM node:20-alpine AS assets_builder

WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js tailwind.config.js ./
COPY resources ./resources
RUN npm run build

# Stage 2: Production PHP 8.3-FPM runtime for Laravel
FROM php:8.3-fpm-bookworm AS production

ARG INSTALL_DEV=false

RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    git \
    unzip \
    zip \
    libfcgi-bin \
    libicu-dev \
    libonig-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libpq-dev \
    libsqlite3-dev \
    libxml2-dev \
    libzip-dev \
    postgresql-client \
    qpdf \
    ghostscript \
    poppler-utils \
    libreoffice-writer \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_pgsql \
        pdo_sqlite \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy PHP & FPM tuning
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/99-opcache.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf

# Install Composer dependencies first for clean Docker layer caching
COPY composer.json composer.lock ./
RUN if [ "$INSTALL_DEV" = "true" ]; then \
        composer install --no-interaction --prefer-dist --optimize-autoloader --no-scripts; \
    else \
        composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev --no-scripts; \
    fi

# Copy application source
COPY . .

# Copy compiled Vite assets from builder stage
COPY --from=assets_builder /build/public/build /var/www/html/public/build

# Snapshot built public assets so entrypoint can populate shared nginx volume
RUN mkdir -p /var/www/public-dist \
    && cp -a /var/www/html/public/. /var/www/public-dist/

# Discover packages cleanly after full source copy
RUN php artisan package:discover --ansi || true

# Prepare permissions and storage symlink
RUN mkdir -p storage/app/public storage/app/private storage/app/infra/nginx storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R ug+rwX /var/www/html/storage /var/www/html/bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/laravel-entrypoint.sh
RUN chmod +x /usr/local/bin/laravel-entrypoint.sh

EXPOSE 9000

HEALTHCHECK --interval=15s --timeout=5s --start-period=20s --retries=3 \
    CMD SCRIPT_NAME=/fpm-ping SCRIPT_FILENAME=/fpm-ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q "pong" || exit 1

ENTRYPOINT ["/usr/local/bin/laravel-entrypoint.sh"]
CMD ["php-fpm", "-F"]
