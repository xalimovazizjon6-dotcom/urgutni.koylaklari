FROM php:8.2-apache

# SQLite, PostgreSQL (Neon) va MySQL PDO drayverlarini o'rnatish
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_pgsql pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Apache konfiguratsiyasi (.htaccess ishlashi va index.php birinchi ochilishi uchun)
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && echo "DirectoryIndex index.php index.html" > /etc/apache2/conf-available/dirindex.conf \
    && a2enconf dirindex

WORKDIR /var/www/html
COPY . /var/www/html/

# SQLite ma'lumotlar papkasini tayyorlash
RUN mkdir -p /var/www/html/data \
    && chown -R www-data:www-data /var/www/html/data \
    && chmod -R 775 /var/www/html/data

# Render avtomatik beradigan $PORT ga moslash
EXPOSE 8080
CMD sh -c 'PORT=${PORT:-8080}; sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf; sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf; apache2-foreground'
