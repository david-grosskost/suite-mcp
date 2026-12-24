#!/usr/bin/env bash
# Entry point of the image. In production, caches the configuration (read from
# the container's environment), the routes and the views. Before the web server
# starts, creates or updates the database and Passport's keys in the data
# volume. Then runs the command.
set -euo pipefail

if [ "${APP_ENV:-local}" = production ]; then
  php artisan optimize --quiet
fi

# Only the web server prepares the volume: the scheduler waits for it. In local,
# vendor/ is empty until make composer@install.
if [ "${1:-}" = frankenphp ] && [ -f vendor/autoload.php ]; then
  php artisan data:prepare
fi

exec "$@"
