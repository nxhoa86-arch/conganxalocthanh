
FROM php:8.2-apache

COPY php.ini /usr/local/etc/php/conf.d/99-upload.ini

RUN docker-php-ext-install mysqli pdo pdo_mysql

RUN a2enmod rewrite

RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

WORKDIR /var/www/html

COPY . /var/www/html/

# Load upload limits into PHP in the Linux container.
COPY php.ini /usr/local/etc/php/conf.d/99-render-upload.ini

# Keep php.ini out of the public website directory.
RUN rm -f /var/www/html/php.ini

EXPOSE 10000

CMD ["apache2-foreground"]
