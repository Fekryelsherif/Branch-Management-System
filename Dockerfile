# Branch Management API (Laravel 12 / PHP 8.2)
# One container: Nginx + PHP-FPM, public port from EXPOSE.
# No secrets or deployment domain are baked in; runtime variables
# (APP_KEY, DB_*, DEMO_USER_PASSWORD, APP_URL, L5_SWAGGER_CONST_HOST,
# CORS_ALLOWED_ORIGINS) must be provided by the hosting platform.
FROM serversideup/php:8.2-fpm-nginx AS vendor
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-autoloader --no-scripts

FROM serversideup/php:8.2-fpm-nginx
ENV PHP_OPCACHE_ENABLE=1 \
    APP_NAME=Branch-Management \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=info \
    DB_CONNECTION=mysql \
    DB_PORT=4000 \
    DB_DATABASE=branch_management \
    MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt \
    CACHE_DRIVER=file \
    SESSION_DRIVER=file \
    QUEUE_CONNECTION=sync \
    BROADCAST_DRIVER=log \
    FILESYSTEM_DISK=public \
    MAIL_MAILER=log \
    MAIL_FROM_ADDRESS=hello@example.com \
    MAIL_FROM_NAME=Branch-Management \
    L5_SWAGGER_GENERATE_ALWAYS=true \
    PORT=8080 \
    AUTORUN_ENABLED=true \
    AUTORUN_LARAVEL_MIGRATION_SEED=false
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data . .
RUN composer dump-autoload --no-dev --optimize \
    && php artisan package:discover --ansi \
    && mkdir -p storage/api-docs storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 8080
