<?php

declare(strict_types=1);

use App\Helpers;

/**
 * @param array{
 *   title: string,
 *   searchQuery?: string,
 *   activeNav?: string,
 *   content: string
 * } $view
 */
function render_layout(array $view): void
{
    $pageTitle = Helpers::e($view['title']) . ' | note-mini';
    $searchQuery = Helpers::e($view['searchQuery'] ?? '');
    $activeNav = $view['activeNav'] ?? 'home';
    $flash = Helpers::consumeFlash();
    ?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>
  <link rel="stylesheet" href="assets/styles.css">
  <script src="assets/app.js" defer></script>
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <a class="brand" href="index.php">
        <span class="brand-mark" aria-hidden="true">n</span>
        <span class="brand-name">note-mini</span>
      </a>

      <search class="header-search">
        <form action="index.php" method="GET" class="search-form">
          <label for="global-search" class="visually-hidden">記事を検索</label>
          <input
            type="search"
            id="global-search"
            name="q"
            value="<?= $searchQuery ?>"
            placeholder="キーワードで記事を検索"
            autocorrect="off"
            autocapitalize="none"
            spellcheck="false"
            enterkeyhint="search"
          >
          <button type="submit" class="btn btn-subtle">検索</button>
        </form>
      </search>

      <nav class="site-nav" aria-label="メインナビゲーション">
        <a href="index.php" class="nav-link<?= $activeNav === 'home' ? ' is-active' : '' ?>">ホーム</a>
        <a href="tags.php" class="nav-link<?= $activeNav === 'tags' ? ' is-active' : '' ?>">タグ一覧</a>
        <a href="editor.php" class="btn btn-primary">投稿する</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <?php if ($flash !== null): ?>
      <div class="flash flash-<?= Helpers::e($flash['type'] ?? 'info') ?>" role="status" aria-live="polite">
        <?= Helpers::e($flash['message'] ?? '') ?>
      </div>
    <?php endif; ?>

    <?= $view['content'] ?>
  </main>

  <footer class="site-footer">
    <div class="footer-inner">
      <p>note-mini — PHP &amp; MariaDB 多対多リレーション (<code>articles</code> ↔ <code>article_tags</code> ↔ <code>tags</code>) サンプル</p>
    </div>
  </footer>
</body>
</html>
<?php
}
