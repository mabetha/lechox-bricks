<?php
declare(strict_types=1);

// Installed only in ~/lechox-private/bin. Read credentials from the private shell prompt.
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/app/db.php';
if (!extension_loaded('pdo_mysql')) throw new RuntimeException('Enable pdo_mysql for PHP 8.3.');
$settings = [];
foreach (['database','username','password','host','port'] as $key) {
    $value = rtrim((string)fgets(STDIN), "\r\n");
    if ($value === '') throw new RuntimeException("Missing $key.");
    $settings[$key] = $value;
}
if (!preg_match('/^[a-zA-Z0-9_.-]+$/D', $settings['database']) ||
    !preg_match('/^[a-zA-Z0-9_.:-]+$/D', $settings['host']) ||
    !ctype_digit($settings['port'])) throw new RuntimeException('Check the database name, host and port.');

try {
    $db = database($settings);
    $version = $db->query('SELECT VERSION()')->fetchColumn();
    echo "Connected to $version.\n";
    $db->query('WITH RECURSIVE series AS (SELECT 1 AS n UNION ALL SELECT n+1 FROM series WHERE n<2) SELECT n FROM series')->fetchAll();
    if ($db->query('SHOW TABLES')->fetchColumn() !== false) {
        throw new RuntimeException('Please use a new, empty database.');
    }
} catch (PDOException $error) {
    fwrite(STDERR, "Connection or compatibility check failed. Verify the database, user, server version and password. SQLSTATE ".$error->getCode()."\n");
    exit(1);
}

umask(0077);
$path = dirname(__DIR__).'/database.php';
$file = @fopen($path, 'x');
if (!$file) throw new RuntimeException('Cannot create database.php. Check for an existing configuration.');
$content = "<?php\nreturn ".var_export($settings, true).";\n";
if (fwrite($file, $content) !== strlen($content)) throw new RuntimeException('Could not write all settings.');
fclose($file);
echo "Private configuration saved.\n";
