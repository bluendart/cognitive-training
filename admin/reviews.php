<?php
/**
 * Управление отзывами (административная панель).
 *
 * Позволяет администратору:
 * - просматривать все отзывы,
 * - переключать видимость (утверждение) отзыва,
 * - удалять отзывы.
 *
 * GET-параметры:
 *   toggle – переключить статус is_approved,
 *   delete – удалить отзыв.
 *
 * @uses \App\Models\Review
 */

require_once '../includes/auth.php';
require_once '../includes/functions.php';

$container   = require '../config/container.php';
// Модель для работы с отзывами
$reviewModel = $container->get('reviewModel');
$flash       = $container->get('flash');

// Доступ только для администратора
requireAdmin();

// Если запрошено переключение видимости отзыва (показать/скрыть)
if (isset($_GET['toggle'])) {
    // Инвертируем статус is_approved у указанного отзыва
    $reviewModel->toggleApproval((int) $_GET['toggle']);
    redirect('reviews.php');
}

// Если запрошено удаление отзыва
if (isset($_GET['delete'])) {
    // Удаляем отзыв по его ID
    $reviewModel->delete((int) $_GET['delete']);
    redirect('reviews.php');
}

// Получаем все отзывы с именами пользователей и названиями заданий для отображения
$reviews = $reviewModel->getAllWithUsersAndTasks();

include '../includes/header.php';
?>

<div class="card">
    <h1>Отзывы о заданиях</h1>
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Пользователь</th>
                <th>Задание</th>
                <th>Оценка</th>
                <th>Текст</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><?= $r['id'] ?></td>
                    <td><?= e($r['nickname'] ?? $r['email']) ?></td>
                    <td><?= e($r['task_title']) ?></td>
                    <td><?= $r['rating'] !== null ? $r['rating'] . '/5' : '—' ?></td>
                    <td><?= e($r['review_text']) ?></td>
                    <td><?= $r['is_approved'] ? 'Показан' : 'Скрыт' ?></td>
                    <td>
                        <!-- Переключение статуса отзыва (показать/скрыть) -->
                        <a href="?toggle=<?= $r['id'] ?>"><?= $r['is_approved'] ? 'Скрыть' : 'Показать' ?></a>
                        <!-- Удаление отзыва с подтверждением -->
                        <a href="?delete=<?= $r['id'] ?>" onclick="return confirm('Удалить?')">Удалить</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>