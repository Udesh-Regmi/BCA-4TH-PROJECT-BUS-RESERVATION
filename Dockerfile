FROM php:8.3-apache

# Production-oriented PHP 8.3 runtime for the Bus Reservation System
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libzip-dev \
        zip \
        unzip \
    && docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Use production PHP config as base
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Apply project hardening overrides
COPY php.ini /usr/local/etc/php/conf.d/99-app.ini

# Apache vhost
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY . /var/www/html

# Remove dev/test scripts from production image and prepare writable logs
RUN rm -f /var/www/html/test.php /var/www/html/testcrud.php /var/www/html/testsession.php /var/www/html/debugnav.php \
    && mkdir -p /var/www/html/logs \
    && chown -R root:root /var/www/html \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && find /var/www/html -type f -exec chmod 644 {} \; \
    && chown -R www-data:www-data /var/www/html/logs \
    && chmod 775 /var/www/html/logs

EXPOSE 80
CMD ["apache2-foreground"]
