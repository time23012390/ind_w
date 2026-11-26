<?php

/**
 * Сервис аутентификации, регистрации и восстановления паролей пользователей.
 */
class AuthService
{
    /**
     * Репозиторий пользователей.
     *
     * @var UserRepository
     */
    private UserRepository $users;
    /**
     * Валидатор пользовательских данных.
     *
     * @var UserValidator
     */
    private UserValidator $validator;
    /**
     * Сервис транзакционной регистрации.
     *
     * @var RegistrationService
     */
    private RegistrationService $registration;

    /**
     * Создаёт экземпляр сервиса аутентификации.
     *
     * @param UserRepository $users Репозиторий пользователей.
     * @param UserValidator $validator Валидатор пользовательских данных.
     * @param RegistrationService $registration Сервис транзакционной регистрации.
     */
    public function __construct(UserRepository $users, UserValidator $validator, RegistrationService $registration)
    {
        $this->users = $users;
        $this->validator = $validator;
        $this->registration = $registration;
    }

    /**
     * Валидирует данные и регистрирует нового игрока.
     *
     * @param string $username Имя пользователя.
     * @param string $email Email-адрес.
     * @param string $password Пароль в открытом виде.
     * @return array{success: bool, user_id?: int, errors: list<string>} Результат регистрации.
     * @throws PDOException Если возникла ошибка БД, не связанная с дубликатом email (код 23505).
     */
    public function register(string $username, string $email, string $password): array 
    {
        $username = trim($username);
        $email = trim($email);

        $errors = $this->validator->validateRegistration($username, $email, $password);

        if (!empty($errors)){
            return ['success' => false,
                'errors' => $errors];
        }

        try {
            $userId = $this->registration->register($username, $email, $password);

            return [
                'success' => true,
                'user_id' => $userId,
                'errors' => []
            ];
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                return [
                    'success' => false,
                    'errors' => ['Email is already registered.']
                ];
            }
            throw $e;
        }
    }

    /**
     * Проверяет учётные данные пользователя и сохраняет сессию при успешном входе.
     *
     * @param string $email Email-адрес.
     * @param string $password Пароль в открытом виде.
     * @return bool True при успешной авторизации, false — если данные неверны.
     */
    public function login(
        string $email,
        string $password
    ): bool {

        $user = $this->users->verifyPassword(
            $email,
            $password
        );

        if (!$user) {
            return false;
        }

        // Создаём новую идентификатор сессии
        session_regenerate_id(true);

        // Сохраняем информацию о пользователе
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        return true;
    }

    /**
     * Очищает данные сессии, удаляет cookie сессии и завершает сессию.
     *
     * @return void
     */
    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite']
                ]
            );
        }

        session_destroy();
    }

    /**
     * Проверяет, авторизован ли в данный момент пользователь.
     *
     * @return bool
     */
    public function isAuthenticated(): bool
    {
        return $this->getCurrentUser() !== false;
    }

    /**
     * Возвращает актуальные данные текущего пользователя из БД либо false, если сессия неактивна.
     *
     * @return array<string, mixed>|false
     */
    public function getCurrentUser(): array|false
    {
        if (!isset($_SESSION['user']['id'])) {
            return false;
        }

        $user = $this->users->getById(
            (int) $_SESSION['user']['id']
        );

        if ($user === false) {
            unset($_SESSION['user']);
        }

        return $user;
    }

    /**
     * Создаёт учётную запись пользователя с ролью администратора и паролем админ-панели.
     *
     * @param string $username Имя пользователя.
     * @param string $email Email-адрес.
     * @param string $password Основной пароль пользователя.
     * @param string $adminPassword Пароль доступа к панели администратора.
     * @return array{success: bool, errors: list<string>} Результат создания администратора.
     * @throws PDOException Если возникла ошибка БД, не связанная с дубликатом email (код 23505).
     */
    public function registerAdmin(string $username, string $email, string $password, string $adminPassword): array
    {
        $username = trim($username);
        $email = trim($email);

        $errors = $this->validator->validateRegistration($username, $email, $password);

        if (!$this->validator->validatePassword($adminPassword)) {
            $errors[] = 'Admin panel password must contain at least 8 characters.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        try {
            $this->users->create($username, $email, $password, 'admin', $adminPassword);

            return ['success' => true, 'errors' => []];
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                return ['success' => false, 'errors' => ['Email is already registered.']];
            }
            throw $e;
        }
    }

    /**
     * Генерирует токен сброса пароля, отправляет ссылку на email и возвращает её.
     *
     * @param string $email Email-адрес пользователя.
     * @return string|null Ссылка сброса пароля или null, если пользователь с таким email не найден.
     */
    public function requestPasswordReset(string $email): ?string
    {
        $user = $this->users->getByEmail(trim($email));

        if (!$user) {
            return null;
        }

        $token = bin2hex(random_bytes(32));

        $this->users->createResetToken((int) $user['id'], hash('sha256', $token));

        // Базовый адрес лучше задать в APP_URL (заголовок Host может быть подделан)
        $baseUrl = rtrim((string) getenv('APP_URL'), '/');

        if ($baseUrl === '') {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }

        $link = $baseUrl . '/reset_password.php?token=' . $token;

        $body = "Здравствуйте, " . $user['username'] . "!\n\n"
            . "Вы запросили восстановление пароля. Перейдите по ссылке (действует 1 час):\n"
            . $link . "\n\n"
            . "Если вы не запрашивали смену пароля, просто проигнорируйте это письмо.";

        $sent = (new Mailer())->send($user['email'], 'Восстановление пароля — RPG Clicker', $body);

        // Если письмо отправить не удалось (почта не настроена), ссылка пишется в лог PHP
        if (!$sent) {
            error_log('Password reset link for ' . $user['email'] . ': ' . $link);
        }

        return $link;
    }

    /**
     * Проверяет, существует ли и не истёк ли токен восстановления пароля.
     *
     * @param string $token Исходный токен из ссылки.
     * @return bool
     */
    public function isResetTokenValid(string $token): bool
    {
        return $token !== '' && $this->users->getUserIdByResetToken(hash('sha256', $token)) !== false;
    }

    /**
     * Обновляет пароль пользователя по валидному токену и удаляет использованные токены.
     *
     * @param string $token Исходный токен восстановления пароля.
     * @param string $password Новый пароль в открытом виде.
     * @return array{success: bool, errors: list<string>} Результат смены пароля.
     */
    public function resetPassword(string $token, string $password): array
    {
        $userId = $this->users->getUserIdByResetToken(hash('sha256', $token));

        if ($userId === false) {
            return ['success' => false, 'errors' => ['Ссылка недействительна или устарела.']];
        }

        $user = $this->users->getById($userId);
        $errors = $this->validator->getPasswordErrors($password, (string) ($user['username'] ?? ''), (string) ($user['email'] ?? ''));

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $this->users->changePassword($userId, $password);
        $this->users->deleteResetTokens($userId);

        return ['success' => true, 'errors' => []];
    }
}