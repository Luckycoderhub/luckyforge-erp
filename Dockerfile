FROM php:8.3-apache-bookworm AS backend
RUN apt-get update && apt-get install -y --no-install-recommends unzip libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 gd pdo_mysql zip bcmath opcache \
    && a2enmod rewrite headers \
    && sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/views storage/logs \
    && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache

FROM node:22-bookworm-slim AS frontend
WORKDIR /src
COPY package*.json ./
RUN npm ci
COPY . .
COPY --from=backend /var/www/html/vendor/laravel/framework /src/vendor/laravel/framework
RUN npm run build

FROM backend
COPY --from=frontend /src/public/build public/build
RUN sh configure-apache.sh
CMD ["sh", "railway-start.sh"]
