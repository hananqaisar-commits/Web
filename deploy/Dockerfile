FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers deflate \
    && install -d -o www-data -g www-data -m 0700 /var/lib/umrah/sessions \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo "session.save_path=/var/lib/umrah/sessions" > "$PHP_INI_DIR/conf.d/umrah.ini"
COPY deploy/umrah.conf /etc/apache2/conf-enabled/umrah.conf
COPY axxis-travel/index.php axxis-travel/ready.php /var/www/html/
COPY axxis-travel/app /var/www/html/app
COPY axxis-travel/views /var/www/html/views
COPY axxis-travel/assets /var/www/html/assets
