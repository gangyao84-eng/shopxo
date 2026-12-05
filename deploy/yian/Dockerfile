FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev libfreetype6-dev libzip-dev libonig-dev libxml2-dev libcurl4-openssl-dev libicu-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 gd pdo_mysql mysqli mbstring zip curl intl bcmath opcache dom simplexml xml xmlreader xmlwriter \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY . /opt/yian-source/
COPY deploy/yian/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/yian/php.ini /usr/local/etc/php/conf.d/yian.ini
COPY deploy/yian/entrypoint.sh /usr/local/bin/yian-entrypoint
RUN chmod 0755 /usr/local/bin/yian-entrypoint
ENTRYPOINT ["/usr/local/bin/yian-entrypoint"]
CMD ["apache2-foreground"]
