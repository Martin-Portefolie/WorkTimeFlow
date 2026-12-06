FROM dunglas/frankenphp:php8.5
WORKDIR /app
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

# Refuse base images without the October 2026 PHP security fixes.
RUN php -r 'exit(version_compare(PHP_VERSION, "8.5.12", ">=") ? 0 : 1);'

RUN install-php-extensions bcmath intl zip pdo_mysql opcache gd
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 1) deps layer
COPY composer.json composer.lock symfony.lock* ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts

# 2) app code
COPY . /app
COPY Caddyfile /etc/frankenphp/Caddyfile

# 3) optimize autoload, but STILL skip scripts here
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts \
 && mkdir -p var/cache var/log \
 && chown -R www-data:www-data var

# 4) entrypoint (handles cache/migrations/assets at container start)
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint
ENTRYPOINT ["/usr/local/bin/app-entrypoint"]
CMD ["frankenphp","run","--config","/etc/frankenphp/Caddyfile"]

# 5) Tailwind and watchman
#RUN apt-get update \
# && apt-get install -y --no-install-recommends watchman \
# && rm -rf /var/lib/apt/lists/*
