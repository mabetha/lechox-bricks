#!/bin/bash
set -eu
cd "$(dirname "$0")/.."
umask 077
if [ ! -f database.php ]; then
    read -rp 'Full cPanel database name: ' database
    read -rp 'Full database username: ' username
    read -rsp 'Database password: ' password
    echo
    printf '%s\n' "$database" "$username" "$password" "${DB_HOST:-localhost}" "${DB_PORT:-3306}" | php bin/configure.php
    unset password
fi
read -rp 'First administrator email: ' email
read -rsp 'New administrator password (12–72 bytes): ' admin
echo
read -rsp 'Confirm administrator password: ' confirm
echo
if [ "$admin" != "$confirm" ]; then
    echo 'Passwords do not match. Run the installer again.' >&2
    exit 1
fi
printf '%s\n' "$admin" | php bin/setup.php "$email"
