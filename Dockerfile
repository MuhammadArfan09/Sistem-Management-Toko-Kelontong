
FROM dunglas/frankenphp:1-php8.4-alpine AS php-base

WORKDIR /app

RUN install-php-extensions curl mbstring zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Install dependency PHP
FROM php-base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader

# Build CSS dan Chart.js
FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
COPY resources ./resources
COPY public ./public

RUN npm ci --no-audit --no-fund \
    && npm run build:css

# Image aplikasi
FROM php-base AS runtime

COPY . .

COPY --from=vendor /app/vendor ./vendor

COPY --from=assets /app/public/assets/css/app.css ./public/assets/css/app.css

COPY --from=assets /app/public/assets/vendor/chart.umd.js ./public/assets/vendor/chart.umd.js

COPY Caddyfile /etc/caddy/Caddyfile

RUN mkdir -p storage/logs storage/locks storage/ratelimit storage/backups \
    && chmod -R 0775 storage

ENV APP_ENV=production
ENV APP_DEBUG=false
ENV PORT=80

EXPOSE 80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
