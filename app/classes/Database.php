<?php

/**
 * Управляет подключением к базе данных PostgreSQL через PDO.
 */
class Database 
{
    /**
     * Активное PDO-соединение с базой данных.
     *
     * @var PDO
     */
    private PDO $connection;

    /**
     * Инициализирует PDO-подключение к PostgreSQL из переменных окружения.
     *
     * @throws RuntimeException Если не удалось установить соединение с базой данных.
     */
    public function __construct()
    {
        $host = getenv('DB_HOST') ?: 'localhost';
        $port = getenv('DB_PORT') ?: '5432';
        $dbname = getenv('DB_NAME') ?: 'game_database';
        $user = getenv('DB_USER') ?: 'postgres';
        $password = getenv('DB_PASSWORD') ?: 'mysecretpassword';

        $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";

        try {
            $this->connection = new PDO(
                $dsn,
                $user,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Database connection failed. ', 0, $e
            );
        }
    }

    /**
     * Возвращает экземпляр подключения PDO.
     *
     * @return PDO
     */
    public function getConnection(): PDO 
    {
        return $this->connection;
    }
}