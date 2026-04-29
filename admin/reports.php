<?php
/**
 * Отчёты и аналитика.
 *
 * Панель администратора, отображающая ключевые метрики:
 * - популярность модулей (график),
 * - успешность заданий (график),
 * - сводная активность пользователей,
 * - эффективность заданий с индексом прогресса.
 *
 * Поддерживает фильтр по датам (start, end).
 * Кнопка «Пересчитать эффективность» запускает пересчёт статистики
 * по всем заданиям и обновляет таблицу task_effectiveness.
 *
 * @uses \App\Services\StatisticsService
 */

require_once '../includes/auth.php';
require_once '../includes/functions.php';

$container     = require '../config/container.php';
$statsService  = $container->get('statisticsService');
$flash         = $container->get('flash');

// Доступ только администраторам
requireAdmin();

// Считываем даты фильтра, если не заданы – будут пустые строки (весь период)
$start = $_GET['start'] ?? '';
$end   = $_GET['end'] ?? '';

// Получаем массивы данных для графиков и таблиц.
// Каждый метод принимает необязательные start/end для фильтрации.
$modulePop    = $statsService->getModulePopularity($start, $end);    // число попыток по модулям
$taskSuccess  = $statsService->getTaskSuccessRate($start, $end);    // средний % успеха по каждому заданию
$userActivity = $statsService->getUserActivitySummary($start, $end); // сводка по пользователям

// Готовим данные для JavaScript‑графиков. json_encode превращает PHP‑массивы в JSON‑литералы.
$moduleLabels = json_encode(array_column($modulePop, 'module_title'));
$moduleData   = json_encode(array_column($modulePop, 'attempt_count'));
$taskLabels   = json_encode(array_column($taskSuccess, 'task_title'));
$taskRates    = json_encode(array_map('floatval', array_column($taskSuccess, 'avg_score')));

// Данные для таблицы «Эффективность заданий» и индекса прогресса
$effectiveness = $statsService->getEffectivenessData();
$progressIndex = $statsService->getTaskProgressIndex();

include '../includes/header.php';

// Flash‑сообщение, которое появляется после ручного пересчёта эффективности
$recalculated = $flash->get('recalculated');
if ($recalculated) {
    echo '<div class="success">' . e(reset($recalculated)) . '</div>';
}
?>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Отчёты и аналитика</h1>
        <a href="tasks.php" class="button button-secondary">← К списку заданий</a>
    </div>

    <!-- Фильтр по датам – обе даты или одна из них -->
    <form method="get" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:20px;">
        <label>с: <input type="date" name="start" value="<?= e($start) ?>"></label>
        <label>по: <input type="date" name="end" value="<?= e($end) ?>"></label>
        <button type="submit" class="button">Фильтр</button>
        <a href="reports.php" class="button button-secondary">Сброс</a>
    </form>

    <!-- Кнопка для ручного пересчёта агрегированных метрик -->
    <form method="post" action="recalculate_effectiveness.php" style="display:inline;">
        <button type="submit" class="button">Пересчитать эффективность заданий</button>
    </form>
</div>

<!-- График популярности модулей -->
<div class="card">
    <h2>Популярность модулей (количество попыток)</h2>
    <canvas id="moduleChart" height="100"></canvas>
</div>

<!-- График успешности заданий -->
<div class="card">
    <h2>Успешность заданий (% правильных ответов)</h2>
    <canvas id="taskSuccessChart" height="100"></canvas>
</div>

<!-- Таблица активности пользователей -->
<div class="card">
    <h2>Активность пользователей</h2>
    <table class="admin-table">
        <thead>
            <tr><th>Пользователь</th><th>Попыток</th><th>Монет</th></tr>
        </thead>
        <tbody>
            <?php foreach ($userActivity as $u): ?>
                <tr>
                    <!-- Показываем nickname, если нет – email -->
                    <td><?= e($u['nickname'] ?? $u['email']) ?></td>
                    <td><?= (int)$u['attempts'] ?></td>
                    <td><?= (int)$u['coins'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Таблица эффективности заданий с индексом прогресса -->
<div class="card">
    <h2>Эффективность заданий</h2>
    <table class="admin-table">
        <thead>
            <tr>
                <th>Задание</th>
                <th>Всего попыток</th>
                <th>Успешных</th>
                <th>Средний % успеха</th>
                <th>Среднее время (сек)</th>
                <th>Прогресс</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($effectiveness as $eff): ?>
                <tr>
                    <td><?= e($eff['title']) ?></td>
                    <td><?= (int)$eff['total_attempts'] ?></td>
                    <td><?= (int)$eff['successful_attempts'] ?></td>
                    <td><?= round((float)$eff['avg_correct_percentage'], 1) ?>%</td>
                    <td><?= $eff['avg_completion_time_seconds'] !== null ? (int)$eff['avg_completion_time_seconds'] : '—' ?></td>
                    <td>
                        <!-- Если для задания есть данные прогресса, показываем коэффициент и число пользователей -->
                        <?php if (isset($progressIndex[$eff['task_id']])): ?>
                            ×<?= $progressIndex[$eff['task_id']]['factor'] ?>
                            <br><small>(<?= $progressIndex[$eff['task_id']]['users'] ?> польз.)</small>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Подключаем библиотеку Chart.js для отрисовки графиков -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    // Получаем контекст первого canvas и строим столбчатую диаграмму популярности модулей
    const moduleCtx = document.getElementById('moduleChart').getContext('2d');
    new Chart(moduleCtx, {
        type: 'bar',
        data: {
            labels: <?= $moduleLabels ?>,
            datasets: [{
                label: 'Попытки',
                data: <?= $moduleData ?>,
                backgroundColor: '#1f3c88'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } }
        }
    });

    // График успешности заданий
    const taskCtx = document.getElementById('taskSuccessChart').getContext('2d');
    new Chart(taskCtx, {
        type: 'bar',
        data: {
            labels: <?= $taskLabels ?>,
            datasets: [{
                label: '% успеха',
                data: <?= $taskRates ?>,
                backgroundColor: '#388e3c'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { max: 100 } }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>