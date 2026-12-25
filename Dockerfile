FROM php:8.6.1-apache-bookworm AS php-base
RUN set -eux; \
    sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources; \
    apt-get update; \
    apt-get install -y --no-install-recommends libjpeg62-turbo-dev libonig-dev libpng-dev libwebp-dev libpq-dev sqlite3 unzip; \
    docker-php-ext-configure gd --with-jpeg --with-webp; \
    docker-php-ext-install -j2 gd mbstring pdo_pgsql; \
    rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html

FROM php-base AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader --no-plugins
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts --no-plugins

FROM node:24-bookworm-slim AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY . .
COPY --from=dependencies /var/www/html/vendor/livewire/livewire/dist/ vendor/livewire/livewire/dist/
RUN npm run build

FROM php-base AS app
COPY --from=dependencies /var/www/html/ ./
COPY --from=assets /build/public/build/ public/build/
COPY --chmod=755 scripts/backup.sh /usr/local/bin/pos-backup
COPY --chmod=755 scripts/restore.sh /usr/local/bin/pos-restore
RUN set -eux; \
    cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    printf '%s\n' 'expose_php=Off' 'upload_max_filesize=5M' 'post_max_size=10M' \
      'opcache.validate_timestamps=0' 'date.timezone=Asia/Jakarta' > "$PHP_INI_DIR/conf.d/pos.ini"; \
    a2enmod rewrite; a2dismod status; \
    echo 'Listen 8080' > /etc/apache2/ports.conf; \
    printf '%s\n' 'ServerName localhost' 'ServerTokens Prod' 'ServerSignature Off' \
      '<VirtualHost *:8080>' 'DocumentRoot /var/www/html/public' \
      '<Directory /var/www/html/public>' 'AllowOverride All' 'Options -Indexes' 'Require all granted' '</Directory>' \
      'CustomLog /proc/self/fd/1 "%m %>s %D"' '</VirtualHost>' > /etc/apache2/sites-available/000-default.conf; \
    chmod -R a+rX .; chown root:root .; \
    mkdir -p bootstrap/cache storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs /var/www/data; \
    chown -R www-data:www-data bootstrap/cache storage /var/www/data
USER www-data
RUN php artisan package:discover
EXPOSE 8080
HEALTHCHECK --start-period=15s --interval=20s --timeout=5s --retries=3 \
    CMD curl -fsS --max-time 4 http://127.0.0.1:8080/up >/dev/null || exit 1
CMD ["flock", "-Fn", "/var/www/data/pos.lock", "apache2-foreground"]
