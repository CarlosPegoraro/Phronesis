FROM composer:2 AS composer
FROM php:8.4-fpm-alpine AS base
WORKDIR /var/www/html
RUN apk add --no-cache postgresql-client postgresql-dev sqlite-dev libzip-dev icu-dev $PHPIZE_DEPS  && docker-php-ext-install pdo_pgsql pdo_sqlite zip pcntl intl opcache  && apk del $PHPIZE_DEPS
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY docker/php.ini /usr/local/etc/php/conf.d/99-phronesis.ini

FROM base AS dependencies
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts

FROM node:26-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY public ./public
COPY tsconfig.json vite.config.ts ./
RUN npm run build

FROM base AS development
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts
COPY . .
COPY --from=frontend /app/public/build ./public/build
RUN cp .env.example .env.testing && php artisan storage:link && composer dump-autoload && chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["php-fpm", "-F"]

FROM base AS app
COPY . .
COPY --from=dependencies /var/www/html/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build
RUN composer dump-autoload --no-dev --optimize  && php artisan storage:link  && chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["php-fpm", "-F"]

FROM nginxinc/nginx-unprivileged:1.29-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
