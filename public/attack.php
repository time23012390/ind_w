<?php

/**
 * Точка входа для выполнения хода атаки игрока в бою.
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

$gameController->attack();