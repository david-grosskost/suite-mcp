#!/usr/bin/env bash
# Runs the automated tests (Pest: tests/Unit and tests/Feature), on an
# in-memory SQLite database (phpunit.xml), four at a time. SuiteCRM is always simulated.
#
# @usage make test@unit
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

load_env test@unit
in_app php artisan test --compact --parallel --processes=4
