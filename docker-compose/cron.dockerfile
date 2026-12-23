FROM php:8.3-fpm-alpine

RUN docker-php-ext-install pdo pdo_mysql bcmath exif

COPY docker-compose/crontab /etc/crontabs/root

CMD ["crond", "-f"]
