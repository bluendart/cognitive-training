<?php

/**
 * Управление авторизацией и ролями.
 * Содержит вспомогательные функции для проверки прав доступа.
 */

// Запускаем сессию, если она ещё не активна (без этого нельзя работать с $_SESSION)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Проверка, авторизован ли пользователь.
 * Считаем, что если в сессии есть ключ 'user', значит, вход выполнен.
 */
function isAuthenticated(): bool
{
    return isset($_SESSION['user']);
}

/**
 * Требование авторизации.
 * Если пользователь не вошёл, перенаправляем его на страницу входа и останавливаем скрипт.
 */
function requireAuth(): void
{
    if (!isAuthenticated()) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * Проверка, является ли пользователь администратором.
 * Роль хранится в $_SESSION['user']['role'].
 */
function isAdmin(): bool
{
    return isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
}

/**
 * Требование прав администратора.
 * Сначала вызываем requireAuth() для проверки входа, затем проверяем роль.
 */
function requireAdmin(): void
{
    requireAuth();
    if (!isAdmin()) {
        // Обычного пользователя отправляем на главную
        header('Location: /index.php');
        exit;
    }
}