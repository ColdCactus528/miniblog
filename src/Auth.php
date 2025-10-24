<?php // src/Auth.php
declare(strict_types=1);

function register_user(PDO $pdo, string $login, string $password): array
{
    $login = trim($login);
    if ($login === '' || $password === '') {
        return ['ok' => false, 'error' => 'Логин и пароль обязательны'];
    }

    $st = $pdo->prepare('SELECT id FROM users WHERE login = ?');
    $st->execute([$login]);
    if ($st->fetch()) {
        return ['ok' => false, 'error' => 'Пользователь уже существует'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $st = $pdo->prepare('INSERT INTO users(login, password_hash) VALUES (?, ?)');
    $st->execute([$login, $hash]);

    return ['ok' => true];
}

function login_user(PDO $pdo, string $login, string $password): array
{
    $st = $pdo->prepare('SELECT id, password_hash FROM users WHERE login = ?');
    $st->execute([$login]);
    $user = $st->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Неверный логин или пароль'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];

    return ['ok' => true];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function current_user(PDO $pdo): ?array
{
    $id = current_user_id();
    if (!$id) {
        return null;
    }

    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $st = $pdo->prepare('SELECT id, login, created_at FROM users WHERE id = ?');
    $st->execute([$id]);

    return $cache = $st->fetch() ?: null;
}

function require_auth_or_redirect(): void
{
    if (!current_user_id()) {
        redirect('/login');
    }
}
