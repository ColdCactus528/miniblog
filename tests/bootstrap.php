<?php
declare(strict_types=1);

error_reporting(E_ALL);

require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/CSRF.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/PostModel.php';
if (file_exists(__DIR__ . '/../src/Jwt.php')) require __DIR__ . '/../src/Jwt.php';

$_SESSION = [];

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

$dsn  = getenv('DB_DSN')  ?: 'mysql:host=127.0.0.1;port=3306;dbname=miniblog_test;charset=utf8mb4';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
    throw new RuntimeException('pdo_mysql не включен для CLI (проверь C:\xampp\php\php.ini -> extension=pdo_mysql).');
}

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (Throwable $e) {
    throw new RuntimeException("Не удаётся подключиться к БД: {$e->getMessage()}\nDSN=$dsn");
}

$pdo->exec('SET FOREIGN_KEY_CHECKS=0;');
$pdo->exec('DROP TABLE IF EXISTS post_reactions, comments, posts, users;');
$pdo->exec('SET FOREIGN_KEY_CHECKS=1;');

$schema = __DIR__ . '/../sql/schema.sql';
if (!is_file($schema)) {
    throw new RuntimeException("Не найден файл схемы: $schema");
}
$sql = file_get_contents($schema);
if ($sql === false) {
    throw new RuntimeException("Не удалось прочитать файл схемы: $schema");
}

$sql = preg_replace('~/\*.*?\*/~s', '', $sql);        // /* ... */
$sql = preg_replace('/^\s*--.*$/m', '', $sql);        // -- ...
$stmts = array_filter(array_map('trim', explode(';', $sql)));
foreach ($stmts as $stmt) {
    if ($stmt !== '') {
        $pdo->exec($stmt);
    }
}

$GLOBALS['pdo'] = $pdo;
function t_pdo(): PDO { return $GLOBALS['pdo']; }
