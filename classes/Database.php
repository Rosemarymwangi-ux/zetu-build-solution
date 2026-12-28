<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

final class Database
{
    private static ?self $instance = null;
    private ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        $config = database_config();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            $this->connection = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $exception) {
            error_log('Database connection failed: ' . $exception->getMessage());
            throw new RuntimeException('Unable to connect to the database. Check the server and database configuration.', 0, $exception);
        }

        return $this->connection;
    }

    /**
     * Prepare and execute a statement with bound values; identifiers must remain trusted SQL.
     *
     * @param array<string|int, mixed> $parameters
     */
    public function execute(string $sql, array $parameters = []): PDOStatement
    {
        $statement = $this->getConnection()->prepare($sql);
        $statement->execute($parameters);

        return $statement;
    }

    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new LogicException('Database instances cannot be unserialized.');
    }
}
