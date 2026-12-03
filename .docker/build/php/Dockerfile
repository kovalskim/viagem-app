FROM php:8.4.28-apache

RUN a2enmod rewrite && a2enmod headers

ENV APACHE_DOCUMENT_ROOT /var/www/html/www

RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

RUN apt-get update -y && apt-get install -y

RUN apt-get install -y git zip

RUN apt-get install -y libpq-dev && docker-php-ext-install pdo_pgsql

RUN apt-get install -y libzip-dev && docker-php-ext-install zip

COPY --from=composer /usr/bin/composer /usr/bin/composer
