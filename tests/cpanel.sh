#!/bin/bash
# Smoke test only in the throwaway compose.test.yaml database.
set -eu
test "$DB_NAME" = lechox_test
test "$DB_HOST" = mysql
target=$(mktemp -d)
php -r '(new PharData("deploy/lechox-mysql-cpanel.zip"))->extractTo($argv[1]);' "$target"
cd "$target"
admin=$(php -r 'echo bin2hex(random_bytes(20));')
printf '%s\n' "$DB_NAME" "$DB_USER" "$DB_PASSWORD" "admin@example.com" "$admin" "$admin" | bash lechox-private/bin/install.sh
test "$(stat -c %a lechox-private/database.php)" = 600
test ! -e public_html/office/install.php
unset DB_NAME DB_HOST DB_PASSWORD DB_USER
php -r 'require "lechox-private/app/db.php"; $db=database();
if ($db->query("SELECT COUNT(*) FROM users WHERE role=\"admin\"")->fetchColumn()!=1 ||
    $db->query("SELECT COUNT(*) FROM stock WHERE units=0")->fetchColumn()!=3 ||
    $db->query("SELECT COUNT(*) FROM activity")->fetchColumn()!=0) exit(1);'
export HTTPS=on REQUEST_METHOD=GET
php public_html/index.php | grep -q Lechox
php public_html/office/index.php | grep -q 'Staff sign in'
echo 'Packaged setup, empty stock, homepage and staff sign-in passed.'
