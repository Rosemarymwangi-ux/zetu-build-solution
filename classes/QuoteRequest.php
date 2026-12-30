<?php
declare(strict_types=1);

final class QuoteRequest
{
    /**
     * @param array{
     *     service_id: int,
     *     name: string,
     *     email: string,
     *     phone: string,
     *     project_location: string,
     *     project_type: string,
     *     budget: ?string,
     *     preferred_start_date: ?string,
     *     details: string
     * } $data
     */
    public static function create(PDO $connection, array $data): int
    {
        $statement = $connection->prepare(
            'INSERT INTO quote_requests (
                service_id, name, email, phone, project_location, project_type,
                budget, preferred_start_date, details
             ) VALUES (
                :service_id, :name, :email, :phone, :project_location, :project_type,
                :budget, :preferred_start_date, :details
             )'
        );
        $statement->execute([
            'service_id' => $data['service_id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'project_location' => $data['project_location'],
            'project_type' => $data['project_type'],
            'budget' => $data['budget'],
            'preferred_start_date' => $data['preferred_start_date'],
            'details' => $data['details'],
        ]);

        return (int) $connection->lastInsertId();
    }
}
