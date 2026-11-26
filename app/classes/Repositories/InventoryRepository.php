<?php

/**
 * Репозиторий инвентаря игроков: получение списка предметов, экипировка, выдача и расчёт бонусов.
 */
class InventoryRepository
{
    /**
     * Активное PDO-подключение к базе данных.
     *
     * @var PDO
     */
    private PDO $db;

    /**
     * Создаёт экземпляр репозитория инвентаря.
     *
     * @param PDO $db Подключение к базе данных.
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Возвращает все записи инвентаря пользователя вместе с характеристиками предметов.
     *
     * @param int $userId Идентификатор пользователя.
     * @return list<array<string, mixed>>
     */
    public function getByUserId(int $userId): array 
    {
        $sql = "SELECT inventory.id AS inventory_id, inventory.is_equipped, items.id AS item_id,
                items.name, items.type, items.stat_bonus, items.rarity,
                items.description FROM inventory
                INNER JOIN items ON inventory.item_id = items.id
                WHERE inventory.user_id = :user_id
                ORDER BY inventory.id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * Добавляет предмет в инвентарь пользователя и возвращает ID записи инвентаря.
     *
     * @param int $userId Идентификатор пользователя.
     * @param int $itemId Идентификатор предмета из таблицы items.
     * @return int Идентификатор созданной записи в инвентаре.
     */
    public function getItem(int $userId, int $itemId): int 
    {
        $sql = "INSERT INTO inventory (user_id, item_id)
                VALUES (:user_id, :item_id)
                RETURNING id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute(['user_id' => $userId, 'item_id' => $itemId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Отмечает предмет в инвентаре пользователя как экипированный.
     *
     * @param int $inventoryId Идентификатор записи в таблице inventory.
     * @param int $userId Идентификатор владельца инвентаря.
     * @return bool True, если статус был обновлён.
     */
    public function equip(int $inventoryId, int $userId): bool 
    {
        $sql = "UPDATE inventory SET is_equipped = TRUE WHERE id = :inventory_id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['inventory_id' => $inventoryId, 'user_id' => $userId]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Снимает экипировку с предмета в инвентаре пользователя.
     *
     * @param int $inventoryId Идентификатор записи в таблице inventory.
     * @param int $userId Идентификатор владельца инвентаря.
     * @return bool True, если статус был обновлён.
     */
    public function unequip(int $inventoryId, int $userId): bool 
    {
        $sql = "UPDATE inventory SET is_equipped = FALSE WHERE id = :inventory_id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['inventory_id' => $inventoryId, 'user_id' => $userId]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Удаляет предмет из инвентаря пользователя.
     *
     * @param int $inventoryId Идентификатор записи в таблице inventory.
     * @param int $userId Идентификатор владельца инвентаря.
     * @return bool True, если запись была удалена.
     */
    public function removeItem(int $inventoryId, int $userId): bool 
    {
         $sql = "DELETE FROM inventory
                WHERE id = :inventory_id
                AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'inventory_id' => $inventoryId,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Возвращает суммарный бонус характеристик от всех экипированных предметов игрока.
     *
     * @param int $userId Идентификатор пользователя.
     * @return float Сумма stat_bonus экипированных предметов.
     */
    public function getDamageBonus(int $userId): float {
        $sql = "SELECT SUM(stat_bonus) from items WHERE id in (SELECT item_id from inventory where user_id = :user_id AND is_equipped = true)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return (float) ($stmt->fetchColumn() ?: 0);
    }
    
    /**
     * Выдаёт пользователю случайный предмет из каталога в неэкипированном состоянии.
     *
     * @param int|string $userId Идентификатор пользователя.
     * @return void
     */
    public function getRewardItem($userId): void 
    {
        $itemId = $this->db->query("SELECT id FROM items ORDER BY RANDOM() LIMIT 1")->fetchColumn();

        if ($itemId === false) {
            return;
        }

        $sql = "INSERT INTO inventory (user_id, item_id, is_equipped) VALUES (:user_id, :item_id, false)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'item_id' => (int) $itemId]);
    }
}