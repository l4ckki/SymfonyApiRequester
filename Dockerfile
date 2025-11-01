FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    git \
    unzip \
    bash \
    icu-dev \
    oniguruma-dev \
    libpq-dev \
    tzdata

RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    intl \
    opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . /var/www/html

RUN composer install --no-interaction --prefer-dist --optimize-autoloader

RUN chown -R www-data:www-data /var/www/html

EXPOSE 9000

CMD ["php-fpm"]