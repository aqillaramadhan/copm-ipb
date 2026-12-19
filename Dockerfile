FROM php:8.2-apache
RUN apt-get update && apt-get install -y libpq-dev libzip-dev && docker-php-ext-install pdo pdo_pgsql zip
COPY . /var/www/html/
