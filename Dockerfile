# Dockerfile de deploy (Railway) — a raiz do monorepo é o contexto.
# Constrói a API Laravel (api/) para hospedagem. O front (web/) vai na Vercel.
FROM php:8.2-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
      git unzip libzip-dev libonig-dev \
    && docker-php-ext-install pdo pdo_mysql mbstring bcmath zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY api/ ./

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && mkdir -p storage/framework/sessions storage/framework/views \
                storage/framework/cache storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

ENV APP_ENV=production
EXPOSE 8080

CMD php artisan config:clear \
    && php artisan migrate --force \
    && php artisan db:seed --class=DemoSeeder --force \
    && php artisan serve --host=0.0.0.0 --port=${PORT:-8080}
