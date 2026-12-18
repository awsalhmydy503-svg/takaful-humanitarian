FROM composer:2 AS composer
FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libonig-dev libzip-dev libxml2-dev git unzip && docker-php-ext-install pdo_pgsql mbstring zip dom xml opcache && a2enmod rewrite headers && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN printf 'Listen 8080\n' > /etc/apache2/ports.conf \
 && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache storage/logs \
 && composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader \
 && chown -R www-data:www-data storage bootstrap/cache \
 && chmod 0755 docker/start.sh \
 && printf 'expose_php=Off\ndisplay_errors=Off\nlog_errors=On\n' > /usr/local/etc/php/conf.d/takaful.ini
ENV PORT=8080
EXPOSE 8080
CMD ["/app/docker/start.sh"]
