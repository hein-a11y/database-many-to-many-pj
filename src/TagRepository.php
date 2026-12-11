<?php

declare(strict_types=1);

namespace App;

use PDO;

final class TagRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findOrCreateTagId(string $rawName): ?int
    {
        $name = Helpers::normalizeTagName($rawName);
        if ($name === '') {
            return null;
        }

        $slug = Helpers::slugifyTag($name);

        $select = $this->pdo->prepare('SELECT id FROM tags WHERE name = :name OR slug = :slug LIMIT 1');
        $select->execute(['name' => $name, 'slug' => $slug]);
        $existingId = $select->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO tags (name, slug) VALUES (:name, :slug)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );
        $insert->execute(['name' => $name, 'slug' => $slug]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllWithCounts(bool $publishedOnly = true, int $limit = 100): array
    {
        $statusFilter = $publishedOnly ? "AND a.status = 'published'" : '';
        $sql = "
            SELECT
                t.id,
                t.name,
                t.slug,
                t.created_at,
                COUNT(a.id) AS article_count
            FROM tags t
            LEFT JOIN article_tags at ON at.tag_id = t.id
            LEFT JOIN articles a ON a.id = at.article_id {$statusFilter}
            GROUP BY t.id, t.name, t.slug, t.created_at
            ORDER BY article_count DESC, t.name ASC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return string[]
     */
    public function listAllNames(): array
    {
        $stmt = $this->pdo->query('SELECT name FROM tags ORDER BY name ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, slug, created_at FROM tags WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function deleteById(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tags WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
