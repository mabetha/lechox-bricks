#!/bin/bash
# Runs in the cPanel account. Keep every release and backup outside public_html.
set -euo pipefail
umask 077
[[ $1 =~ ^[0-9]+-[0-9]+$ && $3 =~ ^[a-f0-9]{64}$ ]]
[[ $2 == stage || $2 == publish ]]
cd "$HOME/lechox-releases/$1"
printf '%s  site.zip\n' "$3" | sha256sum -c -
unzip -q site.zip
test -f public_html/index.php
test -f lechox-private/app/schema.sql
test ! -e lechox-private/database.php
test ! -e public_html/office/install.php
echo "Staged in ~/lechox-releases/$1"
if [[ $2 == stage ]]; then exit 0; fi
private="$HOME/lechox-private"
web="$HOME/public_html"
if [[ ! -f $private/database.php || ! -f $private/.allow-deploy || -L $private || -L $web ]]; then
    echo 'Complete the private installation and enable deployments first.' >&2
    exit 1
fi
if [[ -f $web/index.php ]] && ! grep -q '/lechox-private' "$web/index.php"; then
    echo 'Existing homepage is not the Lechox deployment. Review it before publishing.' >&2
    exit 1
fi
if [[ -e $web/index.html || -e $web/office/install.php ]]; then
    echo 'Review conflicting index.html or office/install.php before publishing.' >&2
    exit 1
fi
if ! cmp -s lechox-private/app/schema.sql "$private/app/schema.sql"; then
    echo 'Schema changed. Back up the database and apply a reviewed migration first.' >&2
    exit 1
fi
php -r 'require "lechox-private/app/db.php"; $db=database(require $argv[1]);
if (!$db->query("SELECT COUNT(*) FROM users WHERE active=1")->fetchColumn()) exit(1);' "$private/database.php"
command -v rsync >/dev/null
mkdir backup
# Only changed files are backed up. Never synchronise credentials or delete host files.
rsync -rtc --backup --backup-dir="$PWD/backup/private" --exclude=/database.php --exclude=/.allow-deploy lechox-private/ "$private/"
umask 022
rsync -rtc --chmod=Du=rwx,Dgo=rx,Fu=rw,Fgo=r --backup --backup-dir="$PWD/backup/public" public_html/ "$web/"
echo "Published release $1. Previous versions of replaced files are in its backup directory."
