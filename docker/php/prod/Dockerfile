FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    bash \
    git \
    curl \
    unzip \
    icu-dev \
    oniguruma-dev \
    libzip-dev \
    postgresql-dev \
    postgresql-client \
    linux-headers

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

RUN docker-php-ext-configure intl \
 && docker-php-ext-install -j$(nproc) \
    pdo_pgsql \
    mbstring \
    zip \
    intl \
    opcache \
    pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-laravel.ini

WORKDIR /var/www/html
CMD ["php-fpm", "-F"]
