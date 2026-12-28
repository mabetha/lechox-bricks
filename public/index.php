<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/app/common.php';
$products = require $root . '/app/products.php';
$photos = require $root . '/app/photos.php';

require $root . '/app/db.php';
require $root . '/app/videos.php';
try {
    $videos = publishedVideos(database());
} catch (PDOException $error) {
    error_log('Homepage videos unavailable: ' . $error->getCode());
    $videos = [];
}

$offers = [];
foreach ($products as $slug => $product) {
    $offers[] = [
        '@type' => 'Offer',
        'name' => $product['name'],
        'url' => 'https://lechoxbricks.co.za/#' . $slug,
    ];
}

foreach (['header', 'intro', 'products', 'about', 'portfolio', 'video', 'contact', 'footer'] as $section) {
    if ($section === 'video' && !$videos) continue;
    if ($section === 'portfolio' && !$photos) continue;
    require "$root/views/site/$section.php";
}
