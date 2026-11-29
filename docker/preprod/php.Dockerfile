# Build context: repository root
FROM ghcr.io/sylius/sylius-php:8.4-alpine AS vendor
WORKDIR /srv/sylius
ENV APP_ENV=prod APP_DEBUG=0
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY . .
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --optimize-autoloader

FROM node:22-alpine AS assets
WORKDIR /srv/sylius
COPY --from=vendor /srv/sylius /srv/sylius
# Use the committed Yarn v1 lockfile; npm 10 fails resolving Sylius file: dependencies.
RUN yarn --version \
    && yarn install --frozen-lockfile --non-interactive \
    && yarn build:prod

FROM ghcr.io/sylius/sylius-php:8.4-alpine
USER root
WORKDIR /srv/sylius
RUN apk add --no-cache poppler-utils ghostscript $PHPIZE_DEPS \
    && docker-php-ext-install pcntl ftp \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS
COPY --from=vendor /srv/sylius /srv/sylius
COPY --from=assets /srv/sylius/public/build /srv/sylius/public/build
# Ship the freshly compiled YoowiiTheme assets, not only the versioned source files.
COPY --from=assets /srv/sylius/public/themes/yoowii-theme /srv/sylius/public/themes/yoowii-theme
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/zz-uploads.ini
ENV APP_ENV=prod APP_DEBUG=0
RUN mkdir -p var/cache var/log public/media && chown -R www-data:www-data var public/media
USER www-data
