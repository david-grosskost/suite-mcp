#!/usr/bin/env bash
# Creates or updates the database tables (pending migrations only) and creates
# Passport's keys if they are missing. The app container does it at each start.
#
# @usage make db@migrate
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

load_env db@migrate
in_app php artisan data:prepare
