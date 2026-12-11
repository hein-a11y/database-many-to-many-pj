<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/templates/layout.php';

use App\Helpers;
use App\TagRepository;

$pdo = app_pdo();
$tagRepo = new TagRepository($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!Helpers::verifyCsrf(is_string($token) ? $token : null)) {
        Helpers::setFlash('error', 'セキュリティトークンが無効です。');
        Helpers::redirect('tags.php');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $rawName = trim((string) ($_POST['tag_name'] ?? ''));
        $normalized = Helpers::normalizeTagName($rawName);
        if ($normalized === '') {
            Helpers::setFlash('error', 'タグ名を入力してください。');
        } else {
            $tagRepo->findOrCreateTagId($normalized);
            Helpers::setFlash('success', "タグ「#{$normalized}」を登録しました。");
        }
        Helpers::redirect('tags.php');
    } elseif ($action === 'delete') {
        $tagId = filter_input(INPUT_POST, 'tag_id', FILTER_VALIDATE_INT);
        if ($tagId !== false && $tagId !== null && $tagId > 0 && $tagRepo->deleteById($tagId)) {
            Helpers::setFlash('success', 'タグを削除しました（article_tags の関連レコードも自動削除されました）。');
        } else {
            Helpers::setFlash('error', 'タグを削除できませんでした。');
        }
        Helpers::redirect('tags.php');
    }
}

$tags = $tagRepo->listAllWithCounts(true, 200);
$csrf = Helpers::csrfToken();

ob_start();
?>
<section class="tags-page">
  <header class="page-head">
    <h1>タグ一覧・管理</h1>
    <p>1つの記事に複数のタグ、1つのタグに複数の記事を紐づける多対多（Many-to-Many）のタグ一覧です。</p>
  </header>

  <section class="card-panel" aria-labelledby="add-tag-heading">
    <h2 id="add-tag-heading">新しいタグを追加</h2>
    <form action="tags.php" method="POST" class="inline-tag-form">
      <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrf) ?>">
      <input type="hidden" name="action" value="create">
      <div class="inline-field">
        <label for="new-tag-name" class="visually-hidden">タグ名</label>
        <input
          type="text"
          id="new-tag-name"
          name="tag_name"
          maxlength="64"
          required
          placeholder="例: TypeScript"
          autocorrect="off"
          autocapitalize="none"
          spellcheck="false"
        >
      </div>
      <button type="submit" class="btn btn-primary">タグを追加</button>
    </form>
  </section>

  <section class="card-panel" aria-labelledby="tag-directory-heading">
    <h2 id="tag-directory-heading">登録済みタグ（<?= count($tags) ?>件）</h2>
    <?php if ($tags === []): ?>
      <p class="muted-text">タグがまだ登録されていません。</p>
    <?php else: ?>
      <ul class="tag-directory-grid">
        <?php foreach ($tags as $tag): ?>
          <li class="tag-directory-item">
            <a href="index.php?tag=<?= urlencode($tag['slug']) ?>" class="tag-directory-link">
              <span class="tag-directory-name">#<?= Helpers::e($tag['name']) ?></span>
              <span class="tag-directory-count"><?= (int) $tag['article_count'] ?> 記事</span>
            </a>
            <button
              type="button"
              class="btn-icon-delete"
              aria-label="タグ「<?= Helpers::e($tag['name']) ?>」を削除"
              data-delete-tag-id="<?= (int) $tag['id'] ?>"
              data-delete-tag-name="<?= Helpers::e($tag['name']) ?>"
            >×</button>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card-panel schema-summary" aria-labelledby="schema-heading">
    <h2 id="schema-heading">MariaDB テーブル設計（多対多リレーション）</h2>
    <div class="schema-cards">
      <div class="schema-box">
        <h3><code>articles</code></h3>
        <ul>
          <li><code>id</code> (PK)</li>
          <li><code>title</code>, <code>body</code>, <code>excerpt</code></li>
          <li><code>author_name</code>, <code>likes_count</code></li>
          <li><code>status</code>, <code>published_at</code></li>
        </ul>
      </div>
      <div class="schema-arrow" aria-hidden="true">1 : N ↔ N : 1</div>
      <div class="schema-box schema-box-accent">
        <h3><code>article_tags</code>（中間テーブル）</h3>
        <ul>
          <li><code>article_id</code> (PK, FK → <code>articles.id</code>)</li>
          <li><code>tag_id</code> (PK, FK → <code>tags.id</code>)</li>
          <li><code>PRIMARY KEY (article_id, tag_id)</code></li>
          <li><code>INDEX (tag_id, article_id)</code></li>
          <li><code>ON DELETE CASCADE</code></li>
        </ul>
      </div>
      <div class="schema-arrow" aria-hidden="true">↔</div>
      <div class="schema-box">
        <h3><code>tags</code></h3>
        <ul>
          <li><code>id</code> (PK)</li>
          <li><code>name</code> (UNIQUE)</li>
          <li><code>slug</code> (UNIQUE)</li>
          <li><code>created_at</code></li>
        </ul>
      </div>
    </div>
  </section>
</section>

<dialog id="delete-tag-dialog" class="confirm-dialog" aria-labelledby="delete-tag-title" closedby="any">
  <h1 id="delete-tag-title">タグを削除しますか？</h1>
  <p>タグ「<span data-delete-tag-label></span>」を削除します。記事自体は削除されず、<code>article_tags</code> の紐づけのみ解除されます。</p>
  <div class="dialog-actions">
    <form method="dialog">
      <button type="submit" value="cancel" class="btn btn-subtle" autofocus>キャンセル</button>
    </form>
    <form action="tags.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrf) ?>">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="tag_id" value="" data-delete-tag-input>
      <button type="submit" class="btn btn-danger">削除する</button>
    </form>
  </div>
</dialog>
<?php

render_layout([
    'title' => 'タグ一覧',
    'activeNav' => 'tags',
    'content' => (string) ob_get_clean(),
]);
