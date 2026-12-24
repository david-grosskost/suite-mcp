#!/usr/bin/env bash
# After a git pull: rebuilds the image, installs the dependencies of the lock
# file and recreates the containers (which run the new migrations).
#
# @usage make app@update
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

load_env app@update
require_env_file app@update

# A new value each day: the Dockerfile layer that applies the Debian security
# updates is rebuilt (compose.production.yaml passes it to the build).
SECURITY_REFRESH="$(date +%F)" compose build --pull

if [ "$APP_ENV" = local ]; then
  # In production, the dependencies are built into the image.
  "$SCRIPTS/composer/install.sh"
fi
"$SCRIPTS/app/start.sh"
if [ "$APP_ENV" = local ]; then
  # Laravel Boost: guidelines in CLAUDE.md and skills in .claude/skills, from .ai/.
  in_app php artisan boost:update --no-discover
fi
