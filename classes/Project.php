<?php
declare(strict_types=1);

final class Project
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getPublished(PDO $connection, int $limit = 3): array
    {
        if ($limit < 1 || $limit > 50) {
            throw new InvalidArgumentException('Project result limit must be between 1 and 50.');
        }

        $statement = $connection->prepare(
            'SELECT title, slug, summary, location, completed_on, cover_image_path
             FROM projects
             WHERE status = :status
             ORDER BY completed_on DESC, created_at DESC
             LIMIT :limit'
        );
        $statement->bindValue(':status', 'published', PDO::PARAM_STR);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
}
