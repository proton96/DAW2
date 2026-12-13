FROM php:8.2-apache

# Instalar extensiones necesarias para MySQL/MariaDB con consultas preparadas
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Configurar zona horaria y límites de subida de archivos para imágenes
RUN { \
    echo 'date.timezone = Europe/Madrid'; \
    echo 'upload_max_filesize = 8M'; \
    echo 'post_max_size = 10M'; \
} > /usr/local/etc/php/conf.d/club-deportivo.ini

# Habilitar mod_rewrite por si se necesita en Apache
RUN a2enmod rewrite

WORKDIR /var/www/html

# Copiar los archivos del proyecto
COPY . /var/www/html/

# Asegurar permisos de escritura en las carpetas de imágenes subidas por el usuario
RUN mkdir -p /var/www/html/imagenes/socios /var/www/html/imagenes/noticias /var/www/html/imagenes/productos \
    && chown -R www-data:www-data /var/www/html/imagenes \
    && chmod -R 775 /var/www/html/imagenes

EXPOSE 80
