<?php // views/analytics.php
$title = 'Аналитика';
ob_start();
?>

<h1 class="text-2xl font-bold mb-4">Аналитика профиля</h1>

<div class="grid grid-cols-2 gap-4 max-w-xl">
  <div class="bg-white rounded-xl p-4 border text-center">
    <div class="text-3xl font-bold">
      <?= (int)$stats['totals']['posts'] ?>
    </div>
    <div class="text-sm text-gray-600">Постов</div>
  </div>

  <div class="bg-white rounded-xl p-4 border text-center">
    <div class="text-3xl font-bold">
      <?= (int)$stats['totals']['views'] ?>
    </div>
    <div class="text-sm text-gray-600">Просмотров</div>
  </div>

  <div class="bg-white rounded-xl p-4 border text-center">
    <div class="text-3xl font-bold">
      <?= (int)$stats['totals']['likes'] ?>
    </div>
    <div class="text-sm text-gray-600">Лайков</div>
  </div>

  <div class="bg-white rounded-xl p-4 border text-center">
    <div class="text-3xl font-bold">
      <?= (int)$stats['totals']['dislikes'] ?>
    </div>
    <div class="text-sm text-gray-600">Дизлайков</div>
  </div>
</div>

<h2 class="text-xl font-semibold mt-6 mb-3">ТОП-10 по просмотрам</h2>

<div class="space-y-2">
  <?php foreach ($stats['top'] as $p): ?>
    <a
      href="/posts/<?= (int)$p['id'] ?>"
      class="flex items-center justify-between bg-white rounded-xl p-3 border"
    >
      <span class="truncate mr-3">
        <?= e($p['title']) ?>
      </span>
      <span class="text-xs text-gray-500">
        👁️ <?= (int)$p['views'] ?>
        • 👍 <?= (int)$p['likes'] ?>
        • 👎 <?= (int)$p['dislikes'] ?>
      </span>
    </a>
  <?php endforeach; ?>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
