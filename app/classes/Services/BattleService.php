<?php

/**
 * Сервис боевой логики: состояние боя в сессии, расчёт урона, смена противника и выдача наград.
 */
class BattleService
{
    /**
     * Подключение к базе данных для транзакционного начисления наград.
     *
     * @var PDO
     */
    private PDO $db;
    /**
     * Репозиторий противников.
     *
     * @var EnemyRepository
     */
    private EnemyRepository $enemies;
    /**
     * Репозиторий персонажей.
     *
     * @var CharacterRepository
     */
    private CharacterRepository $characters;
    /**
     * Репозиторий инвентаря.
     *
     * @var InventoryRepository
     */
    private InventoryRepository $inventory;

    /**
     * Создаёт экземпляр боевого сервиса.
     *
     * @param PDO $db Подключение к базе данных.
     * @param EnemyRepository $enemies Репозиторий противников.
     * @param CharacterRepository $characters Репозиторий персонажей.
     * @param InventoryRepository $inventory Репозиторий инвентаря.
     */
    public function __construct(PDO $db, EnemyRepository $enemies, CharacterRepository $characters, InventoryRepository $inventory)
    {
        $this->db = $db;
        $this->enemies = $enemies;
        $this->characters = $characters;
        $this->inventory = $inventory;
    }

    /**
     * Возвращает текущее состояние боя игрока или запускает новый бой.
     *
     * @param int $userId Идентификатор пользователя.
     * @return array<string, mixed>|false Данные противника с текущим HP и флагом поражения либо false, если противников нет.
     */
    public function getBattle(int $userId): array|false 
    {
        if (!isset($_SESSION['battles'][$userId])) {
            return $this->startBattle($userId);
        }

        $battle = $_SESSION['battles'][$userId];

        $enemy = $this->enemies->getById((int) $battle['enemy_id']);

        if ($enemy === false) {
            return $this->startBattle($userId);
        }

        $enemy['current_hp'] = $battle['current_hp'];
        $enemy['defeated'] = $battle['current_hp'] <= 0;

        return $enemy;
    }

    /**
     * Инициализирует новый бой с первым доступным противником и сохраняет состояние в сессии.
     *
     * @param int $userId Идентификатор пользователя.
     * @return array<string, mixed>|false Данные стартового противника либо false, если список противников пуст.
     */
    public function startBattle(int $userId): array|false
    {
        $enemies = $this->enemies->getAll();

        if (empty($enemies)) {
            return false;
        }

        $enemy = $enemies[0];

        $_SESSION['battles'][$userId] = [
            'enemy_id' => (int) $enemy['id'],
            'current_hp' => (int) $enemy['max_hp']
        ];

        $enemy['current_hp'] = (int) $enemy['max_hp'];
        $enemy['defeated'] = false;

        return $enemy;
    }

    /**
     * Выполняет удар персонажа по текущему противнику и при победе начисляет золото, опыт и предмет.
     *
     * @param int $userId Идентификатор пользователя.
     * @return array{success: bool, message: string, defeated?: bool, damage?: int} Результат хода атаки.
     * @throws Throwable При сбое транзакции начисления наград откатывает изменения и пробрасывает исключение.
     */
    public function attack(int $userId): array
    {
        $battle = $this->getBattle($userId);

        if ($battle === false) {
            return [
                'success' => false,
                'message' => 'Противники пока отсутствуют.'
            ];
        }

        if ($battle['defeated']) {
            return [
                'success' => false,
                'message' => 'Противник уже побеждён.'
            ];
        }

        $character = $this->characters->getByUserId($userId);

        if ($character === false) {
            return [
                'success' => false,
                'message' => 'Персонаж не найден.'
            ];
        }

        // Урон зависит от атаки персонажа и защиты противника.
        $damage = max(
            1,
            (int) $character['attack'] - (int) $battle['defense']
        ) + (int) $this->inventory->getDamageBonus($userId);

        $newHp = max(0, (int) $battle['current_hp'] - $damage);

        $_SESSION['battles'][$userId]['current_hp'] = $newHp;

        // Если противник побеждён, начисляем награды.
        if ($newHp === 0) {
            try {
                $this->db->beginTransaction();

                $goldAdded = $this->characters->addGold(
                    $userId,
                    (int) $battle['gold_reward']
                );

                $xpAdded = $this->characters->addXp(
                    $userId,
                    (int) $battle['xp_reward']
                );

                if (!$goldAdded || !$xpAdded) {
                    throw new RuntimeException(
                        'Failed to update character rewards.'
                    );
                }

                $this->inventory->getRewardItem($userId);

                $this->db->commit();

            } catch (Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }

                $_SESSION['battles'][$userId]['current_hp'] =
                    (int) $battle['current_hp'];

                throw $e;
            }

            return [
                'success' => true,
                'defeated' => true,
                'damage' => $damage,
                'message' => 'Победа! Получено золото: '
                    . $battle['gold_reward']
                    . ', опыт: '
                    . $battle['xp_reward']
            ];
        }

        return [
            'success' => true,
            'defeated' => false,
            'damage' => $damage,
            'message' => 'Нанесён урон: ' . $damage
        ];
    }

    /**
     * Переключает игрока на следующего противника по кругу и сбрасывает его здоровье в сессии.
     *
     * @param int $userId Идентификатор пользователя.
     * @return array<string, mixed>|false Данные следующего противника либо false, если противников нет.
     */
    public function nextEnemy(int $userId): array|false
    {
        $enemies = $this->enemies->getAll();

        if (empty($enemies)) {
            return false;
        }

        $currentId = $_SESSION['battles'][$userId]['enemy_id'] ?? 0;

        $currentIndex = 0;

        foreach ($enemies as $index => $enemy) {
            if ((int) $enemy['id'] === (int) $currentId) {
                $currentIndex = $index;
                break;
            }
        }

        $nextIndex = ($currentIndex + 1) % count($enemies);
        $enemy = $enemies[$nextIndex];

        $_SESSION['battles'][$userId] = [
            'enemy_id' => (int) $enemy['id'],
            'current_hp' => (int) $enemy['max_hp']
        ];

        $enemy['current_hp'] = (int) $enemy['max_hp'];
        $enemy['defeated'] = false;

        return $enemy;
    }
}
