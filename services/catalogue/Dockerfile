# Image d'un service QUEEN (Laravel 12, PHP 8.3). Copiée avec le reste de _modele.
FROM php:8.3-cli-alpine

RUN apk add --no-cache libpq \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS postgresql-dev \
 && docker-php-ext-install pdo_pgsql pcntl \
 && pecl install redis \
 && docker-php-ext-enable redis \
 && apk del .build

# PHP kaykhelli ktar mn 3 Mo bach Laravel howa li y7bes w y3ti l'message s7i7 (« L'image ne doit pas dépasser 3 Mo. »)
RUN printf 'upload_max_filesize=25M\npost_max_size=40M\n' > "$PHP_INI_DIR/conf.d/envois.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
# .env vide : la config vient des variables d'environnement (docker-compose), mais artisan lit ce fichier.
RUN touch .env \
 && composer dump-autoload --optimize \
 && mkdir -p storage/framework/cache storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

USER www-data

ENV PORT=8000 \
    PHP_CLI_SERVER_WORKERS=4

CMD ["sh", "docker/demarrer.sh"]
