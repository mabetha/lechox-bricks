<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/app/common.php';
$products = require $root . '/app/products.php';
$photos = require $root . '/app/photos.php';

$offers = [];
foreach ($products as $slug => $product) {
    $offers[] = [
        '@type' => 'Offer',
        'name' => $product['name'],
        'url' => 'https://lechoxbricks.co.za/#' . $slug,
    ];
}

foreach (['header', 'intro', 'products', 'about', 'portfolio', 'contact', 'footer'] as $section) {
    if ($section === 'portfolio' && !$photos) continue;
    require "$root/views/site/$section.php";
}
