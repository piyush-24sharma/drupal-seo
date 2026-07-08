FROM php:8.3-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/drupal11-import-tool/web

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    curl \
    wget \
    vim \
    default-mysql-client \
    libicu-dev \
    libzip-dev \
    libxml2-dev \
    libxslt1-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    libwebp-dev

RUN docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg

RUN docker-php-ext-install \
    gd \
    intl \
    mysqli \
    pdo_mysql \
    zip \
    opcache \
    xsl

RUN a2enmod rewrite headers expires

RUN sed -ri \
    -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/*.conf \
    /etc/apache2/apache2.conf \
    /etc/apache2/conf-available/*.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html/drupal11-import-tool

EXPOSE 80