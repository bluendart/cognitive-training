<?php

namespace App\TaskHandlers\Attention;

use App\TaskHandlers\AbstractTaskHandler;

/**
 * Обработчик задания «Тест Струпа».
 *
 * Пользователь видит слова‑названия цветов, написанные разными цветами.
 * Задача — как можно быстрее нажать кнопку, соответствующую **цвету шрифта**,
 * игнорируя смысл слова.
 *
 * Часть проб являются конгруэнтными (слово и цвет совпадают),
 * часть — неконгруэнтными (слово и цвет различаются).
 * По результатам вычисляется среднее время реакции, отдельно для конгруэнтных
 * и неконгруэнтных проб.
 *
 * Задание поддерживает встроенный таймер, который передаётся в контроллер
 * и сохраняется в базу данных.
 */
class StroopTestHandler extends AbstractTaskHandler
{
    /** @var array Список внутренних идентификаторов цветов */
    private const COLORS = ['red', 'green', 'blue', 'yellow', 'purple'];

    /** @var array Человекочитаемые названия цветов (ключи — идентификаторы) */
    private const COLOR_NAMES = [
        'red'    => 'Красный',
        'green'  => 'Зелёный',
        'blue'   => 'Синий',
        'yellow' => 'Жёлтый',
        'purple' => 'Фиолетовый'
    ];

    /** @var array HEX‑коды цветов для отображения */
    private const HEX = [
        'red'    => '#d32f2f',
        'green'  => '#388e3c',
        'blue'   => '#1976d2',
        'yellow' => '#fbc02d',
        'purple' => '#7b1fa2'
    ];

    /** @return string Идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'stroop_test';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Тест Струпа';
    }

    /** @return string Краткое описание */
    public function getDescription(): string
    {
        return 'Назовите цвет шрифта, игнорируя значение слова.';
    }

    /**
     * Схема полей редактора задания в админке.
     *
     * @return array
     */
    public function getEditorSchema(): array
    {
        return [
            'max_level' => [
                'type'  => 'number',
                'label' => 'Максимальный уровень',
                'min'   => 1,
                'step'  => 1,
                'hint'  => 'Влияет на количество проб'
            ],
            'instruction_page2' => [
                'type'  => 'text',
                'label' => 'Инструкция после прохождения',
                'rows'  => 3
            ]
        ];
    }

    /**
     * Валидация и нормализация контента, введённого администратором.
     *
     * @param array $rawContent
     * @return array
     */
    public function validateAndNormalizeContent(array $rawContent): array
    {
        return [
            'max_level'         => (int) ($rawContent['max_level'] ?? 0),
            'instruction_page2' => trim($rawContent['instruction_page2'] ?? '')
        ];
    }

    /** @return bool Задание поддерживает выбор сложности */
    public function supportsDifficultySelection(): bool { return true; }

    /** @return bool Пользовательские слова не используются */
    public function supportsCustomWords(): bool { return false; }

    /** @return int Количество требуемых слов (всегда 0) */
    public function getRequiredWordsCount(array $task, array $sessionData): int
    {
        return 0;
    }

    /** @return bool Задание имеет встроенный таймер */
    public function hasBuiltInTimer(): bool
    {
        return true;
    }

    /**
     * Генерирует список проб (trials) для текущей сложности и уровня.
     *
     * Примерно 30% проб делаются конгруэнтными (слово и цвет совпадают),
     * остальные — неконгруэнтными (слово и цвет различаются).
     * Порядок проб случайный.
     *
     * @param string $difficulty Уровень сложности
     * @param int    $level      Текущий уровень пользователя
     * @return array Массив проб, каждая — ['word', 'color', 'congruent']
     */
    private function generateTrials(string $difficulty, int $level): array
    {
        $total = match ($difficulty) {
            'easy'   => 6,
            'medium' => 10,
            'hard'   => 15,
            default  => 6
        };
        $total += 2 * $level;

        // Примерно 30% проб будут конгруэнтными
        $congruentCount   = intval($total * 0.3);
        $incongruentCount = $total - $congruentCount;

        $trials = [];

        // Генерируем конгруэнтные пробы
        for ($i = 0; $i < $congruentCount; $i++) {
            $color = self::COLORS[array_rand(self::COLORS)];
            $trials[] = [
                'word'      => self::COLOR_NAMES[$color],
                'color'     => $color,
                'congruent' => true
            ];
        }

        // Генерируем неконгруэнтные пробы (цвет шрифта гарантированно не совпадает с текстом)
        for ($i = 0; $i < $incongruentCount; $i++) {
            $wordColor = self::COLORS[array_rand(self::COLORS)];
            do {
                $fontColor = self::COLORS[array_rand(self::COLORS)];
            } while ($fontColor === $wordColor);
            $trials[] = [
                'word'      => self::COLOR_NAMES[$wordColor],
                'color'     => $fontColor,
                'congruent' => false
            ];
        }

        // Перемешиваем, чтобы пользователь не видел закономерности
        shuffle($trials);
        return $trials;
    }

