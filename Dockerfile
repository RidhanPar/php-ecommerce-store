# PHP 8.2 with Apache. Apache gives us mod_rewrite for the clean URLs that the
# front controller relies on.
FROM php:8.2-apache

# PDO plus the MySQL driver. Without pdo_mysql, PDO cannot talk to MySQL.
RUN docker-php-ext-install pdo pdo_mysql

# Enable URL rewriting so /products/5 reaches index.php.
RUN a2enmod rewrite

# Serve the public/ folder, not the project root, so app/ and config/ are never
# reachable over the web.
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf

# The application code. In development docker-compose mounts the source over this
# so edits show up without rebuilding.
COPY . /var/www/html

WORKDIR /var/www/html
