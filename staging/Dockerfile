# Staging Preview Container for Render.com (Apache + PHP 8.3 + MariaDB)
# NOTE: Production cPanel deployment uses pure PHP + MySQL and does NOT require Docker.
# This directory is excluded from brentford-retro-apartments-cpanel.zip.

FROM php:8.3-apache

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends \
        mariadb-server \
        mariadb-client \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
        libfreetype6-dev \
        libzip-dev \
        libonig-dev \
        unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j$(nproc) pdo_mysql mysqli gd mbstring zip \
    && a2enmod rewrite headers expires deflate \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# PHP production-safe upload & memory defaults
RUN { \
      echo 'upload_max_filesize = 12M'; \
      echo 'post_max_size = 32M'; \
      echo 'memory_limit = 256M'; \
      echo 'expose_php = Off'; \
      echo 'session.cookie_httponly = 1'; \
      echo 'date.timezone = Africa/Lagos'; \
    } > /usr/local/etc/php/conf.d/brentford.ini

WORKDIR /var/www/html
COPY . /var/www/html

# Configure Apache DocumentRoot -> /var/www/html/public (mirrors cPanel)
COPY staging/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY staging/entrypoint.sh /usr/local/bin/brentford-entrypoint.sh
RUN chmod +x /usr/local/bin/brentford-entrypoint.sh \
    && rm -f /var/www/html/config/config.php /var/www/html/storage/private/setup.lock \
    && mkdir -p /var/www/html/storage/backups /var/www/html/storage/logs /var/www/html/storage/private /var/www/html/public/uploads/media /run/mysqld \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/public/uploads \
    && chown -R mysql:mysql /run/mysqld /var/lib/mysql

EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/brentford-entrypoint.sh"]
