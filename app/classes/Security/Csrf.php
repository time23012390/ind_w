<?php

/**
 * Утилита генерации и проверки CSRF-токенов в сессии пользователя.
 */
class Csrf
{
    /**
     * Возвращает существующий CSRF-токен из сессии или создаёт новый.
     *
     * @return string Токен в шестнадцатеричном формате.
     */
    public static function generateToken(): string 
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Сверяет переданный токен со значением в сессии с защитой от timing-атак.
     *
     * @param string $token Проверяемый CSRF-токен.
     * @return bool
     */
    public static function validateToken(string $token): bool 
    {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);    
    }
}