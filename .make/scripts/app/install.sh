#!/usr/bin/env bash
# Installs suite-mcp from scratch. Safe to re-run: done steps are skipped.
# Creates .env from .env.example (name, address, key), builds the image,
# installs the PHP dependencies and starts the containers, which create the
# database and Passport's keys. In production, the dependencies are built into
# the image.
#
# @usage make app@install
# @usage make app@install APP_ENV=production APP_SLUG=mcp-client \
#          APP_HOST=mcp-client.example.com SUITECRM_URL=https://client.example.com
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

# Settings given on the command line, before load_env reads the .env.
given_slug="${APP_SLUG:-}" given_host="${APP_HOST:-}" given_crm="${SUITECRM_URL:-}"

load_env app@install

if [ ! -f "$ENV_FILE" ]; then
  if [ "$APP_ENV" = production ] \
    && { [ -z "$given_slug" ] || [ -z "$given_host" ] || [ -z "$given_crm" ]; }; then
    die "app@install : préciser le nom, l'adresse et le SuiteCRM, ex. « make app@install APP_ENV=production APP_SLUG=mcp-client APP_HOST=mcp-client.exemple.fr SUITECRM_URL=https://client.exemple.fr »"
  fi
  if [ -n "$given_slug" ] && [[ ! $given_slug =~ ^[a-z0-9][a-z0-9-]*$ ]]; then
    die "app@install : APP_SLUG n'accepte que des minuscules, des chiffres et des tirets (« $given_slug »)"
  fi
fi

"$SCRIPTS/app/check.sh"

if [ ! -f "$ENV_FILE" ]; then
  run cp "$ENV_EXAMPLE" "$ENV_FILE"
  if [ "$APP_ENV" = production ]; then
    set_env_value "$ENV_FILE" APP_ENV production
    set_env_value "$ENV_FILE" APP_DEBUG false
    # Logs read with make app@logs.
    set_env_value "$ENV_FILE" LOG_STACK stderr
    # The Docker name of the local SuiteCRM means nothing here.
    set_env_value "$ENV_FILE" SUITECRM_INTERNAL_URL ""
  fi
  if [ -n "$given_slug" ]; then set_env_value "$ENV_FILE" APP_SLUG "$given_slug"; fi
  if [ -n "$given_host" ]; then set_env_value "$ENV_FILE" APP_HOST "$given_host"; fi
  if [ -n "$given_crm" ]; then set_env_value "$ENV_FILE" SUITECRM_URL "$given_crm"; fi
  info "$ENV_FILE créé, à ne jamais commiter."
fi

if ! grep -q '^APP_KEY=base64:' "$ENV_FILE"; then
  # Same format as artisan key:generate, which cannot write in production.
  set_env_value "$ENV_FILE" APP_KEY "base64:$(openssl rand -base64 32)"
fi
# Holds secrets: for its owner only.
chmod 600 "$ENV_FILE"
load_env app@install

if [ "$APP_ENV" = local ]; then
  "$SCRIPTS/git/hooks.sh"
fi

compose build

if [ "$APP_ENV" = local ]; then
  "$SCRIPTS/composer/install.sh"
fi

"$SCRIPTS/app/start.sh"

if [ "$APP_ENV" = local ]; then
  # Laravel Boost: guidelines in CLAUDE.md and skills in .claude/skills, from .ai/.
  in_app php artisan boost:update --no-discover
fi

info "Étape suivante : créer le client OAuth dans SuiteCRM (docs/suitecrm.md), puis « make crm@check »."
