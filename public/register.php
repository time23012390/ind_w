<?php

declare(strict_types=1);

/**
 * Точка входа для регистрации нового пользователя.
 */
require_once __DIR__ . '/../bootstrap.php';

/** @var AuthController */
$authController = new AuthController(
    $authService,
    $twig
);

$authController->register();