#!/bin/bash
set -euo pipefail
umask 077
: "${CPANEL_HOST:?Set CPANEL_HOST}" "${CPANEL_USER:?Set CPANEL_USER}" "${CPANEL_SSH_KEY:?Set CPANEL_SSH_KEY}" "${CPANEL_KNOWN_HOSTS:?Set CPANEL_KNOWN_HOSTS}"
[[ $CPANEL_HOST =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ && $CPANEL_USER =~ ^[a-zA-Z0-9_]+$ && $CPANEL_PORT =~ ^[0-9]+$ ]]
[[ $MODE == stage || $MODE == publish ]]
release="${GITHUB_RUN_ID}-${GITHUB_RUN_ATTEMPT}"
[[ $release =~ ^[0-9]+-[0-9]+$ ]]
keys=$(mktemp -d)
trap 'rm -f "$keys/id" "$keys/hosts"; rmdir "$keys"' EXIT
printf '%s\n' "$CPANEL_SSH_KEY" > "$keys/id"
printf '%s\n' "$CPANEL_KNOWN_HOSTS" > "$keys/hosts"
unset CPANEL_SSH_KEY CPANEL_KNOWN_HOSTS
remote=(ssh -T -p "$CPANEL_PORT" -i "$keys/id" -o IdentitiesOnly=yes -o BatchMode=yes
  -o StrictHostKeyChecking=yes -o "UserKnownHostsFile=$keys/hosts" -o ConnectTimeout=20 "$CPANEL_USER@$CPANEL_HOST")
archive=deploy/lechox-mysql-cpanel.zip
digest=$(sha256sum "$archive" | cut -d' ' -f1)
"${remote[@]}" "umask 077 && mkdir -p lechox-releases && mkdir lechox-releases/$release && cat > lechox-releases/$release/site.zip" < "$archive"
"${remote[@]}" "bash -s -- $release $MODE $digest" < deploy/publish.sh
