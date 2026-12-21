# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# PHP base: extensiones de runtime compiladas una vez; las herramientas de
# compilación se eliminan al final de la etapa.
# ---------------------------------------------------------------------------
FROM php:8.4-cli-alpine AS php-base

RUN apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        linux-headers \
    && apk add --no-cache \
        libpq \
        icu-libs \
        libzip \
        oniguruma \
    && docker-php-ext-install -j"$(nproc)" \
        pdo \
        pdo_pgsql \
        mbstring \
        intl \
        zip \
        opcache \
        pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/pear \
    && apk del .build-deps

RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.enable_cli=0'; \
        echo 'opcache.memory_consumption=192'; \
        echo 'opcache.max_accelerated_files=20000'; \
        echo 'opcache.validate_timestamps=0'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

WORKDIR /var/www/html

# ---------------------------------------------------------------------------
# Desarrollo: incluye Composer, Node y herramientas para el stack de
# docker-compose.yml (bind mounts + Vite). No se usa en runtime.
# ---------------------------------------------------------------------------
FROM php-base AS dev

RUN apk add --no-cache git unzip nodejs npm sqlite-libs \
    && apk add --no-cache --virtual .dev-build-deps sqlite-dev \
    && docker-php-ext-install pdo_sqlite \
    && apk del .dev-build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

# ---------------------------------------------------------------------------
# Dependencias PHP de producción (sin dev, sin scripts de Artisan).
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app

COPY src/apps/restaurant-web/composer.json src/apps/restaurant-web/composer.lock ./

RUN composer install \
        --no-dev \
        --no-scripts \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader

# ---------------------------------------------------------------------------
# Assets del frontend compilados con Vite.
# ---------------------------------------------------------------------------
FROM node:22-alpine AS assets

WORKDIR /app

COPY src/apps/restaurant-web/package.json src/apps/restaurant-web/package-lock.json ./

RUN npm ci

COPY src/apps/restaurant-web/ ./
# resources/js/app.js importa Livewire desde vendor/.
COPY --from=vendor /app/vendor ./vendor

RUN npm run build

# ---------------------------------------------------------------------------
# Runtime: solo la aplicación, vendor de producción y assets. Sin Composer,
# sin Node, sin dependencias de desarrollo.
# ---------------------------------------------------------------------------
FROM php-base AS runtime

COPY --from=vendor /app/vendor ./vendor
COPY src/apps/restaurant-web/ ./
COPY --from=assets /app/public/build ./public/build

COPY docker/app/entrypoint.sh /usr/local/bin/entrypoint

RUN addgroup -g 10001 -S app \
    && adduser -u 10001 -S app -G app \
    && mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R app:app storage bootstrap/cache \
    && chmod +x /usr/local/bin/entrypoint

USER app

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
