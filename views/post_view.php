<?php // views/post_view.php
$title = e($post['title'] ?? 'Пост');
ob_start();
?>

<article class="bg-white rounded-xl p-4 shadow-sm border">
  <h1 class="text-2xl font-bold mb-1"><?= e($post['title']) ?></h1>

  <div class="text-sm text-gray-600 mb-3">
    Автор: <?= e($post['author']) ?> • <?= e($post['created_at']) ?>
  </div>

  <div class="prose max-w-none">
    <p><?= nl2br(e($post['content'])) ?></p>
  </div>

  <div class="mt-4 flex items-center gap-3 text-sm">
    <form method="post" action="/posts/<?= (int)$post['id'] ?>/react" class="inline">
      <?= csrf_field() ?>
      <input type="hidden" name="reaction" value="like">
      <button class="px-3 py-1.5 rounded border bg-gray-50 hover:bg-gray-100">
        👍 <span><?= (int)$post['likes'] ?></span>
      </button>
    </form>

    <form method="post" action="/posts/<?= (int)$post['id'] ?>/react" class="inline">
      <?= csrf_field() ?>
      <input type="hidden" name="reaction" value="dislike">
      <button class="px-3 py-1.5 rounded border bg-gray-50 hover:bg-gray-100">
        👎 <span><?= (int)$post['dislikes'] ?></span>
      </button>
    </form>

    <span class="text-gray-500 ml-auto">👁️ <?= (int)$post['views'] ?></span>

    <?php if (current_user_id() === (int)$post['user_id']): ?>
      <a
        class="px-3 py-1.5 rounded border hover:bg-gray-50"
        href="/posts/<?= (int)$post['id'] ?>/edit"
      >
        Редактировать
      </a>

      <form
        method="post"
        action="/posts/<?= (int)$post['id'] ?>/delete"
        class="inline"
        onsubmit="return confirm('Удалить пост?')"
      >
        <?= csrf_field() ?>
        <button class="px-3 py-1.5 rounded border text-red-600 hover:bg-red-50">
          Удалить
        </button>
      </form>
    <?php endif; ?>
  </div>
</article>

<section class="mt-6">
  <h2 class="text-xl font-semibold mb-3">Комментарии</h2>

  <?php if ($me = current_user($pdo)): ?>
    <form method="post" action="/posts/<?= (int)$post['id'] ?>/comment" class="mb-4">
      <?= csrf_field() ?>
      <textarea
        name="text"
        class="w-full border rounded p-2"
        rows="3"
        placeholder="Ваш комментарий…"
        required
      ></textarea>
      <button class="mt-2 px-3 py-2 bg-blue-600 text-white rounded">Отправить</button>
    </form>
  <?php else: ?>
    <p class="text-sm text-gray-600">
      Чтобы оставить комментарий, <a class="underline" href="/login">войдите</a>.
    </p>
  <?php endif; ?>

  <div class="space-y-3">
    <?php foreach ($comments as $c): ?>
      <div class="bg-white rounded-xl p-3 border">
        <div class="text-sm text-gray-600 mb-1">
          <?= e($c['author']) ?> • <?= e($c['created_at']) ?>
        </div>
        <div><?= nl2br(e($c['text'])) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
