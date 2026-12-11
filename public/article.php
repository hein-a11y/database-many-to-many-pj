<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/templates/layout.php';

use App\ArticleRepository;
use App\Helpers;

$pdo = app_pdo();
$articleRepo = new ArticleRepository($pdo);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$article = ($id !== false && $id !== null && $id > 0) ? $articleRepo->findById($id) : null;

if ($article === null) {
    http_response_code(404);
    ob_start();
    ?>
    <section class="empty-state">
      <h1>記事が見つかりません</h1>
      <p>指定された記事は削除されたか、存在しません。</p>
      <a href="index.php" class="btn btn-primary">ホームに戻る</a>
    </section>
    <?php
    render_layout([
        'title' => '記事が見つかりません',
        'content' => (string) ob_get_clean(),
    ]);
    exit;
}

$csrf = Helpers::csrfToken();
$readingMinutes = Helpers::estimateReadingMinutes($article['body']);

ob_start();
?>
<div class="article-shell">
  <nav class="breadcrumb" aria-label="パンくずリスト">
    <a href="index.php">← 記事一覧に戻る</a>
  </nav>

  <article class="article-detail">
    <header class="article-header">
      <?php if ($article['status'] === 'draft'): ?>
        <span class="status-pill status-pill-lg">下書き</span>
      <?php endif; ?>

      <h1><?= Helpers::e($article['title']) ?></h1>

      <div class="article-byline">
        <div class="author-badge">
          <span class="avatar avatar-lg" aria-hidden="true"><?= Helpers::e(mb_substr($article['author_name'], 0, 1, 'UTF-8')) ?></span>
          <div>
            <div class="author-name"><?= Helpers::e($article['author_name']) ?></div>
            <div class="article-dates">
              <time datetime="<?= Helpers::e($article['published_at'] ?? $article['created_at']) ?>">
                <?= Helpers::e(Helpers::formatDate($article['published_at'] ?? $article['created_at'])) ?>
              </time>
              <span aria-hidden="true">·</span>
              <span>約 <?= $readingMinutes ?> 分で読めます</span>
            </div>
          </div>
        </div>

        <div class="article-actions">
          <a href="editor.php?id=<?= (int) $article['id'] ?>" class="btn btn-subtle">編集</a>
          <button
            type="button"
            class="btn btn-danger-outline"
            command="show-modal"
            commandfor="delete-article-dialog"
            data-open-dialog="delete-article-dialog"
          >削除</button>
        </div>
      </div>
    </header>

    <div class="article-body">
      <?= Helpers::renderArticleBody($article['body']) ?>
    </div>

    <footer class="article-footer">
      <?php if ($article['tags'] !== []): ?>
        <section class="article-tags-section" aria-label="この記事のタグ">
          <h2>関連タグ</h2>
          <ul class="card-tags">
            <?php foreach ($article['tags'] as $tag): ?>
              <li>
                <a href="index.php?tag=<?= urlencode($tag['slug']) ?>" class="tag-pill">
                  #<?= Helpers::e($tag['name']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endif; ?>

      <div class="article-like-bar">
        <form action="like.php" method="POST" class="inline-form">
          <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrf) ?>">
          <input type="hidden" name="article_id" value="<?= (int) $article['id'] ?>">
          <input type="hidden" name="redirect" value="article.php?id=<?= (int) $article['id'] ?>">
          <button type="submit" class="like-button like-button-lg">
            <span aria-hidden="true">♥</span>
            <span>スキ</span>
            <span class="like-count"><?= (int) $article['likes_count'] ?></span>
          </button>
        </form>
      </div>
    </footer>
  </article>
</div>

<!-- Native modal dialog for destructive confirmation (no role="dialog" or aria-modal per spec) -->
<dialog id="delete-article-dialog" class="confirm-dialog" aria-labelledby="delete-dialog-title" closedby="any">
  <h1 id="delete-dialog-title">この記事を削除しますか？</h1>
  <p>「<?= Helpers::e($article['title']) ?>」を削除します。中間テーブル <code>article_tags</code> の紐づけも <code>ON DELETE CASCADE</code> で自動削除されます。この操作は取り消せません。</p>
  <div class="dialog-actions">
    <form method="dialog">
      <button type="submit" value="cancel" class="btn btn-subtle" autofocus>キャンセル</button>
    </form>
    <form action="delete.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrf) ?>">
      <input type="hidden" name="article_id" value="<?= (int) $article['id'] ?>">
      <button type="submit" class="btn btn-danger">削除する</button>
    </form>
  </div>
</dialog>
<?php

render_layout([
    'title' => $article['title'],
    'activeNav' => 'home',
    'content' => (string) ob_get_clean(),
]);
