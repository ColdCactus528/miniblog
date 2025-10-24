<?php // views/post_form.php
$title = $isEdit ? 'Редактировать пост' : 'Новый пост';
ob_start();
?>

<h1 class="text-2xl font-bold mb-4"><?= e($title) ?></h1>

<form
  method="post"
  action="<?= $isEdit ? '/posts/' . (int)$post['id'] . '/edit' : '/posts/create' ?>"
  class="space-y-3"
>
  <?= csrf_field() ?>

  <label class="block">
    <span class="text-sm">Заголовок</span>
    <input
      name="title"
      class="mt-1 w-full border rounded p-2"
      value="<?= e($post['title'] ?? '') ?>"
      required
    >
  </label>

  <label class="block">
    <span class="text-sm">Содержимое</span>
    <textarea
      name="content"
      class="mt-1 w-full border rounded p-2"
      rows="10"
      required
    ><?= e($post['content'] ?? '') ?></textarea>
  </label>

  <button class="px-3 py-2 bg-emerald-600 text-white rounded">
    <?= $isEdit ? 'Сохранить' : 'Опубликовать' ?>
  </button>
</form>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
