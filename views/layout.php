<?php // views/layout.php ?>
<!doctype html>
<html lang="ru">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= e($title ?? 'MiniBlog') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <meta
      name="csp"
      content="default-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com data:; img-src 'self' data:;"
    />
  </head>
  <body class="bg-gray-50 min-h-screen">
    <header class="bg-white border-b">
      <div class="max-w-4xl mx-auto px-4 py-3 flex items-center justify-between">
        <a href="/" class="font-semibold text-xl">MiniBlog</a>

        <nav class="flex items-center gap-4">
          <a class="text-sm text-gray-600 hover:text-gray-900" href="/">Посты</a>

          <?php if ($me = current_user($pdo)): ?>
            <a class="text-sm text-gray-600 hover:text-gray-900" href="/posts/create">
              Новый пост
            </a>

            <a class="text-sm text-gray-600 hover:text-gray-900" href="/analytics">
              Аналитика
            </a>

            <form method="post" action="/logout" class="inline">
              <?= csrf_field() ?>
              <button class="text-sm text-red-600 hover:text-red-700">
                Выйти (<?= e($me['login']) ?>)
              </button>
            </form>
          <?php else: ?>
            <a class="text-sm text-gray-600 hover:text-gray-900" href="/login">Войти</a>
            <a class="text-sm text-gray-600 hover:text-gray-900" href="/register">
              Регистрация
            </a>
          <?php endif; ?>
        </nav>
      </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-6">
      <?php if (!empty($flash)): ?>
        <div
          class="mb-4 p-3 rounded bg-green-100 border border-green-200 text-green-800 text-sm"
        >
          <?= e($flash) ?>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </main>

    <footer class="text-center text-xs text-gray-400 py-6">
      © <?= date('Y') ?> MiniBlog
    </footer>
  </body>
</html>
