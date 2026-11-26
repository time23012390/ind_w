<?php

/**
 * Контроллер действий с инвентарём игрока.
 */

class InventoryController
{
    /**
     * Сервис авторизации и текущего пользователя.
     *
     * @var AuthService
     */
    private AuthService $auth;
    /**
     * Репозиторий инвентаря.
     *
     * @var InventoryRepository
     */
    private InventoryRepository $inventory;

    /**
     * Создаёт экземпляр контроллера инвентаря.
     *
     * @param AuthService $auth Сервис авторизации.
     * @param InventoryRepository $inventory Репозиторий инвентаря.
     */
    public function __construct(AuthService $auth, InventoryRepository $inventory)
    {
        $this->auth = $auth;
        $this->inventory = $inventory;
    }

    /**
     * Экипировать / снять / выбросить предмет из инвентаря текущего игрока.
     *
     * @return void
     */
    public function inventoryAction(): void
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
        $inventoryId = filter_var($_POST['inventory_id'] ?? null, FILTER_VALIDATE_INT);
        $action = $_POST['action'] ?? '';

        if ($inventoryId !== false && $inventoryId > 0 && is_string($action)) {
            // Принадлежность предмета игроку проверяется в запросе (user_id)
            match ($action) {
                'equip' => $this->inventory->equip($inventoryId, (int) $user['id']),
                'unequip' => $this->inventory->unequip($inventoryId, (int) $user['id']),
                'remove' => $this->inventory->removeItem($inventoryId, (int) $user['id']),
                default => null
            };
        }

        header('Location: /game.php', true, 303);
        exit;
    }
}
