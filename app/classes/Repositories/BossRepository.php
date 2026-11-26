
<?php

/**
 * Репозиторий боссов в базе данных.
 */
class BossRepository
{
    /**
     * Активное PDO-подключение к базе данных.
     *
     * @var PDO
     */
    private PDO $db;

    /**
     * Создаёт экземпляр репозитория боссов.
     *
     * @param PDO $db Подключение к базе данных.
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Возвращает список всех боссов, отсортированный по ID.
     *
     * @return list<array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = "SELECT * FROM bosses ORDER BY id";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Возвращает данные босса по идентификатору.
     *
     * @param int $id Идентификатор босса.
     * @return array<string, mixed>|false Данные босса или false, если запись не найдена.
     */
    public function getById(int $id): array|false
    {
        $sql = "SELECT * FROM bosses WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Создаёт нового босса и возвращает его идентификатор.
     *
     * @param string $name Имя босса.
     * @param int $hp Запас здоровья босса.
     * @param int $rewardGold Награда в золоте за победу.
     * @param int $rewardXp Награда в опыте за победу.
     * @return int Идентификатор созданного босса.
     */
    public function create(
        string $name,
        int $hp,
        int $rewardGold,
        int $rewardXp
    ): int {

        $sql = "INSERT INTO bosses
                (name, hp, reward_gold, reward_xp)
                VALUES (:name, :hp, :gold, :xp)
                RETURNING id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'name' => $name,
            'hp' => $hp,
            'gold' => $rewardGold,
            'xp' => $rewardXp
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Обновляет здоровье босса при условии, что новое значение не меньше 0.
     *
     * @param int $id Идентификатор босса.
     * @param int $hp Новое значение здоровья.
     * @return bool True, если здоровье было обновлено.
     */
    public function updateHp(int $id, int $hp): bool
    {
        $sql = "UPDATE bosses
                SET hp = :hp
                WHERE id = :id
                AND :hp_check >= 0";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
            'hp' => $hp,
            'hp_check' => $hp
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Удаляет босса по идентификатору.
     *
     * @param int $id Идентификатор босса.
     * @return bool True, если босс был удалён.
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM bosses WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
