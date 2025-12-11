# Usar una imagen base de PHP con Apache
FROM php:8.2-apache

# Instalar la extensión MySQLi (necesaria para la conexión a la DB)
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Eliminar el contenido predeterminado y copiar tu código
RUN rm -rf /var/www/html
COPY . /var/www/html/

# Establecer permisos
RUN chown -R www-data:www-data /var/www/html
EXPOSE 80
