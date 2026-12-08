# ============================================================
# Dockerfile - AUTORA (PHP + Apache)
# Image dasar: php:8.2-apache (PHP dan web server Apache sudah ada di dalamnya)
# ============================================================
FROM php:8.2-apache

# 1) Pasang ekstensi mysqli agar PHP bisa terhubung ke MySQL
RUN docker-php-ext-install mysqli

# 2) Pakai konfigurasi PHP mode produksi + batasi ukuran upload (bukti transfer)
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf "upload_max_filesize=3M\npost_max_size=4M\nexpose_php=Off\n" > "$PHP_INI_DIR/conf.d/app.ini"

# 3) Hilangkan warning "ServerName" milik Apache
RUN echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername

# 4) Salin source code aplikasi ke folder web Apache
COPY src/ /var/www/html/

# 5) Folder bukti transfer ada DI LUAR folder web (/var/www/html),
#    sehingga file tidak bisa diakses langsung lewat URL. Folder ini dipasang sebagai VOLUME.
ENV UPLOAD_DIR=/var/www/uploads
RUN mkdir -p /var/www/uploads /var/www/html/uploads/mobil \
 && chown -R www-data:www-data /var/www/uploads /var/www/html

EXPOSE 80
