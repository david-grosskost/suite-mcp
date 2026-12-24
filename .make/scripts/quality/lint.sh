#!/usr/bin/env bash
# Checks the code without changing it: Dockerfile (hadolint), PHP style
# (Pint) and shell scripts (shellcheck). All checks run, so every problem is shown at once. The CI
# runs the same command.
#
# @usage make quality@lint
set -uo pipefail
. "$(dirname "$0")/../lib.sh"

load_env quality@lint
failed=0

while IFS= read -r dockerfile; do
  run docker run --rm -v "$(host_pwd):/app" -w /app "$HADOLINT_IMAGE" \
    hadolint "$dockerfile" || failed=1
done < <(git ls-files --cached --others --exclude-standard '*Dockerfile*')

in_app vendor/bin/pint --test || failed=1
# Installs the pinned shellcheck if missing, then lints every script.
"$SCRIPTS/git/shellcheck.sh" >/dev/null || failed=1
mapfile -t scripts < <(git ls-files --cached --others --exclude-standard -- '*.sh' .githooks)
run "$(tool shellcheck)" "${scripts[@]}" || failed=1

if [ "$failed" = 0 ]; then
  info "Qualité : aucun problème."
else
  info "Qualité : problèmes à corriger (le style se corrige avec « make quality@fix »)."
fi
exit "$failed"
