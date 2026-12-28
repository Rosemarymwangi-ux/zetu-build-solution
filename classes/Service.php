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
            'SELECT name, slug, summary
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
}
