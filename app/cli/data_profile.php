<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$rows = dataset_write_profile_summary();
echo 'dataset_profile_summary.csv refreshed with ' . count($rows) . " profile rows.\n";

