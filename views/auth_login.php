<?php // views/auth_login.php
$title = 'Вход';
ob_start();
?>

<h1 class="text-2xl font-bold mb-4">Войти</h1>

<form method="post" action="/login" class="space-y-3 max-w-sm">
  <?= csrf_field() ?>

  <label class="block">
    <span class="text-sm">Логин</span>
    <input name="login" class="mt-1 w-full border rounded p-2" required>
  </label>

  <label class="block">
    <span class="text-sm">Пароль</span>
    <input type="password" name="password" class="mt-1 w-full border rounded p-2" required>
  </label>

  <button class="px-3 py-2 bg-blue-600 text-white rounded">Войти</button>
</form>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
