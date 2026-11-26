<?php

/**
 * Репозиторий каталога предметов в базе данных.
 */
class ItemRepository
{
    /**
     * Активное PDO-подключение к базе данных.
     *
     * @var PDO
     */
    private PDO $db;

    /**
     * Создаёт экземпляр репозитория предметов.
     *
     * @param PDO $db Подключение к базе данных.
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Возвращает все предметы, отсортированные по убыванию ID.
     *
     * @return list<array<string, mixed>>
     */
    public function getAll(): array 
    {
        $sql = "SELECT * FROM items ORDER BY id DESC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Возвращает предмет по идентификатору.
     *
     * @param int|string $id Идентификатор предмета.
     * @return array<string, mixed>|false Данные предмета или false, если запись не найдена.
     */
    public function getById($id): array|false
    {
        $sql = "SELECT * FROM items WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Возвращает предметы указанного типа.
     *
     * @param string $type Тип предмета.
     * @return list<array<string, mixed>>
     */
    public function getByType(string $type): array
    {
        $sql = "SELECT * FROM items WHERE type = :type";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['type' => $type]);
        
        return $stmt->fetchAll();
    }

    /**
     * Создаёт новый предмет и возвращает его идентификатор.
     *
     * @param array<string, mixed> $data Данные предмета (name, type, stat_bonus, rarity, description).
     * @return int Идентификатор созданного предмета.
     */
    public function create(array $data): int 
    {
        $sql = "INSERT INTO items (name, type, stat_bonus, rarity, description)
                VALUES (:name, :type, :stat_bonus, :rarity, :description)
                RETURNING id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
                        'name' => $data['name'], 
                        'type' => $data['type'], 
                        'stat_bonus' => $data['stat_bonus'], 
                        'rarity' => $data['rarity'], 
                        'description' => $data['description']
                    ]);
        
        return (int) $stmt->fetchColumn();
    }

    /**
     * Обновляет данные существующего предмета по ID.
     *
     * @param int $id Идентификатор предмета.
     * @param array<string, mixed> $data Новые значения полей предмета.
     * @return bool True, если запись была обновлена.
     */
    public function update(int $id, array $data): bool 
    {
        $sql = "UPDATE items SET name = :name, type = :type, stat_bonus = :stat_bonus, rarity = :rarity, description = :description WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute(['id' => $id, 
                        'name' => $data['name'], 
                        'type' => $data['type'], 
                        'stat_bonus' => $data['stat_bonus'], 
                        'rarity' => $data['rarity'], 
                        'description' => $data['description']
                    ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Удаляет предмет по идентификатору.
     *
     * @param int $id Идентификатор предмета.
     * @return bool True, если предмет был удалён.
     */
    public function delete(int $id): bool 
    {
        $sql = "DELETE FROM items WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Выполняет поиск предметов по заданным фильтрам (название, тип, редкость).
     *
     * @param array<string, mixed> $criteria Критерии поиска ('name', 'type', 'rarity').
     * @return list<array<string, mixed>>
     */
    public function search(array $criteria): array 
    {
        $sql = "SELECT * FROM items WHERE 1=1";
        $params = [];

        if(!empty($criteria['name'])) {
            $sql .= " AND name ILIKE :name";
            $params['name'] = '%' . $criteria['name'] . '%';
        }

        if (!empty($criteria['type'])) {
            $sql .= " AND type = :type";
            $params['type'] = $criteria['type'];
        }

        if (!empty($criteria['rarity'])) {
            $sql .= " AND rarity = :rarity";
            $params['rarity'] = $criteria['rarity'];
        }

        $sql .= " ORDER BY id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}