<?php

declare(strict_types=1);

function dataset_processed_root(): string {
    $dir = project_path('data/datasets/processed');
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    return $dir;
}

function dataset_raw_root(): string {
    $dir = project_path('data/datasets/raw');
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    return $dir;
}

function dataset_file(string $name): string {
    return dataset_processed_root() . '/' . ltrim($name, '/');
}

function csv_read_assoc(string $path): array {
    if (!is_file($path)) {
        return [];
    }
    $handle = fopen($path, 'rb');
    if (!$handle) {
        return [];
    }

    $header = fgetcsv($handle);
    if (!is_array($header)) {
        fclose($handle);
        return [];
    }

    $rows = [];
    while (($row = fgetcsv($handle)) !== false) {
        if ($row === [null] || $row === false) {
            continue;
        }
        $assoc = [];
        foreach ($header as $index => $column) {
            $assoc[(string)$column] = $row[$index] ?? '';
        }
        $rows[] = $assoc;
    }

    fclose($handle);
    return $rows;
}

function dataset_write_profile_summary(): array {
    $students = csv_read_assoc(dataset_file('students.csv'));
    $summary = [];

    foreach ($students as $student) {
        $dataset = (string)($student['dataset_name'] ?? 'Unknown');
        $profile = (string)($student['profile_level'] ?? 'unknown');
        if ($profile === '' || $profile === "\xD1\x85") {
            continue;
        }
        $key = $dataset . '|' . $profile;
        if (!isset($summary[$key])) {
            $summary[$key] = [
                'dataset_name' => $dataset,
                'profile_level' => $profile,
                'student_count' => 0,
                'knowledge_sum' => 0.0,
                'engagement_sum' => 0.0,
                'correctness_sum' => 0.0,
            ];
        }
        $summary[$key]['student_count']++;
        $summary[$key]['knowledge_sum'] += (float)($student['knowledge_mean'] ?? 0.0);
        $summary[$key]['engagement_sum'] += (float)($student['engagement_mean'] ?? 0.0);
        $summary[$key]['correctness_sum'] += (float)($student['correctness_mean'] ?? 0.0);
    }

    $rows = [];
    foreach ($summary as $row) {
        $count = max(1, (int)$row['student_count']);
        $rows[] = [
            'dataset_name' => $row['dataset_name'],
            'profile_level' => $row['profile_level'],
            'student_count' => $row['student_count'],
            'knowledge_mean' => round($row['knowledge_sum'] / $count, 5),
            'engagement_mean' => round($row['engagement_sum'] / $count, 5),
            'correctness_mean' => round($row['correctness_sum'] / $count, 5),
        ];
    }

    usort($rows, static function (array $left, array $right): int {
        return [$left['dataset_name'], $left['profile_level']] <=> [$right['dataset_name'], $right['profile_level']];
    });

    write_csv_file(dataset_file('dataset_profile_summary.csv'), $rows, [
        'dataset_name',
        'profile_level',
        'student_count',
        'knowledge_mean',
        'engagement_mean',
        'correctness_mean',
    ]);

    return $rows;
}

function dataset_profile_summary(): array {
    $path = dataset_file('dataset_profile_summary.csv');
    if (!is_file($path)) {
        return dataset_write_profile_summary();
    }
    $rows = csv_read_assoc($path);
    if (empty($rows)) {
        return dataset_write_profile_summary();
    }
    return $rows;
}

function dataset_status_rows(): array {
    $files = [
        'students.csv',
        'interactions.csv',
        'items.csv',
        'skills.csv',
        'dataset_profile_summary.csv',
    ];
    $rows = [];
    foreach ($files as $file) {
        $path = dataset_file($file);
        $rows[] = [
            'file' => $file,
            'exists' => is_file($path) ? 'yes' : 'no',
            'bytes' => is_file($path) ? filesize($path) : 0,
        ];
    }
    return $rows;
}

