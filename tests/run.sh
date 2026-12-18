#!/bin/sh
set -eu
if [ "${DB_NAME:-}" != "lechox_test" ]; then
    echo "Run in the isolated compose.test.yaml stack." >&2
    exit 1
fi
php -r 'foreach (["app","public","views","tests","bin","deploy"] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
        if ($file->getExtension()==="php") token_get_all(file_get_contents($file->getPathname()),TOKEN_PARSE);
    }
}'
php -r 'require "app/db.php"; for ($i=0;$i<300;$i++) {
    try { database(); exit(0); } catch (PDOException $e) { sleep(2); }
} fwrite(STDERR,"Database readiness timed out.\n"); exit(1);'
php tests/operations.php
php bin/setup.php
php tests/http.php
