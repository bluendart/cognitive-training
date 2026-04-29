<?php
/**
 * Удаление задания.
 *
 * Принимает GET-параметр `id`, находит задание через AdminTaskModel и удаляет его.
 * Требует прав администратора.
 *
 * @uses GET['id'] int ID удаляемого задания
 * @uses \App\Models\AdminTask::delete()
 */

require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Загружаем DI-контейнер со всеми зависимостями
$container = require '../config/container.php';

// Проверяем, что пользователь администратор
requireAdmin();

// Получаем ID задания из параметров URL и приводим к целому числу
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id) {
    // Получаем модель для работы с административными задачами
    $taskModel = $container->get('adminTaskModel');
    // Вызываем метод удаления задания по ID
    $taskModel->delete($id);
}

// Перенаправляем обратно к списку заданий
redirect('tasks.php');