<?php

declare(strict_types=1);

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Создаёт и настраивает экземпляр шаблонизатора Twig.
 *
 * Загружает шаблоны из каталога `app/Views` и включает HTML-экранирование
 * и строгую проверку переменных для предотвращения ошибок и уязвимостей.
 *
 * @return Environment Настроенный объект окружения Twig.
 */
function createTwig(): Environment 
{
    $loader = new FilesystemLoader(__DIR__ . '/../app/Views');

    return new Environment($loader, [
        'cache' => false,
        'autoescape' => 'html',
        'strict_variables' => true
    ]);
}