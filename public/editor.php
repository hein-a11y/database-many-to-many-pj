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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = ($id !== false && $id !== null && $id > 0);
$article = $isEdit ? $articleRepo->findById($id) : null;

if ($isEdit && $article === null) {
    Helpers::setFlash('error', '編集対象の記事が見つかりませんでした。');
    Helpers::redirect('index.php');
}

$errors = [];
$formData = [
    'title' => $article['title'] ?? '',
    'author_name' => $article['author_name'] ?? 'ゲストクリエイター',
    'body' => $article['body'] ?? '',
    'status' => $article['status'] ?? 'published',
    'tags_text' => $article !== null
        ? implode(', ', array_map(static fn (array $t): string => $t['name'], $article['tags']))
        : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!Helpers::verifyCsrf(is_string($token) ? $token : null)) {
        $errors[] = 'セキュリティトークンが無効です。ページを再読み込みしてもう一度お試しください。';
    }

    $formData['title'] = trim((string) ($_POST['title'] ?? ''));
    $formData['author_name'] = trim((string) ($_POST['author_name'] ?? ''));
    $formData['body'] = trim((string) ($_POST['body'] ?? ''));
    $formData['status'] = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $formData['tags_text'] = trim((string) ($_POST['tags_text'] ?? ''));

    if ($formData['title'] === '') {
        $errors[] = '記事タイトルを入力してください。';
    } elseif (mb_strlen($formData['title'], 'UTF-8') > 200) {
        $errors[] = 'タイトルは200文字以内で入力してください。';
    }

    if ($formData['author_name'] === '') {
        $formData['author_name'] = 'ゲストクリエイター';
    } elseif (mb_strlen($formData['author_name'], 'UTF-8') > 80) {
        $errors[] = 'クリエイター名は80文字以内で入力してください。';
    }

    if ($formData['body'] === '') {
        $errors[] = '記事の本文を入力してください。';
    }

    $tagNames = Helpers::parseTagInput($formData['tags_text']);

    if ($errors === []) {
        if ($isEdit) {
            $articleRepo->update((int) $article['id'], $formData, $tagNames);
            Helpers::setFlash('success', '記事を更新しました。');
            Helpers::redirect('article.php?id=' . (int) $article['id']);
        } else {
            $newId = $articleRepo->create($formData, $tagNames);
            Helpers::setFlash('success', '記事を投稿しました。');
            Helpers::redirect('article.php?id=' . $newId);
        }
    }
}

$existingTagNames = $tagRepo->listAllNames();
$csrf = Helpers::csrfToken();

ob_start();
?>
<div class="editor-shell">
  <div class="editor-header">
    <h1><?= $isEdit ? '記事を編集する' : '新しい記事を書く' ?></h1>
    <p>複数のタグを付けて投稿すると、<code>tags</code> と <code>article_tags</code> に自動で多対多保存されます。</p>
  </div>

  <?php if ($errors !== []): ?>
    <div class="error-summary" role="alert" tabindex="-1">
      <h2>入力内容を確認してください</h2>
      <ul>
        <?php foreach ($errors as $error): ?>
          <li><?= Helpers::e($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form
    action="editor.php<?= $isEdit ? '?id=' . (int) $article['id'] : '' ?>"
    method="POST"
    class="editor-form"
    data-validate-form
  >
    <input type="hidden" name="csrf_token" value="<?= Helpers::e($csrf) ?>">

    <div class="form-group">
      <label for="article-title">タイトル <span class="required-mark" aria-hidden="true">*</span></label>
      <input
        type="text"
        id="article-title"
        name="title"
        value="<?= Helpers::e($formData['title']) ?>"
        maxlength="200"
        required
        placeholder="記事タイトルを入力"
        enterkeyhint="next"
        aria-describedby="title-hint"
      >
      <span id="title-hint" class="field-hint">200文字以内で分かりやすい見出しを入力してください。</span>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="author-name">クリエイター名</label>
        <input
          type="text"
          id="author-name"
          name="author_name"
          value="<?= Helpers::e($formData['author_name']) ?>"
          maxlength="80"
          autocomplete="name"
          placeholder="ゲストクリエイター"
          enterkeyhint="next"
        >
      </div>

      <fieldset class="form-group radio-fieldset">
        <legend>公開設定</legend>
        <div class="radio-group">
          <div class="radio-item">
            <input
              type="radio"
              id="status-published"
              name="status"
              value="published"
              <?= $formData['status'] === 'published' ? 'checked' : '' ?>
            >
            <label for="status-published">公開する</label>
          </div>
          <div class="radio-item">
            <input
              type="radio"
              id="status-draft"
              name="status"
              value="draft"
              <?= $formData['status'] === 'draft' ? 'checked' : '' ?>
            >
            <label for="status-draft">下書き保存</label>
          </div>
        </div>
      </fieldset>
    </div>

    <div class="form-group" data-tag-editor>
      <label for="tags-text">タグ（カンマ「,」または「、」区切りで複数指定）</label>
      <input
        type="text"
        id="tags-text"
        name="tags_text"
        value="<?= Helpers::e($formData['tags_text']) ?>"
        list="existing-tags-datalist"
        placeholder="例: PHP, MariaDB, データベース設計"
        autocorrect="off"
        autocapitalize="none"
        spellcheck="false"
        aria-describedby="tags-hint"
      >
      <datalist id="existing-tags-datalist">
        <?php foreach ($existingTagNames as $tagName): ?>
          <option value="<?= Helpers::e($tagName) ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <span id="tags-hint" class="field-hint">
        既存のタグをクリックして追加・解除したり、新しいタグ名を入力できます（IME変換中のEnterでは送信されません）。
      </span>

      <div class="tag-chips-preview" data-tag-chips-preview aria-live="polite"></div>

      <?php if ($existingTagNames !== []): ?>
        <div class="quick-tags">
          <span class="quick-tags-label">登録済みタグから選ぶ:</span>
          <div class="quick-tags-list">
            <?php foreach ($existingTagNames as $tagName): ?>
              <button
                type="button"
                class="tag-toggle-btn"
                data-tag-toggle="<?= Helpers::e($tagName) ?>"
                aria-pressed="false"
              >#<?= Helpers::e($tagName) ?></button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label for="article-body">本文 <span class="required-mark" aria-hidden="true">*</span></label>
      <textarea
        id="article-body"
        name="body"
        rows="14"
        required
        placeholder="見出しには「## 見出し」、箇条書きには「- 項目」が使えます。"
        aria-describedby="body-hint"
      ><?= Helpers::e($formData['body']) ?></textarea>
      <span id="body-hint" class="field-hint"><code>## 見出し</code>、<code>### 小見出し</code>、<code>- リスト</code> に対応しています。</span>
    </div>

    <div class="form-actions">
      <a href="<?= $isEdit ? 'article.php?id=' . (int) $article['id'] : 'index.php' ?>" class="btn btn-subtle">キャンセル</a>
      <button type="submit" class="btn btn-primary"><?= $isEdit ? '変更を保存する' : '記事を保存する' ?></button>
    </div>
  </form>
</div>
<?php

render_layout([
    'title' => $isEdit ? '記事を編集' : '記事を書く',
    'activeNav' => 'home',
    'content' => (string) ob_get_clean(),
]);
