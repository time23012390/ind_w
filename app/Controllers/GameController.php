<?php

declare(strict_types=1);

/**
 * Контроллер игрового процесса: экран боя, атака, прокачка и смена противника.
 */
class GameController 
{
    /**
     * Сервис авторизации и текущего пользователя.
     *
     * @var AuthService
     */
    private AuthService $auth;
    /**
     * Репозиторий персонажей.
     *
     * @var CharacterRepository
     */
    private CharacterRepository $characters;
    /**
     * Сервис боевой логики.
     *
     * @var BattleService
     */
    private BattleService $battle;
    /**
     * Шаблонизатор Twig.
     *
     * @var \Twig\Environment
     */
    private \Twig\Environment $twig;
    /**
     * Репозиторий инвентаря.
     *
     * @var InventoryRepository
     */
    private InventoryRepository $inventoryRepository;

    /**
     * Создаёт экземпляр игрового контроллера.
     *
     * @param AuthService $auth Сервис авторизации.
     * @param CharacterRepository $charcters Репозиторий персонажей.
     * @param BattleService $battle Сервис боевой логики.
     * @param \Twig\Environment $twig Шаблонизатор Twig.
     * @param InventoryRepository $inventoryRepository Репозиторий инвентаря.
     */
    public function __construct(AuthService $auth, CharacterRepository $charcters, BattleService $battle, \Twig\Environment $twig, InventoryRepository $inventoryRepository) 
    {
        $this->auth = $auth;
        $this->characters = $charcters;
        $this->battle = $battle;
        $this->twig = $twig;
        $this->inventoryRepository = $inventoryRepository;
    }

    /**
     * Отображает основной игровой экран со статусом персонажа, противника и инвентаря.
     *
     * @return void
     */
    public function index(): void 
    {
        if(!$this->auth->isAuthenticated()) {
            header('Location: /login.php', true, 303);
            exit;
        }

        $user = $this->auth->getCurrentUser();

        $character = $this->characters->getByUserId((int) $user['id']);

        $enemy = $this->battle->getBattle((int) $user['id']);

        $inventory = $this->inventoryRepository->getByUserId((int) $user['id']);

        if($character === false) {
            http_response_code(404);

            echo $this->twig->render('game/index.twig', [
                'user' => $user,
                'character' => null,
                'inventory' => $inventory,
                'csrf_token' => Csrf::generateToken()
            ]);

            return;
        }

        $maxHp = max(1, (int) $character['max_hp']);
        $maxXp = max(1, (int) $character['max_xp']);

        $hpPercent = min(
            100,
            max(0, (int) round(
                (int) $character['hp'] / $maxHp * 100
            ))
        );

        $xpPercent = min(
            100,
            round(($character['xp']/$character['max_xp']) * 100)
        );

        echo $this->twig->render('game/index.twig', [
            'user' => $user,
            'character' => $character,
            'hp_percent' => $hpPercent,
            'xp_percent' => $xpPercent,
            'enemy' => $enemy,
            'inventory' => $inventory,
            'csrf_token' => Csrf::generateToken(),
            'message' => $_SESSION['battle_message'] ?? null
        ]);
        unset($_SESSION['battle_message']);
    }

    /**
     * Выполняет атаку текущего игрока по активному противнику.
     *
     * @return void
     */
    public function attack(): void 
    {
        if(!$this->auth->isAuthenticated()) {
            header('Location: /login.php', true, 303);
            exit;
        }
        $token = $_POST['csrf_token'] ?? '';

        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST' ||
            !is_string($token) ||
            !Csrf::validateToken($token)
        ) {
            http_response_code(403);
            exit('Forbidden');
        }

        $user = $this->auth->getCurrentUser();

        $result = $this->battle->attack((int) $user['id']);

        $_SESSION['battle_message'] = $result['message'];

        header('Location: /game.php', true, 303);
        exit;
    }

    /**
     * Улучшает атаку или защиту персонажа за золото.
     *
     * @return void
     */
    public function upgrade(): void
    {
        if (!$this->auth->isAuthenticated()) {
            header('Location: /login.php', true, 303);
            exit;
        }

        $token = $_POST['csrf_token'] ?? '';

        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST' ||
            !is_string($token) ||
            !Csrf::validateToken($token)
        ) {
            http_response_code(403);
            exit('Forbidden');
        }

        $stat = $_POST['stat'] ?? '';
        $user = $this->auth->getCurrentUser();

        if (!is_string($stat) || !in_array($stat, ['attack', 'defense'], true)) {
            $_SESSION['battle_message'] = 'Неизвестная характеристика.';
        } elseif ($this->characters->upgradeStat((int) $user['id'], $stat, 50)) {
            $_SESSION['battle_message'] = 'Характеристика улучшена (-50 золота).';
        } else {
            $_SESSION['battle_message'] = 'Недостаточно золота (нужно 50).';
        }

        header('Location: /game.php', true, 303);
        exit;
    }

    /**
     * Переключает игрока на следующего противника.
     *
     * @return void
     */
    public function nextEnemy(): void
    {
        if (!$this->auth->isAuthenticated()) {
            header('Location: /login.php', true, 303);
            exit;
        }

        $token = $_POST['csrf_token'] ?? '';

        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST' ||
            !is_string($token) ||
            !Csrf::validateToken($token)
        ) {
            http_response_code(403);
            exit('Forbidden');
        }

        $user = $this->auth->getCurrentUser();

        $enemy = $this->battle->getBattle((int) $user['id']);

        if ($enemy !== false && $enemy['defeated']) {
            $this->battle->nextEnemy((int) $user['id']);
        }

        header('Location: /game.php', true, 303);
        exit;
    }
}