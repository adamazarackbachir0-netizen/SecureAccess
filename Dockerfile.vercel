FROM node:22-alpine AS assets

WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY resources/ resources/
COPY public/ public/
COPY vite.config.js ./
RUN npm run build

FROM php:8.3-fpm-alpine

RUN apk add --no-cache nginx bash postgresql-libs postgresql-dev \
    && docker-php-ext-install pdo_pgsql pgsql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts

COPY . .
COPY --from=assets /app/public/build public/build

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/{cache,data,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rw storage bootstrap/cache

COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/docker-entrypoint.sh /usr/local/bin/secureaccess-entrypoint
RUN chmod +x /usr/local/bin/secureaccess-entrypoint

EXPOSE 80

ENTRYPOINT ["secureaccess-entrypoint"]
