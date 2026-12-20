FROM php:8.3-cli-alpine

RUN apk add --no-cache libpq \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS postgresql-dev \
 && docker-php-ext-install pdo_pgsql pcntl \
 && pecl install redis \
 && docker-php-ext-enable redis \
 && apk del .build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# PHP accepte plus de 2 Mo : c'est Laravel qui refuse au-delà de 3 Mo, avec le bon message.
RUN printf 'upload_max_filesize=25M\npost_max_size=40M\n' > "$PHP_INI_DIR/conf.d/envois.ini"

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN touch .env \
 && composer dump-autoload --optimize \
 && mkdir -p storage/framework/cache storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

USER www-data
ENV PORT=8000 PHP_CLI_SERVER_WORKERS=4
CMD ["sh", "docker/demarrer.sh"]