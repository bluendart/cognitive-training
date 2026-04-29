<?php
/**
 * Фронт-контроллер (единая точка входа).
 *
 * Все HTTP‑запросы, которые не соответствуют физическим файлам или папкам,
 * перенаправляются в этот скрипт директивой RewriteRule в .htaccess.
 *
 * Скрипт определяет запрошенный виртуальный путь,
 * сопоставляет его с картой маршрутов и подключает нужный модульный файл.
 * Если маршрут не найден, возвращает HTTP‑статус 404 и выводит страницу ошибки.
 *
 * Использует глобальную сессию для хранения состояния пользователя.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Извлекаем виртуальный путь из GET‑параметра 'url', задаваемого в .htaccess.
// Пример: для запроса /login.php будет $requestPath = 'login.php'.
$requestPath = $_GET['url'] ?? '';
$requestPath = trim($requestPath, '/');

// Если путь пустой (корень сайта), показываем главную страницу
if ($requestPath === '') {
    $requestPath = 'index.php';
}

/**
 * Карта маршрутов.
 *
 * Связывает виртуальные URL (ключи) с реальными файлами модулей.
 * Добавление нового публичного маршрута сводится к добавлению одной строки.
 */
$routes = [
    // Аутентификация и профиль
    'login.php'    => __DIR__ . '/../modules/Auth/login.php',
    'register.php' => __DIR__ . '/../modules/Auth/register.php',
    'logout.php'   => __DIR__ . '/../modules/Auth/logout.php',
    'profile.php'  => __DIR__ . '/../modules/Auth/profile.php',

    // Задания
    'task.php'      => __DIR__ . '/../modules/Tasks/task.php',
    'hint_ajax.php' => __DIR__ . '/../modules/Tasks/hint_ajax.php',

    // Стихотворения
    'poems.php'          => __DIR__ . '/../modules/Poems/poems.php',
    'poem_practice.php'  => __DIR__ . '/../modules/Poems/poem_practice.php',
    'hint_poem_ajax.php' => __DIR__ . '/../modules/Poems/hint_poem_ajax.php',

    // Отзывы
    'review.php' => __DIR__ . '/../modules/Reviews/review.php',

    // Статистика
    'user_stats.php' => __DIR__ . '/../modules/Stats/user_stats.php',

    // Публичные страницы
    'index.php'   => __DIR__ . '/../modules/Pages/index.php',
    'courses.php' => __DIR__ . '/../modules/Pages/courses.php',
    'module.php'  => __DIR__ . '/../modules/Pages/module.php',
];

// Отрезаем возможные GET‑параметры от маршрута (они не должны влиять на сопоставление)
$parts = explode('?', $requestPath);
$route = $parts[0];

// Если маршрут зарегистрирован, подключаем соответствующий файл и завершаем работу
if (isset($routes[$route])) {
    require_once $routes[$route];
    exit;
}

// Маршрут не найден — возвращаем ошибку 404
http_response_code(404);
require_once __DIR__ . '/../includes/header.php';
echo '<div class="card"><h1>Страница не найдена</h1></div>';
require_once __DIR__ . '/../includes/footer.php';