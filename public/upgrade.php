<?php

/**
 * Точка входа для улучшения характеристик/уровня персонажа.
 */

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

/** @var GameController */
$gameController = new GameController(
    $authService,
    $characterRepository,
    $battleService,
    $twig,
    $inventoryRepository
);

$gameController->upgrade();
