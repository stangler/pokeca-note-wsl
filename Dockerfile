FROM dunglas/frankenphp:1-php8.3-alpine

WORKDIR /app

RUN apk add --no-cache sqlite-libs icu-libs oniguruma libzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev oniguruma-dev libzip-dev sqlite-dev \
    && docker-php-ext-install pdo_sqlite intl mbstring zip \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chmod +x docker-entrypoint.sh

ENV APP_ENV=production \
    APP_DEBUG=false \
    SESSION_DRIVER=file \
    DB_DATABASE=/data/database.sqlite

ENTRYPOINT ["/app/docker-entrypoint.sh"]
