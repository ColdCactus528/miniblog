<?php // views/posts_index.php
$title = 'Посты';
ob_start();
?>

<h1 class="text-2xl font-bold mb-4">Последние посты</h1>

<div class="space-y-4">
  <?php foreach ($posts['rows'] as $p): ?>
    <article class="bg-white rounded-xl p-4 shadow-sm border">
      <a href="/posts/<?= (int)$p['id'] ?>" class="block">
        <h2 class="text-xl font-semibold mb-1">
          <?= e($p['title']) ?>
        </h2>

        <p class="text-sm text-gray-600">
          Автор: <?= e($p['author']) ?> • <?= e($p['created_at']) ?>
        </p>

        <div class="mt-2 text-sm text-gray-700 line-clamp-3">
          <?= nl2br(e(mb_substr($p['content'], 0, 240))) ?>
          <?= mb_strlen($p['content']) > 240 ? '…' : '' ?>
        </div>
      </a>

      <div class="mt-3 text-xs text-gray-500">
        👁️ <?= (int)$p['views'] ?>
        • 👍 <?= (int)$p['likes'] ?>
        • 👎 <?= (int)$p['dislikes'] ?>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
