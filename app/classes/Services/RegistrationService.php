<?php

/**
 * Сервис транзакционной регистрации пользователя и создания его стартового персонажа.
 */
class RegistrationService
{
    /**
     * Подключение к базе данных для управления транзакциями.
     *
     * @var PDO
     */
    private PDO $db;
    /**
     * Репозиторий пользователей.
     *
     * @var UserRepository
     */
    private UserRepository $users;
    /**
     * Репозиторий персонажей.
     *
     * @var CharacterRepository
     */
    private CharacterRepository $characters;

    /**
     * Создаёт экземпляр сервиса регистрации.
     *
     * @param PDO $db Подключение к базе данных.
     * @param UserRepository $users Репозиторий пользователей.
     * @param CharacterRepository $characters Репозиторий персонажей.
     */
    public function __construct(
        PDO $db,
        UserRepository $users,
        CharacterRepository $characters
    ) {
        $this->db = $db;
        $this->users = $users;
        $this->characters = $characters;
    }

    /**
     * Создаёт пользователя и связанного с ним персонажа в рамках одной транзакции.
     *
     * @param string $username Имя пользователя.
     * @param string $email Email-адрес.
     * @param string $password Пароль в открытом виде.
     * @return int Идентификатор созданного пользователя.
     * @throws Throwable При ошибке откатывает транзакцию и пробрасывает исключение дальше.
     */
    public function register(string $username, string $email, string $password): int 
    {
        try {
            $this->db->beginTransaction();

            $userId = $this->users->create($username, $email, $password);

            $this->characters->create($userId);
            
            $this->db->commit();

            return $userId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }

            throw $e;
        }
    }
}