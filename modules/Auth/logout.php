<?php
/**
 * Выход из системы.
 *
 * Очищает сессию и перенаправляет на главную страницу.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Удаляем все данные сессии и разрушаем её
session_unset();
session_destroy();

redirect('/index.php');