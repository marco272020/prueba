FROM php:8.4-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends mariadb-server git && rm -rf /var/lib/apt/lists/* \
 && docker-php-ext-install pdo_mysql bcmath
