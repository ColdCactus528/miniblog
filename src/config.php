<?php
return [
  'db' => [
    'dsn'  => sprintf(
      'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
      getenv('DB_HOST') ?: 'localhost',
      getenv('DB_PORT') ?: '3306',
      getenv('DB_NAME') ?: 'miniblog'
    ),
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') ?: '',
  ],
  'app' => [
    'debug'      => true,
    'secret_key' => getenv('APP_SECRET') ?: '5213618d2892cf43de57bd238b9bd4bcd29794b9df19abb1d26be82332e772b2',
    'base_url'   => '/',
  ],
];
