# Imagen base: PHP 8.2 con Apache
FROM php:8.2-apache

# Entorno por defecto (se puede sobrescribir en tiempo de despliegue)
ARG APP_ENV=production
ENV APP_ENV=${APP_ENV}

# Instalar extensiones necesarias
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Habilitar mod_rewrite
RUN a2enmod rewrite

# Copiar aplicación
COPY . /var/www/html/

# Configurar permisos
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Crear carpetas de subidas y logs
RUN mkdir -p /var/www/html/08_publico/subidas/perfiles \
    /var/www/html/08_publico/subidas/general \
    /var/www/html/09_registros \
    && chown -R www-data:www-data /var/www/html/08_publico/subidas \
    /var/www/html/09_registros \
    && chmod -R 777 /var/www/html/08_publico/subidas \
    /var/www/html/09_registros

# Directorio para el socket de Cloud SQL
RUN mkdir -p /cloudsql && chown www-data:www-data /cloudsql && chmod 775 /cloudsql

# Configurar Apache para puerto 8080 (requerido por Cloud Run)
RUN sed -i 's/80/8080/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

# Configuración adicional de Apache
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Configurar DocumentRoot para la raíz del proyecto
RUN sed -i 's|/var/www/html|/var/www/html|g' /etc/apache2/sites-available/000-default.conf

# Habilitar .htaccess
RUN echo '<Directory /var/www/html>\n\
    Options Indexes FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' >> /etc/apache2/apache2.conf

# Exponer puerto 8080
EXPOSE 8080

# Iniciar Apache
CMD ["apache2-foreground"]
