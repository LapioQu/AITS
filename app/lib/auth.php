<?php

declare(strict_types=1);

function auth_users(): array {
    return json_read_file(app_path('data/users.json'), []);
}

function auth_save_users(array $users): void {
    json_write_file(app_path('data/users.json'), array_values($users));
}

function auth_find_user(string $username): ?array {
    foreach (auth_users() as $user) {
        if (($user['username'] ?? '') === $username) {
            return $user;
        }
    }
    return null;
}

function auth_current_user(): ?array {
    $username = $_SESSION['username'] ?? null;
    return is_string($username) ? auth_find_user($username) : null;
}

function auth_login(string $username, string $password): bool {
    $user = auth_find_user(trim($username));
    if (!$user || ($user['password'] ?? '') !== $password) {
        return false;
    }
    $_SESSION['username'] = $user['username'];
    return true;
}

function auth_logout(): void {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

function auth_require_user(): array {
    $user = auth_current_user();
    if (!$user) {
        redirect_to('/?view=login');
    }
    return $user;
}

function auth_add_student(array $payload): void {
    $users = auth_users();
    $users[] = $payload;
    auth_save_users($users);
}
