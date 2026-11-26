<?php

declare(strict_types=1);

/**
 * Точка входа для завершения сессии пользователя.
 */

require_once __DIR__ . '/../bootstrap.php';

/** @var AuthController */
$authController = new AuthController($authService, $twig);
$authController->logout();