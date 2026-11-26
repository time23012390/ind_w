<?php

declare(strict_types=1);

/**
 * Точка входа / контейнер зависимостей приложения.
 *
 * Подключает автозагрузчики, настраивает окружение и собирает
 * экземпляры репозиториев, сервисов, валидаторов и контроллеров.
 */

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/session.php';

/**
 * Регистрирует автозагрузчик классов из директорий app/classes и app.
 *
 * @param string $class Полное имя загружаемого класса (включая namespace).
 * @return void
 */

spl_autoload_register(function (string $class): void {
    $relativePath = '/' . str_replace('\\', '/', ltrim($class, '\\')) . '.php';

    $candidates = [
        __DIR__ . '/app/classes' . $relativePath,
        __DIR__ . '/app/classes/Repositories' . $relativePath,
        __DIR__ . '/app/classes/Services' . $relativePath,
        __DIR__ . '/app/classes/Security' . $relativePath,
        __DIR__ . '/app/Controllers' . $relativePath,
        __DIR__ . '/app/Validators' . $relativePath,
    ];


    foreach ($candidates as $file) {
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

require_once __DIR__ . '/config/twig.php';

/** @var \Twig\Environment $twig */
$twig = createTwig();

/** @var \PDO $db Подключение к базе данных (уточните тип при необходимости). */
$db = (new Database())->getConnection();

/** @var UserRepository */
$userRepository = new UserRepository($db);

/** @var CharacterRepository */
$characterRepository = new CharacterRepository($db);

/** @var InventoryRepository */
$inventoryRepository = new InventoryRepository($db);

/** @var UserValidator */
$validator = new UserValidator();

/** @var RegistrationService */
$registrationService = new RegistrationService(
    $db,
    $userRepository,
    $characterRepository
);

/** @var AuthService */
$authService = new AuthService(
    $userRepository,
    $validator,
    $registrationService
);

/** @var EnemyRepository */
$enemyRepository = new EnemyRepository($db);

/** @var BattleService */
$battleService = new BattleService(
    $db,
    $enemyRepository,
    $characterRepository,
    $inventoryRepository
);

/** @var LeaderboardRepository */
$leaderboardRepository = new LeaderboardRepository($db);

/** @var ItemRepository */
$itemRepository = new ItemRepository($db);

/** @var PublicController */
$publicController = new PublicController($leaderboardRepository, $twig, $enemyRepository, $itemRepository);

/** @var ItemValidator */
$itemValidator = new ItemValidator();

/** @var AdminController */
$adminController = new AdminController($authService, $itemRepository, $itemValidator, $twig, $userRepository);

/** @var InventoryController */
$inventoryController = new InventoryController($authService, $inventoryRepository);
$twig->addGlobal('current_user', $authService->getCurrentUser() ?: null);
$twig->addFunction(new \Twig\TwigFunction('csrf_token', [Csrf::class, 'generateToken']));

/** @var Mailer */
$mailer = new Mailer();

/** @var AuthService */
$authService = new AuthService(
    $userRepository,
    $validator,
    $registrationService,
    $mailer
);