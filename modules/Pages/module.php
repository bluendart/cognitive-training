<?php
/**
 * Страница модуля.
 *
 * Отображает программу модуля: все активные задания, сгруппированные
 * по типам (дворец памяти, метод ассоциаций, …). Для каждого задания
 * показывается текущий уровень пользователя, награда и кнопка запуска.
 * Также подсвечивает уже выполненные задания.
 */

require_once __DIR__ . '/../../includes/header.php';

$container   = require __DIR__ . '/../../config/container.php';
$pdo         = $container->get('pdo');
$moduleModel = $container->get('moduleModel');

$moduleId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$userId   = $_SESSION['user']['id'] ?? null;   // null для гостя

// Получаем данные модуля вместе с названиями категории и slug
$module = $moduleModel->getModuleWithCategory($moduleId);
if (!$module) {
    echo '<div class="card"><h1>Модуль не найден</h1></div>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Получаем все активные задания, относящиеся к этому модулю
$tasksStmt = $pdo->prepare(
    'SELECT t.*, tt.name AS task_type
     FROM tasks t
     JOIN task_types tt ON t.task_type_id = tt.id
     WHERE t.module_id = ? AND t.is_active = 1
     ORDER BY t.sort_order'
);
$tasksStmt->execute([$moduleId]);
$tasks = $tasksStmt->fetchAll(PDO::FETCH_ASSOC);

// Определяем, какие задания уже выполнены пользователем (хотя бы одна попытка)
$completedTaskIds = [];
if ($userId) {
    $completedStmt = $pdo->prepare('SELECT task_id FROM task_attempts WHERE user_id = ?');
    $completedStmt->execute([$userId]);
    $completedTaskIds = $completedStmt->fetchAll(PDO::FETCH_COLUMN);
}

// Группируем задания по типу (memory_palace, paired_associations, …)
$groupedTasks = [];
foreach ($tasks as $task) {
    $typeName = $task['task_type'];
    if (!isset($groupedTasks[$typeName])) {
        $groupedTasks[$typeName] = [];
    }
    $groupedTasks[$typeName][] = $task;
}

// Реестр обработчиков – нужен для получения человеческих названий типов заданий
$registry = new \App\TaskHandlers\TaskHandlerRegistry();
$registry->registerAllHandlers($pdo);

/**
 * Возвращает путь к баннеру модуля на основе slug категории.
 */
function getModuleBanner(string $slug): string
{
    return match ($slug) {
        'memory'        => 'assets/images/category-memory.jpg',
        'attention'     => 'assets/images/category-attention.jpg',
        'thinking-logic'=> 'assets/images/category-thinking.jpg',
        default         => 'assets/images/category-memory.jpg',
    };
}

/*
* Ищет первое место, где встречается указанная буква
*/
function mb_strcspn($str, $mask, $encoding = 'UTF-8') {
    $mask = preg_quote($mask, '/');
    if (preg_match('/[' . $mask . ']/u', $str, $matches, PREG_OFFSET_CAPTURE)) {
        // Возвращает положение (индекс) буквы
        return mb_strlen(mb_strcut($str, 0, $matches[0][1], $encoding), $encoding);
    }
    return mb_strlen($str, $encoding);
}

/*
* Возвращает первое предложение из текста
*/
function firstSentence(string $text): string
{
    // Ищем позицию первого символа конца предложения (. ! ?)
    $pos = mb_strcspn($text, '.!?');
    // Если нашли и позиция не в конце строки
    if ($pos < mb_strlen($text)) {
        // Возвращаем до первого знака включительно
        return mb_substr($text, 0, $pos);
    }
    return $text;
}
?>



<!-- ---------- Hero‑баннер модуля ---------- -->
<section class="module-hero">
    <div class="module-hero-banner" style="background-image: url('<?= e(getModuleBanner($module['category_slug'])) ?>');">
        <div class="module-hero-overlay">
            <div class="module-hero-content">
                <!-- Название категории (например, «Память») -->
                <p class="module-label"><?= e($module['category_title']) ?></p>
                <h1><?= e($module['title']) ?></h1>
                <p><?= e($module['description'] ?? '') ?></p>
            </div>
        </div>
    </div>
</section>

<!-- ---------- Описание модуля ---------- -->
<section class="landing-section">
    <div class="card">
        <h2>О модуле</h2>
        <p>В этом модуле пользователь тренирует способность запоминать информацию через яркие образы, готовые ассоциации и собственные смысловые связи.</p>
        <p>Последовательное прохождение заданий помогает лучше удерживать слова, понятия и связи между ними.</p>
    </div>
</section>

<!-- ---------- Программа модуля (список заданий) ---------- -->
<section class="landing-section">
    <div class="card">
        <h2>Программа модуля</h2>

        <?php if (!empty($groupedTasks)): ?>
            <?php foreach ($groupedTasks as $typeName => $typeTasks): ?>
                <?php
                // Получаем обработчик, чтобы отобразить человеческое название и описание техники
                $handler = $registry->getHandler($typeName);
                $displayName = $handler ? $handler->getDisplayName() : ucfirst($typeName);
                $description = $handler ? $handler->getDescription() : '';
                ?>
                <!-- Блок одной техники (например, «Метод ассоциаций») -->
                <div style="background: #f8faff; border: 1px solid #e1e8f5; border-radius: 16px; padding: 20px; margin-bottom: 24px;">
                    <h3 style="color: #1f3c88; margin-top: 0;"><?= e($displayName) ?></h3>
                    <?php if ($description): ?>
                        <p style="margin-bottom: 15px; color: #44506a;"><?= e($description) ?></p>
                    <?php endif; ?>

                    <div class="task-program-list">
                        <?php foreach ($typeTasks as $index => $task): ?>
                            <?php
                            $isCompleted = in_array($task['id'], $completedTaskIds);
                            $userLevel = 0;
                            if ($userId) {
                                $stmt = $pdo->prepare("SELECT current_level FROM user_task_settings WHERE user_id = ? AND task_id = ?");
                                $stmt->execute([$userId, $task['id']]);
                                $userLevel = (int)$stmt->fetchColumn();
                            }
                            // Для стихотворений особая ссылка
                            $isPoem = ($task['task_type'] === 'poem_memorization');
                            ?>
                            <div class="program-task-card">
                                <!-- Круглый номер задания -->
                                <div class="program-task-number"><?= $index + 1 ?></div>

                                <div class="program-task-content">
                                    <h3><?= e($task['title']) ?></h3>
                                    <p><?= safeHtml(firstSentence($task['prompt'])) ?></p>
                                    <div class="program-task-meta">
                                        <span>Уровень: <?= $userLevel ?></span>
                                        <span>Награда: +<?= (int)$task['reward_coins'] ?> <img src="/assets/images/money.png" alt="монеты" class="coin-icon"></span>
                                    </div>

                                    <?php if ($isCompleted): ?>
                                        <div class="success mt-12">Задание уже сохранено как выполненное.</div>
                                    <?php endif; ?>

                                    <?php if ($isPoem): ?>
                                        <a class="button" href="poems.php">Перейти к стихам</a>
                                    <?php else: ?>
                                        <a class="button" href="task.php?id=<?= (int)$task['id'] ?>&restart=1">Начать задание</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>В данном модуле пока нет заданий.</p>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>