<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Johannesburg');

function database(?array $settings = null): PDO
{
    $file = dirname(__DIR__).'/database.php';
    $settings ??= is_file($file) ? require $file : [];
    $host = $settings['host'] ?? (getenv('DB_HOST') ?: 'localhost');
    $name = $settings['database'] ?? (getenv('DB_NAME') ?: 'lechox');
    $port = $settings['port'] ?? (getenv('DB_PORT') ?: '3306');
    $user = $settings['username'] ?? (getenv('DB_USER') ?: 'lechox');
    $password = $settings['password'] ?? getenv('DB_PASSWORD');
    $db = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $db->exec("SET time_zone = '+02:00', SESSION div_precision_increment = 12");
    $db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    return $db;
}

function query(PDO $db, string $sql, array $values = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function insertId(PDO $db, string $sql, array $values): int
{
    query($db, $sql, $values);
    return (int)$db->lastInsertId();
}
