#!/usr/bin/env bash
# Fixes what can be fixed automatically: PHP style (Pint). Review the changes before committing.
#
# @usage make quality@fix
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

load_env quality@fix
in_app vendor/bin/pint
