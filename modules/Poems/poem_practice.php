<?php
/**
 * Страница тренировки стихотворения.
 *
 * Реализует пошаговое изучение строф:
 * - повтор уже выученных,
 * - изучение новых (до stanzas_per_day за день),
 * - проверку ввода и возможность увеличить ежедневную норму.
 * Все действия сохраняются только при успешном вводе.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$container   = require __DIR__ . '/../../config/container.php';
$poemModel   = $container->get('poemModel');
$poemService = $container->get('poemService');
$flash       = $container->get('flash');

requireAuth();
$userId = $_SESSION['user']['id'];
$poemId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Загружаем стихотворение, проверяем принадлежность пользователю
$poem = $poemModel->findById($poemId, $userId);
if (!$poem) die('Стихотворение не найдено.');

$currentStanza = (int) $poem['current_stanza'];  // сколько строф уже выучено
$totalStanzas  = (int) $poem['total_stanzas'];   // всего строф

// Извлекаем flash‑сообщение (результат предыдущего действия: level_up, stay, завершение)
$poemPracticeMessages = $flash->get('poem_practice');
$message = count($poemPracticeMessages) > 0 ? $poemPracticeMessages[0] : '';

// Разбиваем текст стихотворения на строфы и определяем, какие строфы учим сегодня
$allStanzas = $poemService->splitStanzas($poem['content']);
$newStanzas = $poemService->getNewStanzas($poem);
// Сохраняем массив новых строф в сессию, чтобы он был доступен для подсказки (hint_poem_ajax.php)
$_SESSION['poem_practice_' . $poemId] = ['new_stanzas' => $newStanzas];

// Определяем текущую фазу (из POST или GET)
$phase  = $_POST['phase'] ?? 'repeat';
$action = $_POST['action'] ?? '';  // для level_up / stay (отдельные кнопки)

// Обработка POST‑действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Действие level_up: увеличить ежедневную норму строф ---
    if ($action === 'level_up') {
        $newPerDay = $poemService->levelUp($poemId, $userId);
        $flash->add('poem_practice', "Ежедневная норма строф увеличена до $newPerDay!");
        \logActivity($pdo, $userId, 'poem_level_up', 'poem', $poemId, "stanzas_per_day увеличен");
        session_write_close();
        redirect("poem_practice.php?id=$poemId");
    }

    // --- Действие stay: остаться с текущей нормой ---
    if ($action === 'stay') {
        $flash->add('poem_practice', 'Вы остались с текущей нормой строф.');
        \logActivity($pdo, $userId, 'poem_stay', 'poem', $poemId, 'Пользователь остался');
        session_write_close();
        redirect("poem_practice.php?id=$poemId");
    }

    // --- Основная проверка ответов ---
    if ($phase === 'check_answers') {
        $answers = $_POST['answers'] ?? [];
        // Если все строфы введены верно
        if ($poemService->checkStanzas($newStanzas, $answers)) {
            $earned = $poemService->completePractice($poem, $newStanzas, $userId);
            $_SESSION['user']['coin_balance'] += $earned;
            unset($_SESSION['poem_practice_' . $poemId]);

            // Если это была последняя порция – сообщаем о завершении и идём в список стихов
            if ((int) $poem['current_stanza'] + count($newStanzas) >= $totalStanzas) {
                $flash->add('poem_practice', "Поздравляем! Стихотворение полностью выучено! Вы заработали $earned монет.");
                session_write_close();
                redirect("poems.php");
            }

            // Если можно увеличить норму – показываем страницу congratulations
            if ($poemService->canLevelUp($poem)) {
                $phase = 'congratulations';
                $message = "Поздравляем! Вы заработали $earned монет.";
            } else {
                // Норма уже максимальна – оставляем обычное сообщение
                $flash->add('poem_practice', "Поздравляем! Вы заработали $earned монет.");
                session_write_close();
                redirect("poem_practice.php?id=$poemId");
            }
        } else {
            $message = 'Не все строфы введены верно. Попробуйте ещё раз.';
            $phase = 'learn';  // возвращаем пользователя на этап ввода
        }
    }
}

// Если фаза передана в URL явно (например, после подсказки)
if (isset($_GET['phase']) && in_array($_GET['phase'], ['repeat', 'learn', 'congratulations'])) {
    $phase = $_GET['phase'];
}

// Проверяем, можно ли сегодня тренироваться.
// Блокируем только если нет важного сообщения (результата level_up/stay)
$canPractice = $poemService->canPracticeToday($poem);
if ($message === '' && !$canPractice && $currentStanza < $totalStanzas) {
    require_once __DIR__ . '/../../includes/header.php';
    echo '<div class="card"><p>Дневная норма строф уже выучена. Возвращайтесь завтра.</p>';
    echo '<a href="poems.php" class="button">Вернуться к заданиям</a></div>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Информация о стихотворении и прогрессе -->
<div class="card">
    <h1><?= e($poem['title']) ?></h1>
    <p>Прогресс: <?= $currentStanza ?> из <?= $totalStanzas ?> строф</p>
    <?php if ($message): ?>
        <div class="<?= (str_contains($message, 'Поздравляем') || str_contains($message, 'норма')) ? 'success' : 'error' ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($phase === 'congratulations'): ?>
    <!-- Экран поздравления с кнопками "Увеличить норму" и "Остаться" -->
    <div class="card" style="text-align:center;">
        <h2>Поздравляем!</h2>
        <p>Вы успешно выучили очередные строфы!</p>
        <?php if ($poemService->canLevelUp($poem)): ?>
            <p>Хотите увеличить ежедневную норму строф?</p>
            <form method="post" style="display:inline-block; margin:10px;">
                <input type="hidden" name="action" value="level_up">
                <button type="submit" class="button">Увеличить норму</button>
            </form>
            <form method="post" style="display:inline-block; margin:10px;">
                <input type="hidden" name="action" value="stay">
                <button type="submit" class="button button-secondary">Остаться</button>
            </form>
        <?php else: ?>
            <p>Достигнута максимальная норма строф в день (5).</p>
            <a href="poems.php" class="button">Вернуться к стихам</a>
        <?php endif; ?>
    </div>
<?php elseif ($phase === 'repeat' && $currentStanza > 0): ?>
    <!-- Повтор уже выученных строф -->
    <div class="card">
        <h3>Повторите выученные строфы</h3>
        <?php for ($i = 0; $i < $currentStanza; $i++): ?>
            <div style="background:#f0f4ff; padding:10px; border-radius:10px; margin-bottom:10px;">
                <?= nl2br(e(ltrim($allStanzas[$i]))) ?>
            </div>
        <?php endfor; ?>
        <?php if (!empty($newStanzas) && $canPractice): ?>
            <form method="post">
                <input type="hidden" name="phase" value="learn">
                <button type="submit" class="button">Перейти к новым строфам</button>
            </form>
        <?php else: ?>
            <a href="poems.php" class="button">Вернуться к заданиям</a>
        <?php endif; ?>
    </div>
<?php elseif ($phase === 'repeat' && $currentStanza == 0): ?>
    <!-- Ещё ни одной строфы не выучено – кнопка "Начать изучение" -->
    <?php if (!empty($newStanzas) && $canPractice): ?>
        <form method="post">
            <input type="hidden" name="phase" value="learn">
            <button type="submit" class="button">Начать изучение</button>
        </form>
    <?php else: ?>
        <a href="poems.php" class="button">Вернуться к заданиям</a>
    <?php endif; ?>
<?php elseif ($phase === 'learn' && !empty($newStanzas)): ?>
    <!-- Изучение новых строф: показать текст, затем скрыть и показать поле ввода -->
    <div class="card">
        <h3>Изучите новые строфы</h3>
        <?php foreach ($newStanzas as $idx => $stanzaText): ?>
            <div class="stanza-block" id="stanza-block-<?= $idx ?>" style="margin-bottom:20px;">
                <!-- Блок просмотра текста строфы -->
                <div class="stanza-view" id="stanza-view-<?= $idx ?>">
                    <div class="stanza-text" style="background:#f0f4ff; padding:12px; border-radius:10px; margin-bottom:10px;">
                        <?= nl2br(e(ltrim($stanzaText))) ?>
                    </div>
                    <button type="button" class="button" onclick="startRecall(<?= $idx ?>)">Проверить</button>
                </div>
                <!-- Блок ввода ответа (изначально скрыт) -->
                <div class="stanza-recall" id="stanza-recall-<?= $idx ?>" style="display:none;">
                    <textarea name="answers[<?= $idx ?>]" form="recall-form" rows="4" style="width:100%; border-radius: 10px; border: 1px solid #cfd6e4; padding: 10px;" placeholder="Введите строфу по памяти"></textarea>
                    <div style="margin-top:8px;">
                        <button type="button" class="button button-secondary" onclick="getPoemHint(<?= $poemId ?>, <?= $idx ?>)">Подсказка (15 монет)</button>
                        <span id="hint-status-<?= $idx ?>" style="margin-left:10px; font-size:14px; color:#667085;"></span>
                    </div>
                    <div id="hint-box-<?= $idx ?>" style="margin-top:10px; display:none;">
                        <div class="success" style="background:#fef9e7; padding:10px; border-radius:8px;">
                            <?= nl2br(e(ltrim($stanzaText))) ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <form method="post" id="recall-form">
            <input type="hidden" name="phase" value="check_answers">
            <button type="submit" class="button" id="submit-answers" style="display:none;">Ответить</button>
        </form>
    </div>
<?php elseif ($phase === 'learn' && empty($newStanzas)): ?>
    <div class="card">
        <p>Все строфы уже выучены! Поздравляем!</p>
        <a href="poems.php" class="button">Вернуться к заданиям</a>
    </div>
<?php endif; ?>

<script>
// Переключает блок строфы из режима просмотра в режим ввода
function startRecall(idx) {
    document.getElementById('stanza-view-' + idx).style.display = 'none';
    document.getElementById('stanza-recall-' + idx).style.display = 'block';
    checkAllRecalls();
}

// Показывает кнопку "Ответить", когда все строфы переведены в режим ввода
function checkAllRecalls() {
    const blocks = document.querySelectorAll('.stanza-block');
    let allRecalling = true;
    blocks.forEach(block => {
        const view = block.querySelector('.stanza-view');
        if (view && view.style.display !== 'none') {
            allRecalling = false;
        }
    });
    const btn = document.getElementById('submit-answers');
    if (btn) {
        btn.style.display = allRecalling ? 'inline-block' : 'none';
    }
}

// Асинхронный запрос подсказки для конкретной строфы
function getPoemHint(poemId, stanzaIdx) {
    const statusSpan = document.getElementById('hint-status-' + stanzaIdx);
    const hintBox = document.getElementById('hint-box-' + stanzaIdx);
    statusSpan.textContent = 'Загрузка...';

    fetch('hint_poem_ajax.php?poem_id=' + poemId + '&stanza_idx=' + stanzaIdx)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                statusSpan.textContent = 'Ошибка: ' + data.error;
            } else {
                statusSpan.textContent = '';
                hintBox.style.display = 'block';                   // показываем текст подсказки
                const coinSpan = document.querySelector('.coin-balance');
                if (coinSpan) {
                    coinSpan.textContent = parseInt(coinSpan.textContent) - 15; // сразу обновляем баланс на экране
                }
            }
        })
        .catch(err => {
            statusSpan.textContent = 'Ошибка соединения с сервером';
        });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>