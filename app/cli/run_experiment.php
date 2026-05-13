<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$run = experiment_run_suite();
echo json_encode($run, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;

