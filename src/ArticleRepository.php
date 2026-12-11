<?php

declare(strict_types=1);

namespace App;

use PDO;
use Throwable;

final class ArticleRepository
{
    private readonly TagRepository $tagRepo;

    public function __construct(private readonly PDO $pdo)
    {
        $this->tagRepo = new TagRepository($pdo);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listArticles(
        ?string $tagSlug = null,
        ?string $searchQuery = null,
        ?string $status = 'published',
        int $limit = 50
    ): array {
        $joins = [];
        $where = [];
        $params = [];

        if ($tagSlug !== null && $tagSlug !== '') {
            $joins[] = 'INNER JOIN article_tags at_filter ON at_filter.article_id = a.id';
            $joins[] = 'INNER JOIN tags t_filter ON t_filter.id = at_filter.tag_id';
            $where[] = 't_filter.slug = :tag_slug';
            $params['tag_slug'] = $tagSlug;
        }

        if ($status !== null && in_array($status, ['published', 'draft'], true)) {
            $where[] = 'a.status = :status';
            $params['status'] = $status;
        }

        if ($searchQuery !== null && trim($searchQuery) !== '') {
            $escapedLike = '%' . addcslashes(trim($searchQuery), '%_\\') . '%';
            $where[] = '(a.title LIKE :q_title OR a.body LIKE :q_body OR a.author_name LIKE :q_author)';
            $params['q_title'] = $escapedLike;
            $params['q_body'] = $escapedLike;
            $params['q_author'] = $escapedLike;
        }

        $sql = 'SELECT DISTINCT a.id, a.title, a.body, a.excerpt, a.author_name, a.likes_count, a.status, a.published_at, a.created_at, a.updated_at FROM articles a';
        if ($joins !== []) {
            $sql .= ' ' . implode(' ', $joins);
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $articles = $stmt->fetchAll();
        return $this->attachTagsToArticles($articles);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, body, excerpt, author_name, likes_count, status, published_at, created_at, updated_at
             FROM articles
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $article = $stmt->fetch();
        if ($article === false) {
            return null;
        }

        $articles = $this->attachTagsToArticles([$article]);
        return $articles[0];
    }

    /**
     * @param string[] $tagNames
     */
    public function create(array $data, array $tagNames): int
    {
        $this->pdo->beginTransaction();
        try {
            $status = ($data['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
            $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
            $excerpt = Helpers::buildExcerpt($data['body']);

            $stmt = $this->pdo->prepare(
                'INSERT INTO articles (title, body, excerpt, author_name, status, published_at)
                 VALUES (:title, :body, :excerpt, :author_name, :status, :published_at)'
            );
            $stmt->execute([
                'title' => $data['title'],
                'body' => $data['body'],
                'excerpt' => $excerpt,
                'author_name' => $data['author_name'],
                'status' => $status,
                'published_at' => $publishedAt,
            ]);

            $articleId = (int) $this->pdo->lastInsertId();
            $this->syncArticleTags($articleId, $tagNames);

            $this->pdo->commit();
            return $articleId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param string[] $tagNames
     */
    public function update(int $id, array $data, array $tagNames): void
    {
        $this->pdo->beginTransaction();
        try {
            $existing = $this->findById($id);
            if ($existing === null) {
                throw new \RuntimeException("記事が見つかりません (ID: {$id})");
            }

            $status = ($data['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
            $publishedAt = $existing['published_at'];
            if ($status === 'published' && ($publishedAt === null || $publishedAt === '')) {
                $publishedAt = date('Y-m-d H:i:s');
            } elseif ($status === 'draft') {
                $publishedAt = null;
            }

            $excerpt = Helpers::buildExcerpt($data['body']);

            $stmt = $this->pdo->prepare(
                'UPDATE articles
                 SET title = :title,
                     body = :body,
                     excerpt = :excerpt,
                     author_name = :author_name,
                     status = :status,
                     published_at = :published_at
                 WHERE id = :id'
            );
            $stmt->execute([
                'title' => $data['title'],
                'body' => $data['body'],
                'excerpt' => $excerpt,
                'author_name' => $data['author_name'],
                'status' => $status,
                'published_at' => $publishedAt,
                'id' => $id,
            ]);

            $this->syncArticleTags($id, $tagNames);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM articles WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function incrementLikes(int $id): int
    {
        $stmt = $this->pdo->prepare('UPDATE articles SET likes_count = likes_count + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $countStmt = $this->pdo->prepare('SELECT likes_count FROM articles WHERE id = :id LIMIT 1');
        $countStmt->execute(['id' => $id]);
        $count = $countStmt->fetchColumn();
        return $count === false ? 0 : (int) $count;
    }

    /**
     * @param string[] $tagNames
     */
    private function syncArticleTags(int $articleId, array $tagNames): void
    {
        $delete = $this->pdo->prepare('DELETE FROM article_tags WHERE article_id = :article_id');
        $delete->execute(['article_id' => $articleId]);

        if ($tagNames === []) {
            return;
        }

        $tagIds = [];
        foreach ($tagNames as $name) {
            $tagId = $this->tagRepo->findOrCreateTagId($name);
            if ($tagId !== null) {
                $tagIds[$tagId] = true;
            }
        }

        $insert = $this->pdo->prepare('INSERT IGNORE INTO article_tags (article_id, tag_id) VALUES (:article_id, :tag_id)');
        foreach (array_keys($tagIds) as $tagId) {
            $insert->execute([
                'article_id' => $articleId,
                'tag_id' => $tagId,
            ]);
        }
    }

    /**
     * Batch-loads tags for a list of articles in one query (avoids N+1).
     *
     * @param array<int, array<string, mixed>> $articles
     * @return array<int, array<string, mixed>>
     */
    private function attachTagsToArticles(array $articles): array
    {
        if ($articles === []) {
            return [];
        }

        $articleIds = array_map(static fn (array $a): int => (int) $a['id'], $articles);
        $placeholders = implode(',', array_fill(0, count($articleIds), '?'));

        $sql = "
            SELECT at.article_id, t.id, t.name, t.slug
            FROM article_tags at
            INNER JOIN tags t ON t.id = at.tag_id
            WHERE at.article_id IN ({$placeholders})
            ORDER BY t.name ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($articleIds);

        $tagsByArticle = [];
        foreach ($stmt->fetchAll() as $row) {
            $aid = (int) $row['article_id'];
            $tagsByArticle[$aid][] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'slug' => $row['slug'],
            ];
        }

        foreach ($articles as &$article) {
            $aid = (int) $article['id'];
            $article['tags'] = $tagsByArticle[$aid] ?? [];
        }
        unset($article);

        return $articles;
    }
}
