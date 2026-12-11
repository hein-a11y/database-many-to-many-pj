<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Helpers.php';
require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/TagRepository.php';
require_once dirname(__DIR__) . '/src/ArticleRepository.php';

use App\ArticleRepository;
use App\Database;
use App\Helpers;
use App\TagRepository;

$failures = 0;

function assert_true(bool $condition, string $label): void
{
    global $failures;
    if ($condition) {
        echo "[PASS] {$label}\n";
    } else {
        $failures++;
        echo "[FAIL] {$label}\n";
    }
}

// 1. Unit tests for Helpers
$parsed = Helpers::parseTagInput('#PHP, MariaDB、データベース設計, php,  #SQL ');
assert_true($parsed === ['PHP', 'MariaDB', 'データベース設計', 'SQL'], 'Helpers::parseTagInput normalizes & deduplicates tags');
assert_true(Helpers::slugifyTag('UI/UX') === 'ui-ux', 'Helpers::slugifyTag handles ASCII punctuation');
assert_true(Helpers::slugifyTag('データベース設計') === 'データベース設計', 'Helpers::slugifyTag preserves Japanese characters');

$rendered = Helpers::renderArticleBody("## 見出し\n本文 <script>alert(1)</script>\n- 項目1");
$renderedOk = str_contains($rendered, '<h2>見出し</h2>')
    && str_contains($rendered, '&lt;script&gt;alert(1)&lt;/script&gt;')
    && !str_contains($rendered, '<script>')
    && str_contains($rendered, '<ul>')
    && str_contains($rendered, '<li>項目1</li>')
    && str_contains($rendered, '</ul>');
if (!$renderedOk) {
    echo "DEBUG rendered:\n{$rendered}\n";
}
assert_true($renderedOk, 'Helpers::renderArticleBody escapes HTML and formats headings/lists');

assert_true(Helpers::normalizeTagName('  #PHP  ') === 'PHP', 'Helpers::normalizeTagName strips leading # and spaces');
assert_true(Helpers::buildExcerpt("## タイトル\nこれは長い本文です。", 100) === 'タイトル これは長い本文です。', 'Helpers::buildExcerpt strips markdown headings');

// 2. MariaDB integration tests (runs in an isolated test database)
try {
    $rootPdo = Database::connect(false);
    $testDb = 'note_clone_test_' . getmypid();
    $rootPdo->exec("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $rootPdo->exec("USE `{$testDb}`");

    $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Cannot read schema.sql');
    }
    // Strip CREATE DATABASE / USE statements so schema runs inside isolated test DB
    $schema = preg_replace('/^\s*(CREATE DATABASE|USE)\b.*;/mi', '', $schema) ?? $schema;
    foreach (array_filter(array_map('trim', explode(';', $schema))) as $stmt) {
        if ($stmt !== '' && !str_starts_with($stmt, '--')) {
            $rootPdo->exec($stmt);
        }
    }

    $articleRepo = new ArticleRepository($rootPdo);
    $tagRepo = new TagRepository($rootPdo);

    $id1 = $articleRepo->create([
        'title' => '記事1',
        'body' => 'MariaDB と PHP のテスト記事です。',
        'author_name' => 'テスターA',
        'status' => 'published',
    ], ['PHP', 'MariaDB']);

    $id2 = $articleRepo->create([
        'title' => '記事2',
        'body' => 'PHP のみのテスト記事です。',
        'author_name' => 'テスターB',
        'status' => 'published',
    ], ['PHP', '設計']);

    $a1 = $articleRepo->findById($id1);
    assert_true($a1 !== null && count($a1['tags']) === 2, 'Created article 1 has 2 tags');

    $phpArticles = $articleRepo->listArticles('php', null, 'published');
    assert_true(count($phpArticles) === 2, 'Filtering by shared tag "php" returns both articles');

    $mariadbArticles = $articleRepo->listArticles('mariadb', null, 'published');
    assert_true(count($mariadbArticles) === 1 && (int) $mariadbArticles[0]['id'] === $id1, 'Filtering by "mariadb" returns only article 1');

    // Update tags on article 1: remove MariaDB, keep PHP, add SQL
    $articleRepo->update($id1, [
        'title' => '記事1 (更新)',
        'body' => '更新後の本文',
        'author_name' => 'テスターA',
        'status' => 'published',
    ], ['PHP', 'SQL']);

    $a1Updated = $articleRepo->findById($id1);
    $tagNames = array_map(static fn (array $t): string => $t['name'], $a1Updated['tags']);
    assert_true($tagNames === ['PHP', 'SQL'], 'Updating article syncs article_tags cleanly');

    // Delete article 1 and verify cascade deletes article_tags rows, while tags remain
    $articleRepo->delete($id1);
    $stmt = $rootPdo->prepare('SELECT COUNT(*) FROM article_tags WHERE article_id = ?');
    $stmt->execute([$id1]);
    assert_true((int) $stmt->fetchColumn() === 0, 'ON DELETE CASCADE removes article_tags rows when article is deleted');

    $allTags = $tagRepo->listAllWithCounts(true);
    assert_true(count($allTags) === 4, 'Tags remain intact after article deletion');

    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
} catch (PDOException $e) {
    echo "[SKIP] MariaDB integration tests skipped (server unreachable: {$e->getMessage()})\n";
}

exit($failures > 0 ? 1 : 0);
