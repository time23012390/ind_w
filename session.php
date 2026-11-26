<?php

declare(strict_types=1);

/**
 * Инициализирует PHP-сессию с безопасными параметрами cookie.
 *
 * Настраивает флаги HttpOnly и SameSite для снижения риска XSS и CSRF,
 * после чего запускает сессию, если она ещё не активна.
 *
 * @return void
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}