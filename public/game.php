<?php

declare(strict_types=1);

/**
 * Точка входа для основного экрана игры.
 */

require_once __DIR__ . '/../bootstrap.php';

/** @var GameController */
$gameController = new GameController(
    $authService,
    $characterRepository,
    $battleService,
    $twig,
    $inventoryRepository
);

$gameController->index();
