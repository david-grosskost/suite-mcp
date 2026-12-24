# syntax=docker/dockerfile:1
# Image of suite-mcp: FrankenPHP (Caddy and PHP in one process) serves public/
# over plain HTTP; Traefik (reverse-proxy project) adds HTTPS in front.
#
# Stages:
#   base        PHP and the extensions Laravel needs
#   dev         base + Composer; the code is bind-mounted (compose.local.yaml)
#   build       dev + the code and the production dependencies
#   production  base + the result of build, run without root (compose.production.yaml)

FROM dunglas/frankenphp:1.14-php8.4-trixie AS base

# install-php-extensions ships with the FrankenPHP image. SQLite is built in.
RUN install-php-extensions bcmath intl opcache pcntl zip

# Debian security updates, including those not yet in the FrankenPHP base
# image (fixed by Debian after its last rebuild), as in the SuiteCRM images.
# make app@update sets SECURITY_REFRESH to the day's date: this layer is then
# rebuilt once a day at most, never taken from an older cache.
ARG SECURITY_REFRESH=
RUN echo "Mises à jour de sécurité : ${SECURITY_REFRESH:-cache local}" \
  && apt-get update \
  && apt-get upgrade -y \
  && rm -rf /var/lib/apt/lists/*

# HTTP only, on port 80: no certificate inside the container.
ENV SERVER_NAME=:80

# Prepares the data volume (database, Passport's keys) before serving.
COPY --chmod=755 .docker/entrypoint.sh /usr/local/bin/entrypoint
ENTRYPOINT ["entrypoint"]
# The FrankenPHP image's own command, dropped when ENTRYPOINT changes.
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]

WORKDIR /app

FROM base AS dev

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Everything runs in this image, nothing is installed on the machine.
COPY --from=composer:2.9 /usr/bin/composer /usr/local/bin/composer

# Cache outside the bind-mounted project.
ENV COMPOSER_HOME=/tmp/composer

FROM dev AS build

# Dependencies first: this layer is kept as long as the lock file does not change.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader

# What .dockerignore leaves: no .env, no secret, no local file.
COPY . .
RUN composer dump-autoload --no-dev --optimize

FROM base AS production

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY .docker/production.ini "$PHP_INI_DIR/conf.d/zz-production.ini"

COPY --from=build /app /app

# Runs without root. The code stays read-only: Laravel writes only there and in
# the data volume, Caddy in /data and /config.
RUN mkdir -p /var/lib/suite-mcp \
  && chown -R www-data:www-data storage bootstrap/cache /var/lib/suite-mcp /data /config
USER www-data
