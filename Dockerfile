# ─── بناء الاعتماديات ───────────────────────────────────────────────
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# ─── صورة التطبيق ───────────────────────────────────────────────────
FROM php:8.3-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN a2enmod rewrite \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath \
    && apt-get update \
    && apt-get install -y --no-install-recommends unzip default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .

RUN mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/backups bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads \
    && php artisan config:clear || true

USER www-data

EXPOSE 80

CMD ["apache2-foreground"]
