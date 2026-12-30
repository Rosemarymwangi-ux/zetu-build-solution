<?php
declare(strict_types=1);

final class Gallery
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getPublished(
        PDO $connection,
        int $limit = 24,
        int $offset = 0,
        ?string $categorySlug = null
    ): array {
        if ($limit < 1 || $limit > 100 || $offset < 0) {
            throw new InvalidArgumentException('Gallery pagination values are invalid.');
        }

        $sql = 'SELECT g.id, g.image_path, g.alt_text, g.caption,
                       s.name AS category_name, s.slug AS category_slug,
                       p.title AS project_title
                FROM gallery g
                LEFT JOIN projects p
                    ON p.id = g.project_id AND p.status = :project_status
                LEFT JOIN services s ON s.id = COALESCE(g.service_id, p.service_id)
                WHERE g.status = :status
                  AND (g.project_id IS NULL OR p.id IS NOT NULL)';
        $parameters = ['project_status' => 'published', 'status' => 'published'];

        if ($categorySlug !== null) {
            $sql .= ' AND s.slug = :category_slug';
            $parameters['category_slug'] = $categorySlug;
        }

        $sql .= ' ORDER BY g.sort_order ASC, g.created_at DESC, g.id DESC
                  LIMIT :limit OFFSET :offset';
        $statement = $connection->prepare($sql);
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public static function countPublished(PDO $connection, ?string $categorySlug = null): int
    {
        $sql = 'SELECT COUNT(*)
                FROM gallery g
                LEFT JOIN projects p
                    ON p.id = g.project_id AND p.status = :project_status
                LEFT JOIN services s ON s.id = COALESCE(g.service_id, p.service_id)
                WHERE g.status = :status
                  AND (g.project_id IS NULL OR p.id IS NOT NULL)';
        $parameters = ['project_status' => 'published', 'status' => 'published'];

        if ($categorySlug !== null) {
            $sql .= ' AND s.slug = :category_slug';
            $parameters['category_slug'] = $categorySlug;
        }

        $statement = $connection->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    /**
     * @return array<int, array{slug: string, name: string}>
     */
    public static function getPublishedCategories(PDO $connection): array
    {
        $statement = $connection->prepare(
            'SELECT DISTINCT s.slug, s.name
             FROM gallery g
             LEFT JOIN projects p
                 ON p.id = g.project_id AND p.status = :project_status
             INNER JOIN services s ON s.id = COALESCE(g.service_id, p.service_id)
             WHERE g.status = :status
               AND (g.project_id IS NULL OR p.id IS NOT NULL)
             ORDER BY s.sort_order ASC, s.name ASC'
        );
        $statement->execute(['project_status' => 'published', 'status' => 'published']);

        return $statement->fetchAll();
    }
}
