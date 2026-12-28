<?php
declare(strict_types=1);

function request(string $path, int $status = 200, string $method = 'GET'): string
{
    $context = stream_context_create(['http'=>['ignore_errors'=>true,'method'=>$method]]);
    $body = file_get_contents("http://localhost$path", false, $context);
    if (!str_contains($http_response_header[0], " $status ")) {
        throw new RuntimeException("$path: ".$http_response_header[0]);
    }
    if ($path === '/office/' && $method === 'GET' &&
        !in_array('referrer-policy: same-origin', array_map('strtolower', $http_response_header), true)) {
        throw new RuntimeException('Office images need a same-origin referrer for cPanel');
    }
    return $body;
}

$html = request('/');
foreach (['videos'=>'YA39P3Ya07M','shorts'=>'dNhYUfghuC8'] as $group=>$id) {
    if (!preg_match('~<section class="video-group" aria-labelledby="'.$group.'">(.*?)</section>~s', $html, $section)
        || !str_contains($section[1], 'youtube-nocookie.com/embed/'.$id)
        || !str_contains($section[1], 'class="video-grid"')
        || str_contains($section[1], 'embed/'.($group === 'videos' ? 'dNhYUfghuC8' : 'YA39P3Ya07M'))) {
        throw new RuntimeException("Incorrect homepage $group grid");
    }
}
preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches);
json_decode($matches[1],true,512,JSON_THROW_ON_ERROR);
preg_match_all('~(?:href|src)="((?:img|fonts|css|js)/[^"]+)"~', $html, $assets);
foreach ($assets[1] as $file) request('/'.$file);
if (substr_count($html,'<article ') !== 3 || substr_count($html,'href="img/portfolio/fullsize/') !== 8) {
    throw new RuntimeException('Check public catalog and portfolio');
}
if (!str_contains(request('/office/'), 'Staff sign in')) throw new RuntimeException('Sign-in missing');
request('/office/',403,'POST');
request('/.env',404);
request('/app/schema.sql',404);
echo "Public page, assets, sign-in, CSRF and web root checks passed.\n";
