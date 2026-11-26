<?php

/**
 * Репозиторий рейтинга лучших игроков по уровню, опыту и золоту.
 */
class LeaderboardRepository 
{
    /**
     * Активное PDO-подключение к базе данных.
     *
     * @var PDO
     */
    private PDO $db;

    /**
     * Создаёт экземпляр репозитория таблицы лидеров.
     *
     * @param PDO $db Подключение к базе данных.
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Возвращает топ-10 игроков с ролью 'player', отсортированных по уровню, опыту и золоту.
     *
     * @return list<array<string, mixed>>
     */
    public function getTopPlayers(): array 
    {
        $sql = "SELECT
                    u.username,
                    c.level,
                    c.xp,
                    c.gold
                FROM users u
                JOIN characters c ON c.user_id = u.id
                WHERE u.role = 'player'
                ORDER BY
                    c.level DESC,
                    c.xp DESC,
                    c.gold DESC
                LIMIT 10";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }
}