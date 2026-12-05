FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY public ./public
COPY vite.config.js ./vite.config.js
RUN npm run build

FROM php:8.5-apache-bookworm AS app
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libsqlite3-dev libonig-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libxml2-dev git unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql zip gd \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
WORKDIR /var/www/html
COPY . .
RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && php artisan storage:link \
    && chown -R www-data:www-data storage bootstrap/cache
COPY --from=assets /app/public/build ./public/build
COPY docker/entrypoint.sh /usr/local/bin/vaga-entrypoint
RUN chmod +x /usr/local/bin/vaga-entrypoint
HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=5 CMD php -r "exit(@file_get_contents('http://127.0.0.1/up') === false ? 1 : 0);"
ENTRYPOINT ["vaga-entrypoint"]
CMD ["apache2-foreground"]
