<?php

/**
 * Простая математическая капча (без внешних сервисов и расширения GD).
 * Ответ хранится в сессии и действует один раз.
 */
class Captcha
{
    // Создаёт новый пример и возвращает его текст, например "7 + 4"
    public static function generate(): string
    {
        $a = random_int(2, 9);
        $b = random_int(2, 9);

        if (random_int(0, 1) === 0) {
            $_SESSION['captcha_answer'] = $a + $b;

            return "$a + $b";
        }

        $_SESSION['captcha_answer'] = $a * $b;

        return "$a × $b";
    }

    // Проверяет ответ; после проверки ответ удаляется (повторно использовать нельзя)
    public static function verify(mixed $input): bool
    {
        $expected = $_SESSION['captcha_answer'] ?? null;
        unset($_SESSION['captcha_answer']);

        if ($expected === null || !is_string($input)) {
            return false;
        }

        $input = trim($input);

        return preg_match('/^\d{1,3}$/', $input) === 1 && (int) $input === (int) $expected;
    }
}
