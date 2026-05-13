<?php

declare(strict_types=1);

function ensure_runtime_dir(): string {
    $dir = project_path('storage/runtime');
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    return $dir;
}

function json_read_file(string $path, array $default = []): array {
    if (!is_file($path)) {
        return $default;
    }
    $content = file_get_contents($path);
    if ($content === false || trim($content) === '') {
        return $default;
    }
    $decoded = json_decode($content, true);
    return is_array($decoded) ? $decoded : $default;
}

function json_write_file(string $path, array $payload): void {
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function runtime_store_path(string $name): string {
    return ensure_runtime_dir() . '/' . $name . '.json';
}

function runtime_read(string $name, array $default = []): array {
    return json_read_file(runtime_store_path($name), $default);
}

function runtime_write(string $name, array $payload): void {
    json_write_file(runtime_store_path($name), $payload);
}
