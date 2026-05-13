<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$runs = experiment_runs();
if (empty($runs)) {
    $run = experiment_run_suite();
} else {
    $run = null;
    foreach (array_reverse($runs) as $candidate) {
        if (is_dir((string)($candidate['artifactDir'] ?? ''))) {
            $run = $candidate;
            break;
        }
    }
    if ($run === null) {
        $run = experiment_run_suite();
    }
    reporting_build_root_exports(course_root(), $run);
}

echo 'Protocol reports refreshed for ' . ($run['id'] ?? 'unknown') . PHP_EOL;
