#!/usr/bin/env bash
# Checks the connection to SuiteCRM and tells what to fix: settings, instance
# reachable, API keys present, OAuth client accepted. Never shows a secret.
#
# @usage make crm@check
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

load_env crm@check
require_env_file crm@check
in_app php artisan crm:check
