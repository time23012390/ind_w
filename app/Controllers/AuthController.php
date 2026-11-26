<?php

/**
 * Контроллер аутентификации и управления паролями пользователей.
 */
class AuthController
{
    /**
     * Сервис аутентификации и регистрации.
     *
     * @var AuthService
     */
    private AuthService $auth;
    /**
     * Шаблонизатор Twig.
     *
     * @var \Twig\Environment
     */
    private \Twig\Environment $twig;

    /**
     * Создаёт экземпляр контроллера аутентификации.
     *
     * @param AuthService $auth Сервис аутентификации и регистрации.
     * @param \Twig\Environment $twig Шаблонизатор Twig.
     */
    public function __construct(AuthService $auth, \Twig\Environment $twig)
    {
        $this->auth = $auth;
        $this->twig = $twig;
    }

    /**
     * Обрабатывает регистрацию нового пользователя и отображает форму регистрации.
     *
     * @return void
     */
    public function register(): void 
    {
        $errors = [];
        $old = [
            'username' => '',
            'email' => ''
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['username'] = $_POST['username'] ?? '';
            $old['email'] = $_POST['email'] ?? '';

            $token = $_POST['csrf_token'] ?? '';

            $password = $_POST['password'] ?? '';

            if(!is_string($token) || !Csrf::validateToken($token)) {
                $errors[] = 'Invalid security token. Refresh the page.';
            } elseif (!Captcha::verify($_POST['captcha'] ?? '')) {
                $errors[] = 'Неверный ответ на капчу.';
            } elseif (!is_string($old['username']) || !is_string($old['email']) || !is_string($password)) {
                $errors[] = 'Incorrect data';
            } else {
                $result = $this->auth->register($old['username'], $old['email'], $password);

                if ($result['success']) {
                    header('Location: /login.php', true, 303);
                    exit;
                }

                $errors = $result['errors'];
            }

            if (!is_string($old['username'])) {
                $old['username'] = '';
            }

            if (!is_string($old['email'])) {
                $old['email'] = '';
            }
        }

        echo $this->twig->render('auth/register.twig', [
            'errors' => $errors,
            'old' => $old,
            'csrf_token' => Csrf::generateToken()
        ]);
    }

    /**
     * Обрабатывает вход пользователя в систему и отображает форму входа.
     *
     * @return bool Возвращает true после рендера формы входа (при успешном входе выполняется редирект).
     */
    public function login(): bool 
    {
        $errors = [];
        $old = ['email' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $token = $_POST['csrf_token'] ?? '';

            if(!is_string($email) || !is_string($password) || !is_string($token)) {
                $errors[] = 'Incorect data';
            } else {
                $old['email'] = $email;

                if (!Csrf::validateToken($token)) {
                    $errors[] = 'Недействительный токен безопасности. Обновите страницу.';
                } elseif (!Captcha::verify($_POST['captcha'] ?? '')) {
                    $errors[] = 'Неверный ответ на капчу.';
                } else {
                    $success = $this->auth->login($email, $password);

                    if($success) {
                        unset($_SESSION['csrf_token']);

                        header('Location: /game.php', true, 303);
                        exit;
                    }

                    $errors[] = 'Wrong email or password';
                } 
            }
        }

        echo $this->twig->render('auth/login.twig', [
            'errors' => $errors,
            'old' => $old,
            'csrf_token' => Csrf::generateToken()
        ]);

        return true;
    }

    /**
     * Обрабатывает запрос на восстановление пароля по email.
     *
     * @return void
     */
    public function forgotPassword(): void
    {
        $errors = [];
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            $email = $_POST['email'] ?? '';

            if (!is_string($token) || !Csrf::validateToken($token)) {
                $errors[] = 'Недействительный токен безопасности. Обновите страницу.';
            } elseif (!Captcha::verify($_POST['captcha'] ?? '')) {
                $errors[] = 'Неверный ответ на капчу.';
            } elseif (!is_string($email) || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'Введите корректный email.';
            } else {
                $this->auth->requestPasswordReset($email);

                // Не раскрываем, существует ли такой email
                $message = 'Если такой email зарегистрирован, на него отправлена ссылка для смены пароля.';
            }
        }

        echo $this->twig->render('auth/forgot_password.twig', [
            'errors' => $errors,
            'message' => $message,
            'csrf_token' => Csrf::generateToken()
        ]);
    }

    /**
     * Устанавливает новый пароль по токену восстановления.
     *
     * @return void
     */
    public function resetPassword(): void
    {
        $errors = [];
        $token = $_GET['token'] ?? ($_POST['token'] ?? '');
        $token = is_string($token) ? $token : '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $csrf = $_POST['csrf_token'] ?? '';
            $password = $_POST['password'] ?? '';

            if (!is_string($csrf) || !Csrf::validateToken($csrf)) {
                $errors[] = 'Недействительный токен безопасности. Обновите страницу.';
            } elseif (!is_string($password)) {
                $errors[] = 'Incorrect data';
            } else {
                $result = $this->auth->resetPassword($token, $password);

                if ($result['success']) {
                    header('Location: /login.php', true, 303);
                    exit;
                }

                $errors = $result['errors'];
            }
        }

        echo $this->twig->render('auth/reset_password.twig', [
            'errors' => $errors,
            'token' => $token,
            'token_valid' => $this->auth->isResetTokenValid($token),
            'csrf_token' => Csrf::generateToken()
        ]);
    }

    /**
     * Завершает пользовательскую сессию.
     *
     * Проверяет CSRF-токен и вызывает выход из аккаунта.
     *
     * @return void
     */
    public function logout(): void
    {
        $token = $_POST['csrf_token'] ?? '';

        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST' ||
            !is_string($token) ||
            !Csrf::validateToken($token)
        ) {
            http_response_code(403);
            exit('Forbidden');
        }

        $this->auth->logout();

        header('Location: /login.php', true, 303);
        exit;
    }
}