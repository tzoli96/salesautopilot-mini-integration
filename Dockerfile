FROM php:8.3-apache

# Enable mod_rewrite az URL routing-hoz
RUN a2enmod rewrite

# DocumentRoot átállítása + AllowOverride All engedélyezése
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/src/public|g' \
        /etc/apache2/sites-available/000-default.conf \
    && sed -i 's|AllowOverride None|AllowOverride All|g' \
        /etc/apache2/apache2.conf
