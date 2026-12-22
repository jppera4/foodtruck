FROM php:8.1-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev \
    && docker-php-ext-install mysqli pdo_mysql zip \
    && a2enmod headers \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/foodtruck.ini
COPY docker/apache.conf /etc/apache2/conf-enabled/foodtruck.conf

COPY src/ /var/www/html/

RUN chown -R www-data:www-data /var/www/html/uploads
