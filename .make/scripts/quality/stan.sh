#!/usr/bin/env bash
# Static analysis: PHP with Larastan (level max, phpstan.neon).
#
# @usage make quality@stan
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

load_env quality@stan
in_app vendor/bin/phpstan analyse --memory-limit=1G --no-progress
