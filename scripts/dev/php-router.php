<?php

declare(strict_types=1);

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$public = __DIR__ . '/../../public';
$target = realpath($public . $uri);

if ($target && str_starts_with($target, realpath($public)) && is_file($target)) {
    return false;
}

require $public . '/index.php';
