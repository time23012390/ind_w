<?php

declare(strict_types=1);

/**
 * Точка входа для сброса пароля пользователя.
 */

require_once __DIR__ . '/../bootstrap.php';

/** @var AuthController */
$authController = new AuthController($authService, $twig);
$authController->resetPassword();
