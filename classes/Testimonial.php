<?php
declare(strict_types=1);

final class Testimonial
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getPublished(PDO $connection, int $limit = 24, int $offset = 0): array
    {
        if ($limit < 1 || $limit > 100 || $offset < 0) {
            throw new InvalidArgumentException('Testimonial pagination values are invalid.');
        }

        $statement = $connection->prepare(
            'SELECT
                CASE WHEN name_public = 1 THEN customer_name ELSE NULL END AS customer_name,
                CASE WHEN name_public = 1 THEN role_or_company ELSE NULL END AS role_or_company,
                quote,
                CASE WHEN rating BETWEEN 1 AND 5 THEN rating ELSE NULL END AS rating,
                created_at
             FROM testimonials
             WHERE status = :status
             ORDER BY sort_order ASC, created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':status', 'published', PDO::PARAM_STR);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public static function countPublished(PDO $connection): int
    {
        $statement = $connection->prepare(
            'SELECT COUNT(*) FROM testimonials WHERE status = :status'
        );
        $statement->execute(['status' => 'published']);

        return (int) $statement->fetchColumn();
    }
}
