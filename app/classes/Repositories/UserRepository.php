<?php

declare(strict_types=1);

/**
 * Репозиторий для работы с пользователями и токенами сброса пароля в PostgreSQL.
 */

class UserRepository
{
    /**
     * Активное PDO-подключение к базе данных.
     *
     * @var PDO
     */
    private PDO $db;

    /**
     * Создаёт экземпляр репозитория пользователей.
     *
     * @param PDO $db Подключение к базе данных.
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Находит пользователя по идентификатору (без хеша пароля).
     *
     * @param int $id Идентификатор пользователя.
     * @return array<string, mixed>|false Данные пользователя или false, если запись не найдена.
     */
    public function getById(int $id): array|false
    {
        $sql = "SELECT id, username, email, role, created_at FROM users WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Находит пользователя по email-адресу.
     *
     * @param string $email Email-адрес пользователя.
     * @return array<string, mixed>|false Данные пользователя или false, если запись не найдена.
     */
    public function getByEmail(string $email): array|false
    {
        $sql = "SELECT * FROM users WHERE email = :email";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);

        return $stmt->fetch();
    }

    /**
     * Проверяет, зарегистрирован ли указанный email в системе.
     *
     * @param string $email Проверяемый email-адрес.
     * @return bool
     */
    public function emailExists(string $email): bool 
    {
        $sql = "SELECT EXISTS(SELECT 1 FROM users WHERE email = :email)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Создаёт нового пользователя с хешированными паролями и возвращает его ID.
     *
     * @param string $username Имя пользователя.
     * @param string $email Email-адрес.
     * @param string $password Пароль в открытом виде.
     * @param string $role Роль пользователя ('player' или 'admin').
     * @param string|null $adminPassword Дополнительный пароль панели администратора (если задан).
     * @return int Идентификатор созданного пользователя.
     */
    public function create(string $username, string $email, string $password, string $role = 'player', ?string $adminPassword = null): int 
    {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $adminHash = $adminPassword === null ? null : password_hash($adminPassword, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (username, email, password_hash, role, admin_password_hash)
                VALUES (:username, :email, :password_hash, :role, :admin_hash)
                RETURNING id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute(['username' => $username, 'email' => $email, 'password_hash' => $passwordHash, 'role' => $role, 'admin_hash' => $adminHash]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Проверяет дополнительный пароль доступа к панели администратора.
     *
     * @param int $id Идентификатор пользователя-администратора.
     * @param string $password Введённый пароль админ-панели.
     * @return bool
     */
    public function verifyAdminPassword(int $id, string $password): bool
    {
        $stmt = $this->db->prepare("SELECT admin_password_hash FROM users WHERE id = :id AND role = 'admin'");
        $stmt->execute(['id' => $id]);

        $hash = $stmt->fetchColumn();

        return is_string($hash) && $hash !== '' && password_verify($password, $hash);
    }

    /**
     * Возвращает список всех пользователей, отсортированный по ID.
     *
     * @return list<array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = "SELECT id, username, email, role, created_at FROM users ORDER BY id";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Сохраняет новый одноразовый хеш токена сброса пароля со сроком жизни 1 час.
     *
     * @param int $userId Идентификатор пользователя.
     * @param string $tokenHash SHA-256 хеш токена сброса пароля.
     * @return void
     */
    public function createResetToken(int $userId, string $tokenHash): void
    {
        $this->db->prepare("DELETE FROM password_resets WHERE user_id = :user_id")
            ->execute(['user_id' => $userId]);

        $sql = "INSERT INTO password_resets (user_id, token_hash, expires_at)
                VALUES (:user_id, :token_hash, NOW() + INTERVAL '1 hour')";

        $this->db->prepare($sql)->execute(['user_id' => $userId, 'token_hash' => $tokenHash]);
    }

    /**
     * Возвращает ID пользователя по неистёкшему хешу токена сброса пароля.
     *
     * @param string $tokenHash SHA-256 хеш токена сброса пароля.
     * @return int|false Идентификатор пользователя или false, если токен недействителен или просрочен.
     */
    public function getUserIdByResetToken(string $tokenHash): int|false
    {
        $sql = "SELECT user_id FROM password_resets WHERE token_hash = :token_hash AND expires_at > NOW()";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['token_hash' => $tokenHash]);

        $id = $stmt->fetchColumn();

        return $id === false ? false : (int) $id;
    }

    /**
     * Удаляет все токены сброса пароля для указанного пользователя.
     *
     * @param int $userId Идентификатор пользователя.
     * @return void
     */
    public function deleteResetTokens(int $userId): void
    {
        $this->db->prepare("DELETE FROM password_resets WHERE user_id = :user_id")
            ->execute(['user_id' => $userId]);
    }

    /**
     * Проверяет email и пароль пользователя и возвращает его данные без поля password_hash.
     *
     * @param string $email Email-адрес пользователя.
     * @param string $password Пароль в открытом виде.
     * @return array<string, mixed>|false Данные пользователя при успехе либо false при ошибке.
     */
    public function verifyPassword(string $email, string $password): array|false
    {
        $user = $this->getByEmail($email);

        if(!$user) {
            return false;
        }

        if(!password_verify($password, $user['password_hash'])) {
            return false;
        }

        unset($user['password_hash']);

        return $user;
    }

    /**
     * Обновляет имя пользователя.
     *
     * @param string $newUsername Новое имя пользователя.
     * @param int $id Идентификатор пользователя.
     * @return bool True, если запись была обновлена.
     */
    public function updateUsername(string $newUsername, int $id): bool 
    {
        $sql = "UPDATE users SET username = :username WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['username' => $newUsername, 'id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Обновляет хеш пароля пользователя.
     *
     * @param int $id Идентификатор пользователя.
     * @param string $newPassword Новый пароль в открытом виде.
     * @return bool True, если пароль был обновлён.
     */
    public function changePassword(int $id, string $newPassword): bool
    {
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $sql = "UPDATE users SET password_hash = :password_hash WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['password_hash' => $passwordHash, 'id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Удаляет пользователя по идентификатору.
     *
     * @param int $id Идентификатор пользователя.
     * @return bool True, если пользователь был удалён.
     */
    public function delete(int $id): bool 
    {
        $sql = "DELETE FROM users WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}