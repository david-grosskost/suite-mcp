#!/usr/bin/env bash
# Drops every table and recreates them, empty: everyone has to sign in again.
# Local only.
#
# @usage make db@fresh
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

load_env db@fresh
[ "$APP_ENV" = local ] || die "db@fresh : réservé au local (APP_ENV=$APP_ENV)"
in_app php artisan migrate:fresh
