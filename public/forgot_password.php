<?php

/**
 * Точка входа для запроса восстановления пароля.
 */

require_once __DIR__ . '/../bootstrap.php';

/** @var AuthController */
$authController = new AuthController($authService, $twig);
$authController->forgotPassword();
