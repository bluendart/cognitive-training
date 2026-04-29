<?php
/**
 * Основной контроллер выполнения задания.
 *
 * Обрабатывает все фазы интерактивного задания:
 * - выбор сложности,
 * - ввод собственных слов (если поддерживается),
 * - показ обучающих материалов (study),
 * - этап припоминания (recall),
 * - проверку ответов (check_answers) и сохранение результата,
 * - экран поздравления с возможностью повысить уровень (congratulations).
 *
 * Тесно взаимодействует с TaskService и конкретным обработчиком типа задания.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

use App\Models\Task;
use App\Services\TaskService;
use App\TaskHandlers\TaskHandlerRegistry;

$container = require __DIR__ . '/../../config/container.php';
$taskModel = $container->get('taskModel');
$pdo       = $container->get('pdo');
$flash     = $container->get('flash');

// Реестр обработчиков – понадобится для получения правильного handler
$registry = new TaskHandlerRegistry();
$registry->registerAllHandlers($pdo);

$taskId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$task   = $taskModel->getTaskWithRelations($taskId);
if (!$task) {
    require_once __DIR__ . '/../../includes/header.php';
    echo '<div class="card"><h1>Задание не найдено</h1></div>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$handler = $registry->getHandler($task['task_type_name']);
if (!$handler) {
    die('Обработчик для типа задания не найден.');
}

// Создаём сервис, который управляет состоянием задания
$taskService = new TaskService($pdo, $handler);
$userId      = $_SESSION['user']['id'] ?? null;
$sessionKey  = 'task_' . $taskId;      // уникальный ключ для хранения состояния задания в сессии

// Кнопка «restart» полностью сбрасывает сессию задания
if (isset($_GET['restart'])) {
    unset($_SESSION[$sessionKey]);
    redirect("task.php?id=$taskId");
}

// Flash‑сообщения (результат предыдущего выполнения)
$taskResultMessages = $flash->get('task_result');

// Если сессия задания ещё не существует, инициализируем её через обработчик
if (!isset($_SESSION[$sessionKey])) {
    $_SESSION[$sessionKey] = $handler->initializeSessionData($task);
}
// Загружаем сохранённый уровень и сложность из базы (если пользователь авторизован)
$taskService->initSession($userId, $taskId, $_SESSION[$sessionKey]);

$sessionData = &$_SESSION[$sessionKey]; // короткая ссылка для удобства
$phase       = $_POST['phase'] ?? 'study';
$saveMessage = '';

// ---------- Обработка POST‑действий ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($phase) {
        case 'set_difficulty':
            // Пользователь выбрал сложность – сохраняем её и сбрасываем время старта
            $taskService->setDifficulty($_POST['difficulty'] ?? 'easy', $userId, $taskId, $sessionData);
            unset($sessionData['started_at']);
            $phase = 'study';
            break;

        case 'set_custom_words':
            // Пользователь ввёл свои слова / ассоциации
            try {
                $taskService->setCustomWords($_POST['custom_words'] ?? '', $task, $sessionData);
                unset($sessionData['started_at']);
                $phase = 'study';
            } catch (\InvalidArgumentException $e) {
                $saveMessage = $e->getMessage();
                $phase = 'study';
            }
            break;

        case 'go_recall':
            // Переход к этапу припоминания. Проверяем, что данные для этой фазы существуют.
            if (empty($sessionData['study_words']) && empty($sessionData['study_items'])
                && empty($sessionData['study_digits']) && empty($sessionData['custom_words'])
                && empty($sessionData['schulte_numbers']) && empty($sessionData['spot_data'])
                && empty($sessionData['stroop_trials']) && empty($sessionData['current_sequences'])
                && empty($sessionData['current_analogies']) && empty($sessionData['current_logic_tasks'])
            ) {
                // Если данных нет – сбрасываем сессию и начинаем заново
                unset($_SESSION[$sessionKey]);
                redirect("task.php?id=$taskId");
            }
            $phase = 'recall';
            break;

        case 'check_answers':
            // Проверка ответов пользователя. Аналогично проверяем наличие данных.
            if (empty($sessionData['study_words']) && empty($sessionData['study_items'])
                && empty($sessionData['study_digits']) && empty($sessionData['custom_words'])
                && empty($sessionData['schulte_numbers']) && empty($sessionData['spot_data'])
                && empty($sessionData['stroop_trials']) && empty($sessionData['current_sequences'])
                && empty($sessionData['current_analogies']) && empty($sessionData['current_logic_tasks'])
            ) {
                unset($_SESSION[$sessionKey]);
                redirect("task.php?id=$taskId");
            }

            // Сервис сравнивает ответы, начисляет монеты и возвращает следующую фазу
            $answerResult = $taskService->processAnswer($_POST, $task, $sessionData, $userId);
            $saveMessage  = $answerResult['message'];
            $phase        = $answerResult['nextPhase'] ?? 'result';

            if ($userId) {
                // Обновляем баланс в сессии, если были начислены монеты
                if (($answerResult['earned'] ?? 0) > 0) {
                    $_SESSION['user']['coin_balance'] += $answerResult['earned'];
                }
                $flash->add('task_result', $saveMessage);
            }
            break;

        case 'level_up':
            // Пользователь решил повысить уровень задания
            $msg = $taskService->levelUp($task, $sessionData, $userId);
            $flash->add('task_result', $msg);
            unset($_SESSION[$sessionKey]);
            redirect("task.php?id=$taskId");
            break;

        case 'stay':
            // Остаться на текущем уровне
            $msg = $taskService->stayAtLevel($sessionData);
            $flash->add('task_result', $msg);
            unset($_SESSION[$sessionKey]);
            redirect("task.php?id=$taskId");
            break;

        case 'restart':
            // Полный сброс задания
            unset($_SESSION[$sessionKey]);
            redirect("task.php?id=$taskId");
            break;
    }
}

// Иногда фаза передаётся в URL явно (например, после получения подсказки)
if (isset($_GET['phase']) && in_array($_GET['phase'], ['study', 'recall', 'result', 'congratulations'])) {
    $phase = $_GET['phase'];
}

require_once __DIR__ . '/../../includes/header.php';

// Выводим накопленные flash‑сообщения (например, о повышении уровня)
foreach ($taskResultMessages as $msg) {
    echo '<div class="success">' . e($msg) . '</div>';
}
if ($saveMessage) {
    echo '<div class="message">' . e($saveMessage) . '</div>';
}

// ---------- Экран выбора сложности ----------
if ($phase === 'study' && $handler->supportsDifficultySelection() && !isset($sessionData['difficulty'])) {
    ?>
    <div class="card">
        <h3>Выберите уровень сложности</h3>
        <form method="post">
            <input type="hidden" name="phase" value="set_difficulty">
            <select name="difficulty">
                <option value="easy">Лёгкий</option>
                <option value="medium">Средний</option>
                <option value="hard">Сложный</option>
            </select>
            <button type="submit" class="button">Начать задание</button>
        </form>
    </div>
    <?php
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Фиксация времени начала попытки – нужно для статистики
if ($phase === 'study' && !isset($sessionData['started_at'])) {
    $sessionData['started_at'] = date('Y-m-d H:i:s');
}

// Рендеринг текущей фазы – делегируется обработчику задания
echo $handler->renderPhase($task, $phase, $sessionData);
?>

<?php if ($phase === 'result' && $userId): ?>
    <!-- Кнопки навигации после результата -->
    <div style="margin-top:20px; text-align:center;">
        <a href="module.php?id=<?= (int)$task['module_id'] ?>" class="button">Вернуться к модулю</a>
        <a href="review.php?id=<?= $taskId ?>" class="button button-secondary">Оставить отзыв</a>
    </div>
<?php endif; ?>

<!-- Функция для асинхронного запроса подсказки (используется в обработчиках) -->
<script>
function getHint(taskId) {
    const hintBox = document.getElementById('hint-box');
    hintBox.innerHTML = 'Загрузка...';
    fetch('hint_ajax.php?task_id=' + taskId)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                hintBox.innerHTML = '<div class="error">' + data.error + '</div>';
            } else {
                hintBox.innerHTML = '<div class="success">' + data.hint + '</div>';
            }
        })
        .catch(err => {
            hintBox.innerHTML = '<div class="error">Ошибка сети</div>';
        });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>