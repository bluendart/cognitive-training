<?php
/**
 * AJAX‑контроллер подсказки для задания.
 *
 * Принимает GET‑параметр task_id, находит задание и его обработчик,
 * списывает 5 монет и возвращает JSON с текстом подсказки.
 * Используется функцией getHint() на странице выполнения задания.
 *
 * Возможные ответы:
 *   {"hint": "текст подсказки"}   – успех,
 *   {"error": "описание ошибки"}   – ошибка.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Все ответы возвращаются в формате JSON
header('Content-Type: application/json');

// Только авторизованные пользователи могут запрашивать подсказку
if (!isAuthenticated()) {
    echo json_encode(['error' => 'Требуется авторизация']);
    exit;
}

use App\Services\TaskService;
use App\TaskHandlers\TaskHandlerRegistry;

$container = require __DIR__ . '/../../config/container.php';
$pdo       = $container->get('pdo');

// Реестр обработчиков заданий – нужен, чтобы получить правильный обработчик по типу задания
$registry = new TaskHandlerRegistry();
$registry->registerAllHandlers($pdo);

$taskId    = (int)($_GET['task_id'] ?? 0);
$taskModel = $container->get('taskModel');
$task      = $taskModel->getTaskWithRelations($taskId);
if (!$task) {
    echo json_encode(['error' => 'Задание не найдено']);
    exit;
}

// Определяем обработчик, соответствующий типу задания
$handler = $registry->getHandler($task['task_type_name']);
if (!$handler) {
    echo json_encode(['error' => 'Обработчик не найден']);
    exit;
}

// Создаём сервис задачи, передавая конкретный обработчик
$taskService = new TaskService($pdo, $handler);

$userId = $_SESSION['user']['id'];
// Данные сессии задания (например, текущие слова) передаются по ссылке,
// чтобы обработчик мог вернуть актуальную подсказку
$result = $taskService->getHint($task, $_SESSION['task_' . $taskId], $userId);

// Если сервис вернул ошибку (например, недостаточно монет), сообщаем клиенту
if (isset($result['error'])) {
    echo json_encode(['error' => $result['error']]);
    exit;
}

echo json_encode(['hint' => $result['hint']]);