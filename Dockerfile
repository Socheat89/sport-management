FROM php:8.2-apache

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    libxml2-dev \
    libonig-dev \
    libicu-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        pdo_mysql \
        mysqli \
        zip \
        mbstring \
        xml \
        intl \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache modules
RUN a2enmod rewrite headers

# Configure Apache DocumentRoot to /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n\tOptions Indexes FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/public-dir.conf \
    && a2enconf public-dir

# Configure PHP settings
RUN printf "date.timezone = Asia/Phnom_Penh\n\
upload_max_filesize = 20M\n\
post_max_size = 25M\n\
memory_limit = 256M\n\
display_errors = Off\n\
log_errors = On\n\
error_log = /var/www/html/public/error.log\n" > /usr/local/etc/php/conf.d/custom.ini

WORKDIR /var/www/html
COPY . /var/www/html

# Ensure writable directories for uploads and logs
RUN mkdir -p /var/www/html/app/uploads/qr /var/www/html/logs \
    && touch /var/www/html/public/error.log /var/www/html/app/debug.log \
    && chown -R www-data:www-data /var/www/html/app/uploads /var/www/html/logs /var/www/html/public/error.log /var/www/html/app/debug.log \
    && chmod -R 755 /var/www/html/app/uploads /var/www/html/logs

EXPOSE 80
