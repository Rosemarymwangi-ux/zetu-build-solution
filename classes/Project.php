<?php
declare(strict_types=1);

final class Project
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getPublished(
        PDO $connection,
        int $limit = 3,
        int $offset = 0,
        ?string $categorySlug = null
    ): array {
        if ($limit < 1 || $limit > 50 || $offset < 0) {
            throw new InvalidArgumentException('Project pagination values are invalid.');
        }

        $sql = 'SELECT p.id, p.title, p.slug, p.summary, p.description, p.location,
                       p.started_on, p.completed_on, p.cover_image_path,
                       (SELECT pi.image_path
                        FROM project_images pi
                        WHERE pi.project_id = p.id
                        ORDER BY pi.sort_order ASC, pi.id ASC
                        LIMIT 1) AS project_image_path,
                       s.name AS category_name, s.slug AS category_slug
                FROM projects p
                LEFT JOIN services s ON s.id = p.service_id
                WHERE p.status = :status';
        $parameters = ['status' => 'published'];

        if ($categorySlug !== null) {
            $sql .= ' AND s.slug = :category_slug';
            $parameters['category_slug'] = $categorySlug;
        }

        $sql .= ' ORDER BY p.completed_on DESC, p.created_at DESC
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
                FROM projects p
                LEFT JOIN services s ON s.id = p.service_id
                WHERE p.status = :status';
        $parameters = ['status' => 'published'];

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
             FROM projects p
             INNER JOIN services s ON s.id = p.service_id
             WHERE p.status = :status
             ORDER BY s.sort_order ASC, s.name ASC'
        );
        $statement->execute(['status' => 'published']);

        return $statement->fetchAll();
    }

    public static function findPublishedBySlug(PDO $connection, string $slug): ?array
    {
        $statement = $connection->prepare(
            'SELECT p.id, p.title, p.slug, p.summary, p.description, p.location,
                    p.started_on, p.completed_on, p.cover_image_path,
                    s.name AS category_name, s.slug AS category_slug
             FROM projects p
             LEFT JOIN services s ON s.id = p.service_id
             WHERE p.slug = :slug AND p.status = :status
             LIMIT 1'
        );
        $statement->execute(['slug' => $slug, 'status' => 'published']);
        $project = $statement->fetch();

        return is_array($project) ? $project : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getPublishedImages(PDO $connection, int $projectId): array
    {
        $statement = $connection->prepare(
            'SELECT pi.image_path, pi.alt_text, pi.caption
             FROM project_images pi
             INNER JOIN projects p ON p.id = pi.project_id
             WHERE pi.project_id = :project_id AND p.status = :status
             ORDER BY pi.sort_order ASC, pi.id ASC'
        );
        $statement->execute(['project_id' => $projectId, 'status' => 'published']);

        return $statement->fetchAll();
    }
}
