#!/usr/bin/env bash
# Opens the MCP inspector on the local instance: a page to sign in, list the
# tools and call them by hand. Runs in a container; Ctrl+C stops it.
#
# In a container, *.dev.localhost is the container itself and mkcert's
# authority is unknown: the inspector is given the address of this computer and
# that authority, so that TLS stays checked.
#
# It can start programs: it must never be reached from elsewhere. "All
# interfaces" is meant inside its container, which is on no shared network; its
# port is only open on 127.0.0.1.
#
# @usage make mcp@inspector
# @usage make mcp@inspector CA_FILE=/path/to/rootCA.pem
set -euo pipefail
. "$(dirname "$0")/../lib.sh"

INSPECTOR_VERSION="2.20.0"
NODE_IMAGE="node:24-slim"

load_env mcp@inspector
require_env_file mcp@inspector
[ "$APP_ENV" = local ] || die "mcp@inspector : seulement en local"

# mkcert's folder: on Windows, then on Linux.
ca_folder="${LOCALAPPDATA:+$LOCALAPPDATA/mkcert}"
ca_file="${CA_FILE:-${ca_folder:-${XDG_DATA_HOME:-$HOME/.local/share}/mkcert}/rootCA.pem}"
[ -f "$ca_file" ] || die "mcp@inspector : autorité mkcert introuvable ($ca_file). Préciser CA_FILE=… (dossier donné par « mkcert -CAROOT »)"
ca_file="$(cd "$(dirname "$ca_file")" && { pwd -W 2>/dev/null || pwd; })/$(basename "$ca_file")"

info "Dans un instant, ouvrir http://localhost:6274 et activer le serveur https://$APP_HOST/mcp"
info "Ctrl+C pour arrêter."
terminal=()
[ ! -t 0 ] || terminal=(-it)
run docker run --rm "${terminal[@]}" --name "$APP_SLUG-inspector" \
  --add-host "$APP_HOST:host-gateway" \
  -p 127.0.0.1:6274:6274 \
  -v "$ca_file:/ca.pem:ro" -e NODE_EXTRA_CA_CERTS=/ca.pem \
  -e HOST=0.0.0.0 -e DANGEROUSLY_BIND_ALL_INTERFACES=true -e ALLOWED_ORIGINS=http://localhost:6274 -e MCP_AUTO_OPEN_ENABLED=false \
  -v "$APP_SLUG-inspector-npm:/root/.npm" \
  "$NODE_IMAGE" npx -y "@modelcontextprotocol/inspector@$INSPECTOR_VERSION" \
  --transport http --server-url "https://$APP_HOST/mcp"
