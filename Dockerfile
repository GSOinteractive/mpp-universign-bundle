ARG PHP_IMAGE_VERSION="php:8.3.2"
ARG PHP_BASE_IMAGE="eu.gcr.io/gsoi-build/${PHP_IMAGE_VERSION}"

ARG MYSQL_ENABLED=0
ARG OPCACHE_ENABLED=0
ARG OPCACHE_PRELOAD_ENABLED=0
ARG POSTGRESQL_ENABLED=0
ARG REDIS_ENABLED=0
ARG XDEBUG_ENABLED=1

ARG TARGET_ENV
ARG COMPOSER_NO_DEV

# ------------
# BUILDER PROD
# ------------

FROM ${PHP_BASE_IMAGE} AS builder

ARG TARGET_ENV
ARG COMPOSER_NO_DEV
ARG REVISION

ENV APP_ENV=$TARGET_ENV
ENV COMPOSER_NO_DEV=$COMPOSER_NO_DEV
ENV REVISION=$REVISION

COPY . /var/www

RUN --mount=type=secret,id=composer_token,env=COMPOSER_AUTH --mount=type=cache,id=composer,target=/root/.composer/cache <<EOR
    set -e
    composer config disable-tls false
    php -d memory_limit=-1 $(which composer) install --no-interaction --no-progress --optimize-autoloader --prefer-dist --no-scripts
EOR

# ------------
# BUILDER PROD
# ------------

FROM builder AS builder_prod

# ---------------
# BUILDER STAGING
# ---------------

FROM builder AS builder_staging

# ------------
# BUILDER TEST
# ------------

FROM builder AS builder_test

# -----------
# BUILDER DEV
# -----------

FROM ${PHP_BASE_IMAGE} AS builder_dev

# -------
# DEFAULT
# -------

FROM builder_${TARGET_ENV} AS app
