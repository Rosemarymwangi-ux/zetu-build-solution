<?php
declare(strict_types=1);

final class Enquiry
{
    /**
     * @param array{name: string, email: string, phone: ?string, subject: string, message: string} $data
     */
    public static function create(PDO $connection, array $data): int
    {
        $statement = $connection->prepare(
            'INSERT INTO enquiries (name, email, phone, subject, message)
             VALUES (:name, :email, :phone, :subject, :message)'
        );
        $statement->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'subject' => $data['subject'],
            'message' => $data['message'],
        ]);

        return (int) $connection->lastInsertId();
    }
}
