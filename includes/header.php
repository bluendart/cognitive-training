<?php
// Подключаем функции авторизации и базовые утилиты, чтобы они были доступны во всех страницах
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Когнитивная тренировка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <div class="logo">
            <a href="/index.php">Когнитивная тренировка</a>
        </div>

        <nav class="nav">
            <a href="/index.php">Главная</a>
            <a href="/courses.php">Курсы</a>

            <?php if (isAuthenticated()): ?>
                <!-- Пользователь авторизован – показываем личный кабинет и выход -->
                <a href="/profile.php">Личный кабинет</a>
                <?php if (isAdmin() && strpos($_SERVER['REQUEST_URI'], '/admin/') !== false): ?>
                    <!-- Если мы находимся в админке, даём ссылку для возврата в ЛК -->
                    <a href="/profile.php" style="background:rgba(255,255,255,0.2);">← В ЛК</a>
                <?php endif; ?>
                <a href="/logout.php">Выйти</a>
            <?php else: ?>
                <!-- Неавторизованному – ссылки на вход и регистрацию -->
                <a href="/login.php">Вход</a>
                <a href="/register.php">Регистрация</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main-content">