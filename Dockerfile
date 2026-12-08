# Imagen para publicar La Pizarra en Vercel (Container Runtime) con FrankenPHP.
# Guía: https://vercel.com/kb/guide/laravel-php-with-docker
# Probar en tu PC:  docker build -t la-pizarra .   y   docker run -p 8080:80 --env-file .env.produccion la-pizarra

# 1) Estilos: compila Tailwind/Vite -> public/build
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY app ./app
RUN npm run build

# 2) Base: PHP 8.4 + FrankenPHP con las extensiones que usa Laravel
FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && install-php-extensions pdo_mysql intl zip opcache
WORKDIR /app

# 3) Dependencias de PHP (sin las de desarrollo)
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --optimize-autoloader --prefer-dist

# 4) Imagen final
FROM base
ENV APP_ENV=production \
    APP_NAME="La Pizarra" \
    APP_LOCALE=es \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=cookie \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    DB_CONNECTION=mysql

COPY --from=vendor /usr/bin/composer /usr/bin/composer
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --no-dev --classmap-authoritative \
 && php artisan package:discover --ansi \
 && php artisan view:cache \
 && php artisan event:cache \
 && chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy

COPY --chown=www-data:www-data Caddyfile /etc/frankenphp/Caddyfile

USER www-data
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
