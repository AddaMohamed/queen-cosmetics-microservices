FROM php:8.3-cli-alpine
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN printf 'upload_max_filesize=8M\npost_max_size=10M\nmemory_limit=256M\n' > /usr/local/etc/php/conf.d/medias.ini
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN touch .env \
 && composer dump-autoload --optimize \
 && mkdir -p storage/framework/cache storage/framework/views storage/logs storage/app/images bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache
USER www-data
ENV PORT=8000 PHP_CLI_SERVER_WORKERS=4
CMD ["sh", "-c", "exec php artisan serve --host=0.0.0.0 --port=${PORT} --no-reload"]