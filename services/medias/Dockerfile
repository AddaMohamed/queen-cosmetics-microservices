# Service medias (Laravel 12, PHP 8.3) : stockage et affichage des images. Sans base ni Redis.
FROM php:8.3-cli-alpine

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Une image fait au plus 3 Mo : on laisse PHP recevoir plus pour que la validation donne le bon message.
RUN printf 'upload_max_filesize=8M\npost_max_size=10M\nmemory_limit=256M\n' > /usr/local/etc/php/conf.d/medias.ini

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
# .env vide : la config vient des variables d'environnement (docker-compose), mais artisan lit ce fichier.
RUN touch .env \
 && composer dump-autoload --optimize \
 && mkdir -p storage/framework/cache storage/framework/views storage/logs storage/app/images bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

USER www-data

ENV PORT=8000 \
    PHP_CLI_SERVER_WORKERS=4

# Le volume des images se monte sur /app/storage/app/images (propriétaire www-data, copié depuis l'image).
CMD ["sh", "-c", "exec php artisan serve --host=0.0.0.0 --port=${PORT} --no-reload"]
