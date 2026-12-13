# Build context: repository root
FROM ghcr.io/sylius/sylius-php:8.4-alpine AS vendor
WORKDIR /srv/sylius
ENV APP_ENV=prod APP_DEBUG=0
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY . .
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --optimize-autoloader
# Install bundle assets as real files so the separate Nginx image can serve
# them without a vendor/ mount or Symfony bootstrapping in a CMS environment.
RUN mkdir -p public/bundles \
    && cp -a vendor/api-platform/symfony/Bundle/Resources/public public/bundles/apiplatform \
    && cp -a vendor/babdev/pagerfanta-bundle/public public/bundles/babdevpagerfanta \
    && cp -a vendor/willdurand/js-translation-bundle/Resources/public public/bundles/bazingajstranslation \
    && cp -a vendor/sylius/sylius/src/Sylius/Bundle/CoreBundle/Resources/public public/bundles/syliuscore \
    && cp -a vendor/sylius/sylius/src/Sylius/Bundle/UiBundle/Resources/public public/bundles/syliusui \
    && cp -a vendor/emileperron/tinymce-bundle/public public/bundles/tinymce \
    && cp -a vendor/agence-adeliom/sylius-easy-crud-plugin/Resources/public public/bundles/syliuseasycrudplugin \
    && cp -a vendor/agence-adeliom/sylius-happy-cms-plugin/Resources/public public/bundles/syliushappycmsplugin \
    && php scripts/ci/assert-happy-bundle-assets.php public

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
RUN mkdir -p var/cache var/log var/happy-cms-media public/media && chown -R www-data:www-data var public/media
USER www-data
