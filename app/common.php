<?php
declare(strict_types=1);

function e(string|int $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tableTimestamp(string $timestamp): void
{
    $time = new DateTimeImmutable($timestamp);
    echo '<time datetime="'.e($time->format(DATE_ATOM)).'">'.e($time->format('d M Y'))
        .'<small>'.e($time->format('H:i')).'</small></time>';
}

function icon(string $name): void
{
    echo '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-'.e($name).'"/></svg>';
}
