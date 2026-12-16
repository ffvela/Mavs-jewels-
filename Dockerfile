# Entorno local: Apache + PHP 8.2 con las mismas extensiones que el hosting
FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libjpeg-dev libpng-dev libwebp-dev libzip-dev unzip git \
        mariadb-client \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql gd exif \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# La base de datos local de Docker no usa SSL; el cliente de MariaDB lo exige por defecto (solo entorno local)
RUN printf '[client]\nskip-ssl\n' > /etc/mysql/conf.d/sin-ssl-local.cnf

# Fotos del celular (3 a 8 MB): mismos límites que public/.user.ini en el hosting
RUN printf 'upload_max_filesize = 12M\npost_max_size = 14M\nmemory_limit = 256M\n' > /usr/local/etc/php/conf.d/mavs-subidas.ini

# La raíz pública del sitio es public/ (el resto del código no queda expuesto)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
