<?php // views/auth_register.php
$title = 'Регистрация';
ob_start();
?>

<h1 class="text-2xl font-bold mb-4">Регистрация</h1>

<form method="post" action="/register" class="space-y-3 max-w-sm">
  <?= csrf_field() ?>

  <label class="block">
    <span class="text-sm">Логин</span>
    <input name="login" class="mt-1 w-full border rounded p-2" required>
  </label>

  <label class="block">
    <span class="text-sm">Пароль</span>
    <input
      type="password"
      name="password"
      class="mt-1 w-full border rounded p-2"
      minlength="6"
      required
    >
  </label>

  <button class="px-3 py-2 bg-emerald-600 text-white rounded">
    Создать аккаунт
  </button>
</form>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
