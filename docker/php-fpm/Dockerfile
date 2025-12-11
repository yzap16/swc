FROM php:8.2-fpm

ARG user="yura"

ARG uid=1000

RUN apt update && apt install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    net-tools \
    sudo

RUN apt-get update && apt-get install -y \
    build-essential \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    curl \
    libpq-dev \
    libzip-dev && \
    docker-php-ext-configure gd --with-freetype --with-jpeg && \
    docker-php-ext-install pdo_mysql mbstring zip exif pcntl gd  && \
    apt-get clean && rm -rf /var/lib/apt/lists/*    

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN useradd -m -u ${uid} yura

COPY . /var/www/vhosts

RUN chown -R ${user}:${user} /var/www/vhosts

USER ${user}