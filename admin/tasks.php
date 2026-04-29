<?php
/**
 * Список заданий (административная панель).
 *
 * Отображает таблицу со всеми заданиями с возможностью:
 * - фильтрации по модулю,
 * - перехода к форме редактирования (иконка с карандашом),
 * - удаления задания (иконка с корзиной).
 *
 * Использует AdminTaskModel и ModuleModel.
 */

require_once '../includes/auth.php';
require_once '../includes/functions.php';

$container   = require '../config/container.php';
$taskModel   = $container->get('adminTaskModel');
$moduleModel = $container->get('moduleModel');
$flash       = $container->get('flash');

// Только администратор
requireAdmin();

// ID модуля для фильтрации (0 – все)
$moduleId = isset($_GET['module_id']) ? (int) $_GET['module_id'] : 0;
$modules  = $moduleModel->getAll();                       // все модули для выпадающего списка
$tasks    = $taskModel->getAll($moduleId ?: null);        // задания, отфильтрованные или все

include '../includes/header.php';
?>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Управление заданиями</h1>
        <div style="margin-bottom:20px;">
            <a href="reports.php" class="button">Отчёты</a>
            <a href="reviews.php" class="button">Отзывы</a>
        </div>
        <a href="../profile.php" class="button button-secondary">← В личный кабинет</a>
    </div>

    <!-- Фильтр по модулю. При изменении сразу отправляет форму -->
    <form method="get" style="margin-bottom:20px;">
        <label>Фильтр по модулю:
            <select name="module_id" onchange="this.form.submit()"
                    style="width: auto; display: inline-block; margin-left: 10px;">
                <option value="0">Все модули</option>
                <?php foreach ($modules as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= $moduleId == $m['id'] ? 'selected' : '' ?>>
                        <?= e($m['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <a href="task_form.php" class="button" style="margin-left: 20px;">+ Добавить задание</a>
    </form>

    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Название</th>
                <th>Модуль</th>
                <th>Тип</th>
                <th>Макс. уровень</th>
                <th>Активно</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tasks as $t):
                // Из JSON-поля content извлекаем max_level, если есть
                $content  = json_decode($t['content'], true);
                $maxLevel = $content['max_level'] ?? null;
            ?>
            <tr>
                <td><?= $t['id'] ?></td>
                <td><?= e($t['title']) ?></td>
                <td><?= e($t['module_title']) ?></td>
                <td><?= e($t['task_type']) ?></td>
                <td><?= ($maxLevel !== null) ? (int)$maxLevel : '—' ?></td>
                <td><?= $t['is_active'] ? '✅' : '❌' ?></td>
                <td>
                    <!-- Кнопка редактирования (ведёт на task_form.php) -->
                    <a href="task_form.php?id=<?= $t['id'] ?>" class="button"
                       style="padding:4px 6px; font-size:14px; background-color: #f5d25e">
                        <img src="/assets/images/edit.png" alt="ред." style="width:16px; height:16px; vertical-align:middle;">
                    </a>
                    <!-- Кнопка удаления (отдельная страница delete_task.php с подтверждением) -->
                    <a href="delete_task.php?id=<?= $t['id'] ?>"
                       onclick="return confirm('Удалить задание?')" class="button"
                       style="padding:4px 6px; font-size:14px; background:#c0392b;">
                        <img src="/assets/images/remove.png" alt="удалить" style="width:16px; height:16px; vertical-align:middle;">
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>