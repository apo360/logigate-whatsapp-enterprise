FROM php:8.4-fpm-alpine
RUN apk add --no-cache icu-libs libzip oniguruma sqlite-libs libstdc++ \
 && apk add --no-cache --virtual .wae-build-deps $PHPIZE_DEPS icu-dev libzip-dev oniguruma-dev sqlite-dev \
 && for extension in bcmath intl mbstring pdo_sqlite zip pcntl; do if ! php -m | grep -ixq "$extension"; then docker-php-ext-install -j1 "$extension"; fi; done \
 && apk del .wae-build-deps
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
