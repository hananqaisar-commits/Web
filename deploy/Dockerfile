FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers deflate \
    && install -d -o www-data -g www-data -m 0700 /var/lib/umrah/sessions \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' "session.save_path=/var/lib/umrah/sessions" "expose_php=Off" "opcache.validate_timestamps=0" > "$PHP_INI_DIR/conf.d/umrah.ini"
COPY deploy/umrah.conf /etc/apache2/conf-enabled/umrah.conf
COPY axxis-travel/index.php axxis-travel/ready.php /var/www/html/
COPY axxis-travel/app /var/www/html/app
COPY axxis-travel/views /var/www/html/views
COPY axxis-travel/assets /var/www/html/assets
RUN php -r '\
    $versions = []; \
    foreach (glob("/var/www/html/assets/*.{css,js}", GLOB_BRACE) as $path) { \
        $versions["assets/".basename($path)] = substr(hash_file("sha256", $path), 0, 12); \
    } \
    file_put_contents("/usr/local/share/umrah-assets.php", "<?php return ".var_export($versions, true).";");'
