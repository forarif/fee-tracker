# Image for the local demo in docker-compose.yml. It runs the API and the queue worker.
FROM php:8.3-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install opcache pcntl pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Packages first, so a code change does not install them again.
# The development packages are included, because the demo data is made with Faker.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader

COPY . .
RUN cp .env.example .env \
    && composer dump-autoload --no-interaction \
    && mkdir /state \
    && chown -R www-data:www-data storage bootstrap/cache /state

USER www-data

ENTRYPOINT ["sh", "docker/start.sh"]
CMD ["php-fpm"]
