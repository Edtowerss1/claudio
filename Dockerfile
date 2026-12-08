FROM node:22-bookworm-slim AS node

FROM dunglas/frankenphp:1-php8.4-trixie AS php-base

RUN install-php-extensions \
    pdo_pgsql \
    redis \
    opcache \
    pcntl

ENV OCTANE_SERVER=frankenphp

WORKDIR /app

FROM php-base AS build
RUN install-php-extensions zip

COPY --from=node /usr/local/ /usr/local/
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY . .

RUN composer install \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-dev

RUN npm ci \
    && npm run build \
    && rm -rf node_modules

FROM php-base AS runtime

WORKDIR /app

COPY --from=build /app /app

EXPOSE 8000

CMD ["php", "artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8000"]
