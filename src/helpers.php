<?php // src/helpers.php
declare(strict_types=1);

function e(?string $v): string
{
    return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 302);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function param(string $key, $default = null)
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

function ensure_owner_or_403(int $ownerId): void
{
    if (current_user_id() !== $ownerId) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}
