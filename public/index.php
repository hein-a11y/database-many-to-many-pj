<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/templates/layout.php';

use App\ArticleRepository;
use App\Helpers;
use App\TagRepository;

$pdo = app_pdo();
$articleRepo = new ArticleRepository($pdo);
$tagRepo = new TagRepository($pdo);

$tagSlug = isset($_GET['tag']) && is_string($_GET['tag']) ? trim($_GET['tag']) : null;
$searchQuery = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : null;
$status = isset($_GET['status']) && $_GET['status'] === 'draft' ? 'draft' : 'published';

$activeTag = ($tagSlug !== null && $tagSlug !== '') ? $tagRepo->findBySlug($tagSlug) : null;
$articles = $articleRepo->listArticles($tagSlug, $searchQuery, $status);
$popularTags = $tagRepo->listAllWithCounts(true, 24);
$csrf = Helpers::csrfToken();

ob_start();
?>
<section class="feed-hero">
  <div class="feed-hero-head">
    <div>
      <h1>
        <?php if ($activeTag !== null): ?>
          #<?= Helpers::e($activeTag['name']) ?> の記事
        <?php elseif ($status === 'draft'): ?>
          下書き一覧
        <?php else: ?>
          みんなのノート
        <?php endif; ?>
      </h1>
      <p class="feed-subtitle">
        <?php if ($activeTag !== null): ?>
          タグ「<?= Helpers::e($activeTag['name']) ?>」に紐づく記事を表示しています（<?= count($articles) ?>件）。
        <?php elseif ($searchQuery !== null && $searchQuery !== ''): ?>
          「<?= Helpers::e($searchQuery) ?>」の検索結果（<?= count($articles) ?>件）
        <?php else: ?>
          記事とタグを多対多（<code>articles</code> ↔ <code>article_tags</code> ↔ <code>tags</code>）で管理するメディアサイト
        <?php endif; ?>
      </p>
    </div>

    <div class="status-tabs" role="navigation" aria-label="公開状態フィルタ">
      <?php
      $pubParams = array_filter(['tag' => $tagSlug, 'q' => $searchQuery]);
      $draftParams = array_filter(['tag' => $tagSlug, 'q' => $searchQuery, 'status' => 'draft']);
      ?>
      <a href="index.php<?= $pubParams !== [] ? '?' . http_build_query($pubParams) : '' ?>"
         class="tab-link<?= $status === 'published' ? ' is-active' : '' ?>">公開中</a>
      <a href="index.php?<?= http_build_query($draftParams) ?>"
         class="tab-link<?= $status === 'draft' ? ' is-active' : '' ?>">下書き</a>
    </div>
  </div>

  <nav class="tag-ribbon" aria-label="タグで絞り込み">
    <a href="index.php<?= $status === 'draft' ? '?status=draft' : '' ?>"
       class="tag-chip<?= $activeTag === null ? ' is-selected' : '' ?>">すべて</a>
    <?php foreach ($popularTags as $tag): ?>
      <?php
      $isSelected = $activeTag !== null && (int) $activeTag['id'] === (int) $tag['id'];
      $params = ['tag' => $tag['slug']];
      if ($status === 'draft') {
          $params['status'] = 'draft';
      }
      ?>
      <a href="index.php?<?= http_build_query($params) ?>"
         class="tag-chip<?= $isSelected ? ' is-selected' : '' ?>">
        #<?= Helpers::e($tag['name']) ?>
        <span class="tag-count"><?= (int) $tag['article_count'] ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
</section>

<?php if ($articles === []): ?>
  <section class="empty-state">
    <h2>記事がまだありません</h2>
    <p>条件に一致する記事が見つかりませんでした。新しい記事を書いてタグを付けてみましょう。</p>
    <div class="empty-actions">
      <a href="editor.php" class="btn btn-primary">最初の記事を書く</a>
      <?php if ($activeTag !== null || ($searchQuery !== null && $searchQuery !== '')): ?>
        <a href="index.php" class="btn btn-subtle">フィルタをリセット</a>
      <?php endif; ?>
    </div>
  </section>
<?php else: ?>
  <section class="article-grid" aria-label="記事一覧">
    <?php foreach ($articles as $article): ?>
      <article class="article-card">
        <div class="card-meta">
          <span class="author-badge">
            <span class="avatar" aria-hidden="true"><?= Helpers::e(mb_substr($article['author_name'], 0, 1, 'UTF-8')) ?></span>
            <span><?= Helpers::e($article['author_name']) ?></span>
          </span>
          <span class="dot" aria-hidden="true">·</span>
          <time datetime="<?= Helpers::e($article['published_at'] ?? $article['created_at']) ?>">
            <?= Helpers::e(Helpers::formatDate($article['published_at'])) ?>
          </time>
          <?php if ($article['status'] === 'draft'): ?>
            <span class="status-pill">下書き</span>
          <?php endif; ?>
        </div>

        <h2 class="card-title">
          <a href="article.php?id=<?= (int) $article['id'] ?>">
            <?= Helpers::e($article['title']) ?>
          </a>
        </h2>

        <p class="card-excerpt"><?= Helpers::e($article['excerpt']) ?></p>

        <?php if ($article['tags'] !== []): ?>
          <ul class="card-tags" aria-label="記事タグ">
            <?php foreach ($article['tags'] as $tag): ?>
              <li>
                <a href="index.php?tag=<?= urlencode($tag['slug']) ?>" class="tag-pill">
                  #<?= Helpers::e($tag['name']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <div class="card-footer">
          <form action="like.php" method="POST" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="article_id" value="<?= (int) $article['id'] ?>">
            <input type="hidden" name="redirect" value="<?= Helpers::e($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
            <button type="submit" class="like-button" aria-label="スキ（現在 <?= (int) $article['likes_count'] ?> 件）">
              <span aria-hidden="true">♥</span>
              <span><?= (int) $article['likes_count'] ?></span>
            </button>
          </form>

          <a href="article.php?id=<?= (int) $article['id'] ?>" class="read-more">続きを読む →</a>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
<?php

render_layout([
    'title' => $activeTag !== null ? '#' . $activeTag['name'] : 'ホーム',
    'searchQuery' => $searchQuery ?? '',
    'activeNav' => 'home',
    'content' => (string) ob_get_clean(),
]);
