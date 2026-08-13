
FROM php:8.2-apache
 
# Extensiones necesarias para el proyecto (openssl y curl ya vienen incluidas en la imagen base)
RUN apt-get update && apt-get install -y \
        libzip-dev \
        libonig-dev \
        unzip \
        git \
    && docker-php-ext-install mbstring \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
 
# Copia todo el proyecto (index.php, transcribir.php, script.js, vendor/, etc.)
COPY . /var/www/html/
 
# Permisos correctos para que Apache pueda leer los archivos
RUN chown -R www-data:www-data /var/www/html
 
# Render usa por defecto el puerto 10000 para los servicios web con Docker
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/:80/:10000/' /etc/apache2/sites-available/000-default.conf
 
EXPOSE 10000
 
CMD ["apache2-foreground"]
