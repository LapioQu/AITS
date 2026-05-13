<?php

declare(strict_types=1);

const APP_ROOT = __DIR__;
const PROJECT_ROOT = __DIR__ . '/..';

session_name('aits_product_core');
session_start();

date_default_timezone_set('Europe/Bucharest');

function app_path(string $path = ''): string {
    $base = APP_ROOT;
    return $path === '' ? $base : $base . '/' . ltrim($path, '/');
}

function project_path(string $path = ''): string {
    $base = PROJECT_ROOT;
    return $path === '' ? $base : $base . '/' . ltrim($path, '/');
}

function redirect_to(string $url): never {
    header('Location: ' . $url);
    exit;
}

function h(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

require_once app_path('lib/store.php');
require_once app_path('lib/auth.php');
require_once app_path('lib/course_service.php');
require_once app_path('lib/adaptive_service.php');
require_once app_path('lib/oatutor_service.php');
require_once app_path('lib/analytics_service.php');
require_once app_path('lib/dataset_service.php');
require_once app_path('lib/reporting_service.php');
require_once app_path('lib/experiments_service.php');
