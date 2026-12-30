<?php
declare(strict_types=1);

final class Service
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getPublished(PDO $connection, int $limit = 8): array
    {
        if ($limit < 1 || $limit > 50) {
            throw new InvalidArgumentException('Service result limit must be between 1 and 50.');
        }

        $statement = $connection->prepare(
            'SELECT id, name, slug, summary, description, image_path, key_activities, customer_benefits
             FROM services
             WHERE status = :status
             ORDER BY sort_order ASC, name ASC
             LIMIT :limit'
        );
        $statement->bindValue(':status', 'published', PDO::PARAM_STR);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public static function getPublishedById(PDO $connection, int $id): ?array
    {
        $statement = $connection->prepare(
            'SELECT id, name, slug
             FROM services
             WHERE id = :id AND status = :status
             LIMIT 1'
        );
        $statement->execute(['id' => $id, 'status' => 'published']);
        $service = $statement->fetch();

        return is_array($service) ? $service : null;
    }

    public static function findPublishedBySlug(PDO $connection, string $slug): ?array
    {
        $statement = $connection->prepare(
            'SELECT id, name, slug, summary, description, image_path, key_activities, customer_benefits
             FROM services
             WHERE slug = :slug AND status = :status
             LIMIT 1'
        );
        $statement->execute(['slug' => $slug, 'status' => 'published']);
        $service = $statement->fetch();

        return is_array($service) ? $service : null;
    }
}
