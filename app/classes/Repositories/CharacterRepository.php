<?php

/**
 * Репозиторий персонажей игроков: создание, получение, начисление наград, прокачка и обновление характеристик.
 */
class CharacterRepository
{
    /**
     * Активное PDO-подключение к базе данных.
     *
     * @var PDO
     */
    private PDO $db;

    /**
     * Создаёт экземпляр репозитория персонажей.
     *
     * @param PDO $db Подключение к базе данных.
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Возвращает данные персонажа по идентификатору пользователя.
     *
     * @param int $userId Идентификатор пользователя.
     * @return array<string, mixed>|false Данные персонажа или false, если персонаж не найден.
     */
    public function getByUserId(int $userId): array|false 
    {
        $sql = "SELECT * FROM characters WHERE user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetch();
    }

    /**
     * Создаёт стартового персонажа для пользователя и возвращает его ID.
     *
     * @param int $userId Идентификатор пользователя.
     * @return int Идентификатор созданного персонажа.
     */
    public function create(int $userId): int
    {
        $sql = "INSERT INTO characters (user_id, level, gold, xp, max_xp, hp, max_hp, attack, defense)
                VALUES (:user_id, 1, 50, 0, 100, 100, 100, 15, 5)
                RETURNING id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Обновляет текущее здоровье персонажа при условии, что оно находится в пределах [0; max_hp].
     *
     * @param int $userId Идентификатор пользователя.
     * @param int $hp Новое значение здоровья.
     * @return bool True, если значение было обновлено.
     */
    public function updateHp(int $userId, int $hp): bool 
    {
        $sql = "UPDATE characters SET hp = :hp  WHERE user_id = :user_id AND :hp_check >= 0 AND :hp_max <= max_hp";

        $stmt = $this->db->prepare($sql);

        $stmt->execute(['hp' => $hp, 'user_id' => $userId, 'hp_check' => $hp, 'hp_max' => $hp]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Начисляет персонажу указанное количество золота.
     *
     * @param int $userId Идентификатор пользователя.
     * @param int $amount Количество золота (должно быть больше 0).
     * @return bool True, если золото успешно добавлено.
     */
    public function addGold(int $userId, int $amount): bool 
    {
        if ($amount <= 0) {
            return false;
        }

        $sql = "UPDATE characters SET gold = gold + :amount WHERE user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'amount' => $amount]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Начисляет опыт персонажу, пересчитывает уровни и характеристики при повышении уровня.
     *
     * Использует блокировку строки (FOR UPDATE) и управляет транзакцией, если она ещё не открыта.
     *
     * @param int $userId Идентификатор пользователя.
     * @param int $amount Количество опыта (должно быть больше 0).
     * @return bool True при успешном обновлении опыта, false — при некорректном $amount или отсутствии персонажа.
     * @throws Throwable При ошибке откатывает начатую транзакцию и пробрасывает исключение дальше.
     */
    public function addXp(int $userId, int $amount): bool 
    {
        if($amount <= 0) {
            return false;
        }

        $ownsTransaction = !$this->db->inTransaction();

        try{
            if($ownsTransaction){
                $this->db->beginTransaction();
            }

            $sql = "SELECT * FROM characters WHERE user_id = :user_id FOR UPDATE";

            $stmt = $this->db->prepare($sql);
            $stmt->execute(['user_id' => $userId]);

            $character = $stmt->fetch();

            if(!$character) {
                if($ownsTransaction) {
                    $this->db->rollBack();
                }

                return false;
            }

            $xp = (int) $character['xp'] + $amount;
            $level = (int) $character['level'];
            $maxXp = (int) $character['max_xp'];

            $maxHp = (int) $character['max_hp'];
            $hp = (int) $character['hp'];

            $attack = (int) $character['attack'];
            $defense = (int) $character['defense'];

            while($xp >= $maxXp) {
                $xp -= $maxXp;

                $level++;

                $maxXp = (int) ceil($maxXp * 1.5);

                $maxHp += 20;
                $hp += 20;

                $attack += 5;
                $defense += 2;
            }

            $sql = "UPDATE characters SET xp = :xp, level = :level, max_xp = :max_xp, hp = :hp, max_hp = :max_hp, attack = :attack, defense = :defense WHERE user_id = :user_id";

            $stmt = $this->db->prepare($sql);
            $stmt->execute(['xp' => $xp, 'level' => $level, 'max_xp' => $maxXp, 'hp' => $hp, 'max_hp' => $maxHp, 'attack' => $attack, 'defense' => $defense, 'user_id' => $userId]);

            if ($ownsTransaction) {
                $this->db->commit();
            }

            return true;
        } catch (Throwable $e) {
            if($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }

        return false;
    }

    /**
     * Списывает золото и увеличивает указанную характеристику ('attack' или 'defense') на 1.
     *
     * @param int $userId Идентификатор пользователя.
     * @param string $stat Название характеристики ('attack' или 'defense').
     * @param int $cost Стоимость улучшения в золоте (должна быть больше 0).
     * @return bool True, если характеристика улучшена, false — при нехватке золота или неверных параметрах.
     */
    public function upgradeStat(int $userId, string $stat, int $cost): bool
    {
        $columns = ['attack' => 'attack', 'defense' => 'defense'];

        if (!isset($columns[$stat]) || $cost <= 0) {
            return false;
        }

        $column = $columns[$stat];

        $sql = "UPDATE characters SET gold = gold - :cost, $column = $column + 1
                WHERE user_id = :user_id AND gold >= :min_gold";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['cost' => $cost, 'user_id' => $userId, 'min_gold' => $cost]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Задаёт новые значения атаки и защиты персонажа.
     *
     * @param int $userId Идентификатор пользователя.
     * @param int $attack Новое значение атаки (должно быть больше 0).
     * @param int $defense Новое значение защиты (должно быть больше 0).
     * @return bool True, если характеристики были обновлены.
     */
    public function updateStats(int $userId, int $attack, int $defense): bool 
    {
        if($attack <= 0 || $defense <= 0){
            return false;
        }

        $sql = "UPDATE characters SET attack = :attack, defense = :defense WHERE user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'attack' => $attack, 'defense' => $defense]);

        return $stmt->rowCount() > 0;
    }
}