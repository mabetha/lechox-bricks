#!/bin/bash
# Exercise the actual file transfers inside a disposable cPanel home.
set -euo pipefail
sandbox=$(mktemp -d)
trap 'rm -rf "$sandbox"' EXIT
export HOME="$sandbox"
mkdir -p "$HOME/public_html" "$HOME/bin"
export PATH="$HOME/bin:$PATH"
if ! command -v sha256sum >/dev/null; then
    printf '%s\n' '#!/bin/sh' 'exec shasum -a 256 "$@"' > "$HOME/bin/sha256sum"
    chmod +x "$HOME/bin/sha256sum"
fi
# Database connectivity is covered separately by the PHP integration tests.
printf '%s\n' '#!/bin/sh' 'test -f "$3"' > "$HOME/bin/php"
chmod +x "$HOME/bin/php"
archive=deploy/lechox-mysql-cpanel.zip
digest=$(sha256sum "$archive" | cut -d' ' -f1)
run_release() {
    mkdir -p "$HOME/lechox-releases/$1"
    cp "$archive" "$HOME/lechox-releases/$1/site.zip"
    bash deploy/publish.sh "$1" "$2" "$digest"
}
run_release 1-1 stage
test ! -e "$HOME/public_html/index.php"
if run_release 2-1 publish; then exit 1; fi
cp -R "$HOME/lechox-releases/1-1/lechox-private" "$HOME/"
printf 'private' > "$HOME/lechox-private/database.php"
touch "$HOME/lechox-private/.allow-deploy"
printf 'existing site' > "$HOME/public_html/index.php"
if run_release 3-1 publish; then exit 1; fi
grep -q 'existing site' "$HOME/public_html/index.php"
printf 'previous /lechox-private' > "$HOME/public_html/index.php"
touch "$HOME/public_html/.htaccess"
run_release 4-1 publish
cmp "$HOME/public_html/index.php" "$HOME/lechox-releases/4-1/public_html/index.php"
grep -q 'previous /lechox-private' "$HOME/lechox-releases/4-1/backup/public/index.php"
grep -q private "$HOME/lechox-private/database.php"
test -f "$HOME/public_html/.htaccess"
test ! -e "$HOME/public_html/database.php"
echo 'Staging, guards, backups and publishing checks passed.'
