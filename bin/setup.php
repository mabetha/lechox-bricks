<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
if (!extension_loaded('pdo_mysql')) exit("Enable the PHP pdo_mysql extension first.\n");
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/operations.php';

$db = database();
$db->exec(file_get_contents(__DIR__ . '/../app/schema.sql'));
foreach (require __DIR__ . '/../app/products.php' as $slug => $product) {
    query($db, 'INSERT INTO stock(product) VALUES(?) ON DUPLICATE KEY UPDATE units=units', [$slug]);
}
echo "Database ready.\n";
if (isset($argv[1])) {
    if ($db->query('SELECT COUNT(*) FROM users')->fetchColumn()) {
        exit("Accounts already exist. Use the admin dashboard.\n");
    }
    $terminal = stream_isatty(STDIN);
    if ($terminal) {
        echo 'New admin password (12–72 bytes): ';
        if (!function_exists('system')) exit('Use a hidden shell prompt piped into setup instead.'.PHP_EOL);
        system('stty -echo', $status);
        if ($status !== 0) exit('Unable to hide terminal input.'.PHP_EOL);
    }
    try {
        $password = rtrim((string)fgets(STDIN), "\r\n");
    } finally {
        if ($terminal) system('stty echo');
    }
    createAccount($db, $argv[1], 'admin', $password);
    echo "\nAdmin created.\n";
}
