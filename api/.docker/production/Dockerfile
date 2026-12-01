# Imagem de produção da API: nginx + php-fpm no mesmo contêiner (papel "api"),
# reaproveitada pelo worker, pelo agendador e pela migração com outro comando.
# Build a partir de api/:  docker build -f .docker/production/Dockerfile .
# Compilada no Mac e enviada por SSH (scripts/publicar-vps.sh): a VPS não compila.

FROM composer:2.8 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM php:8.4-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
        nginx supervisor curl unzip \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libonig-dev libpq-dev libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql mbstring exif pcntl bcmath gd sockets opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/pear /var/lib/apt/lists/* \
    && rm -f /etc/nginx/sites-enabled/default

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY .docker/production/php.ini $PHP_INI_DIR/conf.d/zz-contabil.ini
COPY .docker/production/php-fpm.conf /usr/local/etc/php-fpm.d/zz-contabil.conf
COPY .docker/production/nginx.conf /etc/nginx/conf.d/contabil.conf
COPY .docker/production/supervisord.conf /etc/supervisor/conf.d/contabil.conf
COPY .docker/production/entrypoint.sh /usr/local/bin/entrypoint
COPY .docker/production/start.sh /usr/local/bin/start

# A1 em .pfx com cifras antigas (D10): o mesmo provedor "legacy" do desenvolvimento.
COPY .docker/php/openssl-legado.cnf /usr/local/etc/openssl-legado.cnf
ENV OPENSSL_CONF=/usr/local/etc/openssl-legado.cnf

WORKDIR /app
COPY --from=vendor /app /app

# Sem .env: tudo vem do ambiente do contêiner. Descoberta de pacotes sem os de desenvolvimento.
RUN rm -rf .env tests storage/logs/*.log bootstrap/cache/*.php \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod +x /usr/local/bin/entrypoint /usr/local/bin/start

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 CMD curl -fsS http://127.0.0.1/up || exit 1
ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
