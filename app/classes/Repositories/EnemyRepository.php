<?php

/**
 * Репозиторий противников для боевых сцен.
 */
class EnemyRepository 
{
    /**
     * Активное PDO-подключение к базе данных.
     *
     * @var PDO
     */
    private PDO $db;

    /**
     * Создаёт экземпляр репозитория противников.
     *
     * @param PDO $db Подключение к базе данных.
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Возвращает список всех противников, отсортированный по ID.
     *
     * @return list<array<string, mixed>>
     */
    public function getAll(): array 
    {
        $sql = "SELECT * FROM enemies ORDER BY id";
        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Находит противника по идентификатору.
     *
     * @param int $id Идентификатор противника.
     * @return array<string, mixed>|false Данные противника или false, если запись не найдена.
     */
    public function getById(int $id): array|false 
    {
        $sql = "SELECT * FROM enemies WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }
}