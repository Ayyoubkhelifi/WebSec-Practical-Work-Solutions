FROM php:8.3-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite

# Configuration PHP pédagogique (erreurs gérées par l'application)
RUN { \
    echo 'display_errors = Off'; \
    echo 'log_errors = On'; \
    echo 'error_log = /var/log/apache2/php_errors.log'; \
} > /usr/local/etc/php/conf.d/sqli-lab.ini

COPY public/ /var/www/html/
COPY src/ /var/www/src/

# S'assurer que l'application peut trouver /var/www/src
RUN sed -i 's|/var/www/html|/var/www/html|g' /etc/apache2/sites-available/000-default.conf \
    && chown -R www-data:www-data /var/www/html /var/www/src

EXPOSE 80