    // ---------------------------------------------------------------
    //   getStudyData – чистые данные, без HTML
    // ---------------------------------------------------------------

    /**
     * Собирает все данные, необходимые для отображения фазы study.
     *
     * Генерирует пробы, сохраняет их в сессию и возвращает ассоциативный массив.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Ссылка на сессионные данные
     * @return array
     */
    public function getStudyData(array $task, array &$sessionData): array
    {
        $content      = json_decode($task['content'], true);
        $difficulty   = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int) ($sessionData['current_level'] ?? 0);
        $reward       = match ($difficulty) {
            'easy'   => 5,
            'medium' => 10,
            'hard'   => 15,
            default  => 0
        };

        $trials = $this->generateTrials($difficulty, $currentLevel);
        $sessionData['stroop_trials'] = $trials;

        return [
            'title'      => $task['title'],
            'prompt'     => $task['prompt'],
            'difficulty' => $difficulty,
            'level'      => $currentLevel,
            'reward'     => $reward,
            'trials'     => $trials,
            'total'      => count($trials),
            'colors'     => self::COLORS,
            'colorNames' => self::COLOR_NAMES,
            'hex'        => self::HEX,
        ];
    }

    // ---------------------------------------------------------------
    //   renderStudy – HTML + JS с таймером
    // ---------------------------------------------------------------

    /**
     * Генерирует HTML‑код для фазы study, включая интерактивный тест и таймер.
     *
     * @param array $task Данные задания
     * @param array $data Данные, возвращённые getStudyData()
     * @return string HTML‑разметка с JavaScript
     */
    public function renderStudy(array $task, array $data): string
    {
        ob_start();
        ?>
        <!-- Информационная шапка задания -->
        <div class="card task-info">
            <h1><?= e($data['title']) ?></h1>
            <p><strong>Сложность:</strong> <?= e($data['difficulty']) ?></p>
            <p><strong>Уровень:</strong> <?= $data['level'] ?></p>
            <p><strong>Награда:</strong> <?= $data['reward'] ?> <img src="/assets/images/money.png" alt="монеты" class="coin-icon"></p>
            <?php if (!empty($data['prompt'])): ?>
                <div class="task-description"><?= nl2br(e($data['prompt'])) ?></div>
            <?php endif; ?>
        </div>

        <div class="card">
            <p>Нажимайте кнопку, соответствующую <strong>цвету шрифта</strong>, игнорируя значение слова.</p>

            <!-- Стимул — слово, цвет которого меняется -->
            <div id="stroop-stimulus" style="text-align:center; font-size:48px; font-weight:bold; margin:20px 0; min-height:80px;"></div>

            <!-- Кнопки для выбора цвета -->
            <div id="stroop-buttons" style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap; margin:20px 0;">
                <?php foreach ($data['colors'] as $c): ?>
                    <button type="button" class="stroop-btn" data-color="<?= $c ?>"
                            style="padding:10px 20px; border:2px solid #ccc; border-radius:10px; background:<?= $data['hex'][$c] ?>; color:#fff; font-size:18px; cursor:pointer;">
                        <?= e($data['colorNames'][$c]) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Статус текущей пробы -->
            <div id="stroop-status" style="text-align:center;"></div>

            <!-- Таймер -->
            <div id="stroop-timer" style="text-align:center; font-size:20px; margin:10px 0;">Время: <span id="timer-value">0.0</span> сек</div>

            <!-- Скрытая форма для отправки ответов -->
            <form method="post" id="stroop-form" style="display:none;">
                <input type="hidden" name="phase" value="check_answers">
                <input type="hidden" name="answers" id="stroop-answers">
                <input type="hidden" name="elapsed_time" id="elapsed-time">
            </form>
        </div>

        <script>
        // Передаём HEX‑цвета в JavaScript
        const hexColors = <?= json_encode($data['hex']) ?>;
        (function() {
            // Все пробы загружаются из PHP-переменной
            const trials = <?= json_encode($data['trials']) ?>;
            const total = trials.length;
            let currentIdx = 0;                // индекс текущей пробы
            let startTime = Date.now();
            const answers = [];               // накапливаем ответы

            // Обновление таймера каждые 100 мс
            let timerInterval = setInterval(() => {
                const elapsed = (Date.now() - startTime) / 1000;
                document.getElementById("timer-value").textContent = elapsed.toFixed(1);
            }, 100);

            /**
             * Показывает пробу с заданным индексом.
             * Если индекс >= total — завершаем тест и отправляем форму.
             */
            function showTrial(idx) {
                if (idx >= total) {
                    clearInterval(timerInterval);
                    document.getElementById("stroop-stimulus").textContent = "Завершено!";
                    document.getElementById("stroop-buttons").innerHTML = "";
                    document.getElementById("stroop-answers").value = JSON.stringify(answers);
                    document.getElementById("elapsed-time").value = (Date.now() - startTime) / 1000;
                    document.getElementById("stroop-form").submit();
                    return;
                }
                const t = trials[idx];
                document.getElementById("stroop-stimulus").textContent = t.word;
                document.getElementById("stroop-stimulus").style.color = hexColors[t.color] || "#000";
                document.getElementById("stroop-status").textContent = "Проба " + (idx + 1) + " из " + total;
            }
            showTrial(0);   // начинаем с первой пробы

            // Навешиваем обработчики на кнопки цветов
            document.querySelectorAll(".stroop-btn").forEach(btn => {
                btn.addEventListener("click", function() {
                    const chosenColor = this.dataset.color;
                    const trial = trials[currentIdx];
                    const correct = (chosenColor === trial.color);
                    const reactionTime = (Date.now() - startTime) / 1000;
                    // Сохраняем ответ
                    answers.push({
                        trial: currentIdx,
                        chosen: chosenColor,
                        correct: correct,
                        rt: reactionTime
                    });
                    currentIdx++;
                    showTrial(currentIdx);   // переходим к следующей пробе
                });
            });
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    // ---------------------------------------------------------------
    //   renderPhase – диспетчер фаз
    // ---------------------------------------------------------------

    /**
     * Главный метод рендеринга, вызываемый контроллером.
     *
     * Для фазы 'study' делегирует работу в getStudyData + renderStudy,
     * для остальных фаз вызывает renderPhaseLegacy.
     *
     * @param array $task
     * @param string $phase
     * @param array &$sessionData
     * @return string
     */
    public function renderPhase(array $task, string $phase, array &$sessionData): string
    {
        if ($phase === 'study') {
            $data = $this->getStudyData($task, $sessionData);
            return $this->renderStudy($task, $data);
        }

        return $this->renderPhaseLegacy($task, $phase, $sessionData);
    }

    // ---------------------------------------------------------------
    //   renderPhaseLegacy – фазы result и congratulations
    // ---------------------------------------------------------------

    /**
     * Рендеринг фаз result и congratulations (старый код).
     *
     * @param array $task
     * @param string $phase
     * @param array &$sessionData
     * @return string
     */
    private function renderPhaseLegacy(array $task, string $phase, array &$sessionData): string
    {
        $content      = json_decode($task['content'], true);
        $currentLevel = (int) ($sessionData['current_level'] ?? 0);

        ob_start();

        if ($phase === 'result' && isset($sessionData['results'])) {
            $res      = $sessionData['results'];
            $total    = $sessionData['total'] ?? 0;
            $correct  = $sessionData['correctCount'] ?? 0;
            $avgRt    = $res['avg_rt'] ?? 0;
            $congruentRt   = $res['congruent_rt'] ?? null;
            $incongruentRt = $res['incongruent_rt'] ?? null;

            echo '<h3>Результат</h3>';
            echo '<p>Правильных ответов: ' . $correct . ' из ' . $total . '</p>';
            echo '<p>Среднее время реакции: ' . round($avgRt, 1) . ' сек</p>';
            if ($congruentRt !== null) {
                echo '<p>Среднее время (конгруэнтные): ' . round($congruentRt, 1) . ' сек</p>';
            }
            if ($incongruentRt !== null) {
                echo '<p>Среднее время (неконгруэнтные): ' . round($incongruentRt, 1) . ' сек</p>';
            }
            if ($correct === $total) {
                echo '<div class="success">Все ответы верны!</div>';
            }

            echo '<form method="post"><input type="hidden" name="phase" value="restart"><button type="submit" class="button button-secondary">Пройти заново</button></form>';

        } elseif ($phase === 'congratulations') {
            // Поздравление с возможностью повысить уровень
            $nextLevel  = $currentLevel + 1;
            $maxLevel   = (int) ($content['max_level'] ?? 1);
            $canLevelUp = $nextLevel <= $maxLevel;
            echo '<div class="card" style="text-align:center;">';
            echo '<h2>Поздравляем!</h2><p>Вы прошли сложный уровень ' . $currentLevel . '!</p>';
            if ($canLevelUp) {
                echo '<p>Можно перейти на уровень ' . $nextLevel . '.</p>';
                echo '<form method="post" style="display:inline-block; margin:10px;"><input type="hidden" name="phase" value="level_up"><button type="submit" class="button">Перейти на следующий уровень</button></form>';
            } else {
                echo '<p>Вы достигли максимального уровня!</p>';
            }
            echo '<form method="post" style="display:inline-block; margin:10px;"><input type="hidden" name="phase" value="stay"><button type="submit" class="button button-secondary">Остаться</button></form>';
            echo '</div>';
        }

        return ob_get_clean();
    }

    // ---------------------------------------------------------------
    //   processAnswer – проверка ответов
    // ---------------------------------------------------------------

    /**
     * Анализирует ответы пользователя, полученные из JavaScript.
     *
     * Для каждой пробы сравнивает выбранный цвет с правильным и записывает время реакции.
     * Вычисляет общее среднее время, а также отдельно для конгруэнтных и неконгруэнтных проб.
     *
     * @param array $task
     * @param array $userInput   POST-данные (answers — JSON-массив, elapsed_time)
     * @param array &$sessionData Сессионные данные (содержит stroop_trials)
     * @return array Результаты проверки
     */
    public function processAnswer(array $task, array $userInput, array &$sessionData): array
    {
        $answers = json_decode($userInput['answers'] ?? '[]', true);
        $trials = $sessionData['stroop_trials'] ?? [];

        $correctCount   = 0;
        $rts             = [];
        $congruentRts    = [];
        $incongruentRts  = [];

        foreach ($answers as $ans) {
            $trial = $trials[$ans['trial']] ?? null;
            if ($trial && $ans['correct']) {
                $correctCount++;
            }
            if (isset($ans['rt'])) {
                $rts[] = $ans['rt'];
                if ($trial && $trial['congruent']) {
                    $congruentRts[] = $ans['rt'];
                } elseif ($trial && !$trial['congruent']) {
                    $incongruentRts[] = $ans['rt'];
                }
            }
        }

        // Вычисляем средние времена
        $avgRt          = count($rts)           ? array_sum($rts) / count($rts)                   : 0;
        $congruentRt    = count($congruentRts)  ? array_sum($congruentRts) / count($congruentRts)  : null;
        $incongruentRt  = count($incongruentRts)? array_sum($incongruentRts) / count($incongruentRts): null;

        return [
            'results' => [
                'correctCount'   => $correctCount,
                'total'          => count($trials),
                'avg_rt'         => $avgRt,
                'congruent_rt'   => $congruentRt,
                'incongruent_rt' => $incongruentRt,
                'all_correct'    => $correctCount === count($trials)
            ],
            'correctCount' => $correctCount,
            'total'        => count($trials)
        ];
    }

    // ---------------------------------------------------------------

    /**
     * Начальное состояние сессии задания.
     *
     * @param array $task
     * @return array
     */
    public function initializeSessionData(array $task): array
    {
        return [
            'stroop_trials'   => [],
            'stroop_current'  => 0,
            'stroop_answers'  => [],
            'difficulty'      => null,
            'current_level'   => 0
        ];
    }

    /**
     * Подсказка не предусмотрена.
     *
     * @return null
     */
    public function getHint(array $task, array &$sessionData): ?string
    {
        return null;
    }
}