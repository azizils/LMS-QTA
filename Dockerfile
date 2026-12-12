FROM dunglas/frankenphp:php8.3

WORKDIR /app

RUN install-php-extensions mysqli pdo pdo_mysql

COPY . /app

EXPOSE 80

CMD ["frankenphp", "php-server", "--root", "/app", "--listen", ":80"]
