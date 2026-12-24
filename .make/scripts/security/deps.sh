#!/usr/bin/env bash
# Fails if a PHP dependency has a known vulnerability (composer audit,
# Packagist advisories). Abandoned packages are reported, never failed. The CI
# runs it too.
#
# @usage make security@deps
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

load_env security@deps
in_app composer audit --locked --abandoned=report --no-interaction
