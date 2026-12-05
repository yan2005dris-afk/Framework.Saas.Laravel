FROM php:8.4-fpm-alpine AS base
RUN apk add --no-cache postgresql-libs \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev \
    && docker-php-ext-install pdo_pgsql \
    && apk del .build-deps
WORKDIR /var/www/html

FROM base AS test
RUN apk add --no-cache libffi sqlite-libs \
    && apk add --no-cache --virtual .test-build-deps $PHPIZE_DEPS libffi-dev sqlite-dev \
    && docker-php-ext-install ffi pdo_sqlite \
    && apk del .test-build-deps
RUN printf 'ffi.enable=true\n' > /usr/local/etc/php/conf.d/ffi.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json ./
RUN composer install --no-interaction --prefer-dist --no-scripts
COPY . .
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chmod -R a+rwX storage bootstrap/cache
CMD ["composer", "test"]

FROM base AS runtime
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json ./
RUN composer install --no-dev --ignore-platform-req=ext-ffi --no-interaction --prefer-dist --no-scripts --optimize-autoloader
COPY . .
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
EXPOSE 9000
CMD ["php-fpm"]
