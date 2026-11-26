<?php

/**
 * Валидирует учётные и регистрационные данные пользователя.
 */

class UserValidator
{
    /**
     * Проверяет корректность длины имени пользователя (от 3 до 20 символов).
     *
     * @param string $username Проверяемое имя пользователя.
     * @return bool Результат проверки.
     */
    public function validateUsername(string $username): bool 
    {
        $username = trim($username);

        return mb_strlen($username) >= 3 && mb_strlen($username) <= 20;
    }

    /**
     * Проверяет формат и допустимую длину email-адреса (до 200 символов).
     *
     * @param string $email Проверяемый email-адрес.
     * @return bool Результат проверки.
     */
    public function validateEmail(string $email): bool {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 200;
    }

    /**
     * Проверяет соответствие введенных данных правилам.
     *
     * @param string $password Проверяемый пароль.
     * @param string $username Проверяемое имя.
     * @param string $email Проверяемый email.
     * @return array Массив ошибок.
     */
    public function getPasswordErrors(string $password, string $username = '', string $email = ''): array
    {
        $errors = [];
        $length = mb_strlen($password);

        if ($length < 10 || $length > 64) {
            $errors[] = 'Пароль должен содержать от 10 до 64 символов.';
        }

        if (preg_match('/\s/u', $password)) {
            $errors[] = 'Пароль не должен содержать пробелов.';
        }

        if (!preg_match('/\p{Ll}/u', $password)) {
            $errors[] = 'Пароль должен содержать строчную букву.';
        }

        if (!preg_match('/\p{Lu}/u', $password)) {
            $errors[] = 'Пароль должен содержать заглавную букву.';
        }

        if (!preg_match('/\d/', $password)) {
            $errors[] = 'Пароль должен содержать цифру.';
        }

        if (!preg_match('/[^\p{L}\d\s]/u', $password)) {
            $errors[] = 'Пароль должен содержать специальный символ (например ! ? # $ %).';
        }

        if (preg_match('/(.)\1{2,}/u', $password)) {
            $errors[] = 'Пароль не должен содержать один и тот же символ три и более раз подряд.';
        }

        $lower = mb_strtolower($password);
        $username = mb_strtolower(trim($username));
        $emailName = mb_strtolower(explode('@', trim($email))[0]);

        if (mb_strlen($username) >= 3 && str_contains($lower, $username)) {
            $errors[] = 'Пароль не должен содержать имя пользователя.';
        }

        if (mb_strlen($emailName) >= 3 && str_contains($lower, $emailName)) {
            $errors[] = 'Пароль не должен содержать часть email.';
        }

        foreach (['password', 'qwerty', 'admin', '123456', 'letmein', 'welcome', 'iloveyou', 'пароль', 'йцукен'] as $weak) {
            if (str_contains($lower, $weak)) {
                $errors[] = 'Пароль слишком простой.';
                break;
            }
        }

        return $errors;
    }

    /**
     * Проверяет минимальную длину пароля (не менее 8 символов).
     *
     * @param string $password Проверяемый пароль.
     * @return bool Результат проверки.
     */
    public function validatePassword(string $password): bool 
    {
        return empty($this->getPasswordErrors($password));
    }

    /**
     * Выполняет полную валидацию данных при регистрации пользователя.
     *
     * @param string $username Имя пользователя.
     * @param string $email Email-адрес.
     * @param string $password Пароль в открытом виде.
     * @return list<string> Список сообщений об ошибках валидации.
     */
    public function validateRegistration(string $username, string $email, string $password): array 
    {
        $errors = [];

        if (!$this->validateUsername($username)) {
            $errors[] = 'Username must contain 3-20 characters.';
        }

        if (!$this->validateEmail($email)) {
            $errors[] = 'Invalid email address.';
        }

        return array_merge($errors, $this->getPasswordErrors($password, $username, $email));
    }
}