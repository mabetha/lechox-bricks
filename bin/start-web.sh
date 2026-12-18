#!/bin/sh
set -eu

# Compose restart can start both containers before MySQL is ready.
attempt=0
until php -r 'require "app/db.php"; try { database(); } catch (PDOException $e) { exit(1); }'; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 300 ]; then
        echo "MySQL is unavailable. Check the database service and credentials." >&2
        exit 1
    fi
    sleep 1
done

php bin/setup.php
exec apache2-foreground
