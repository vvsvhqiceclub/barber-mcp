FROM docker.io/library/composer:2 AS vendor
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs

FROM docker.io/dunglas/frankenphp:1-php8.3-alpine
WORKDIR /app
COPY --from=vendor /app .
RUN setcap -r /usr/local/bin/frankenphp && mkdir -p /data/caddy /config/caddy /app/data \
    && chown -R 10001:10001 /app/storage /app/bootstrap/cache /app/data /data /config
ENV SERVER_NAME=:8080 APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr DB_CONNECTION=sqlite DB_DATABASE=/app/data/shop.sqlite
USER 10001
EXPOSE 8080
CMD ["sh", "-c", "touch $DB_DATABASE && php artisan migrate --force && php artisan db:seed --force && php artisan shop:fill && exec frankenphp run --config /etc/frankenphp/Caddyfile"]
