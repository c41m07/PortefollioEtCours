FROM php:8.4-fpm-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libonig-dev \
    && docker-php-ext-install -j2 intl mbstring pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
COPY local.ini /usr/local/etc/php/conf.d/portfolio-local.ini
WORKDIR /app
