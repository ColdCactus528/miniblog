# MiniBlog

Мини-блог на PHP 8 + MySQL. Посты, комментарии, лайки, просмотры, аналитика. Есть авторизация по сессии (cookie) и **JWT**. Реализована **защита от инъекций/XSS/CSRF**.

## Запуск
1) Создайте БД `miniblog` (utf8mb4) и примените `sql/schema.sql`.  
2) Запустите встроенный сервер:
```bash
php -S 127.0.0.1:8000 -t public
```
3) Откройте: http://127.0.0.1:8000
Посмотреть БД (локально): phpMyAdmin XAMPP — http://localhost/phpmyadmin.

## Запуск (Docker)
```bash
docker compose up -d --build
```
Сайт: http://localhost:8080

БД (phpMyAdmin): http://localhost:8081 (логин: miniblog, пароль: secret)

## Тесты

Есть PHPUnit-тесты.
```bash
php phpunit.phar
```
