<?php
/**
 * AJAX‑подсказка для стихотворения.
 *
 * Вызывается асинхронно из интерфейса тренировки стихов.
 * Списывает 15 монет и возвращает JSON‑ответ:
 *   – при успехе: {"success": true}
 *   – при ошибке: {"error": "текст ошибки"}
 *
 * @uses GET['poem_id']   ID стихотворения
 * @uses GET['stanza_idx'] индекс строфы, для которой запрашивается подсказка
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

// Доступ только авторизованным пользователям
if (!isAuthenticated()) {
    echo json_encode(['error' => 'Требуется авторизация']);
    exit;
}

$container   = require __DIR__ . '/../../config/container.php';
$poemModel   = $container->get('poemModel');
$poemService = $container->get('poemService');

$userId    = $_SESSION['user']['id'];
$poemId    = (int) ($_GET['poem_id'] ?? 0);
$stanzaIdx = (int) ($_GET['stanza_idx'] ?? 0);

// Проверяем, что стихотворение принадлежит текущему пользователю
$poem = $poemModel->findById($poemId, $userId);
if (!$poem) {
    echo json_encode(['error' => 'Стихотворение не найдено']);
    exit;
}

// Получаем список новых (ещё не выученных) строф и проверяем, что запрошенная строфа существует
$newStanzas = $poemService->getNewStanzas($poem);
if (!isset($newStanzas[$stanzaIdx])) {
    echo json_encode(['error' => 'Неверный индекс строфы']);
    exit;
}

// Списываем монеты (15) через сервис; если не хватает, сообщаем об ошибке
$cost = 15;
if (!$poemService->deductCoinsForHint($userId, $cost)) {
    echo json_encode(['error' => 'Недостаточно монет']);
    exit;
}

// Обновляем баланс в сессии, чтобы интерфейс сразу показал изменение
$_SESSION['user']['coin_balance'] -= $cost;

// Успешный ответ – браузер сам покажет скрытый блок с подсказкой
echo json_encode(['success' => true]);