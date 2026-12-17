# syntax=docker/dockerfile:1

# 1) Dependențele PHP (fără dev), pentru producție.
#    Stage-ul rulează pe același PHP și aceleași extensii ca imaginea finală, altfel
#    composer refuză lock-ul (filament/support cere ext-intl, iar imaginea composer:2 nu o are).
FROM php:8.6-cli AS vendor
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev libicu-dev unzip \
    && docker-php-ext-install intl zip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# 2) Assets frontend (Vite), fără Node în imaginea finală
FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json* ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# 3) Imaginea finală: PHP 8.6 + Apache, document root în public/
FROM php:8.6-apache
# opcache nu se mai instalează cu docker-php-ext-install: build-ul eșuează la
# "cp: cannot stat 'modules/*'" (vezi CI, job build). composer.lock nu cere ext-opcache.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev libicu-dev libpq-dev \
    && docker-php-ext-install pdo_mysql pdo_pgsql zip intl bcmath \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's!/var/www/!/var/www/html/public/!g' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY --from=vendor /app ./
COPY --from=assets /app/public/build ./public/build

RUN chown -R www-data:www-data storage bootstrap/cache

# Secretele vin din volumul /run/secrets (scris de env-init), încărcate la pornire.
COPY docker-env-entrypoint.sh /usr/local/bin/docker-env-entrypoint
RUN chmod +x /usr/local/bin/docker-env-entrypoint
ENTRYPOINT ["docker-env-entrypoint"]
CMD ["apache2-foreground"]

EXPOSE 80
