<?php

namespace App\TaskHandlers\Attention;

use App\TaskHandlers\AbstractTaskHandler;

/**
 * Обработчик задания «Таблица Шульте».
 *
 * Классическая когнитивная тренировка: на поле размером N×N нужно
 * последовательно нажимать числа от 1. Размер таблицы зависит от выбранной
 * сложности и текущего уровня пользователя. Задание поддерживает встроенный
 * таймер, который передаётся в контроллер и сохраняется в БД.
 */
class SchulteTableHandler extends AbstractTaskHandler
{
    /** @return string Строковый идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'schulte_table';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Таблица Шульте';
    }

    /** @return string Краткое описание техники */
    public function getDescription(): string
    {
        return 'Найдите числа от 1 до N в порядке возрастания как можно быстрее.';
    }

    /**
     * Схема полей для редактора задания в админке.
     *
     * @return array
     */
    public function getEditorSchema(): array
    {
        return [
            'background_image' => ['type' => 'image', 'label' => 'Фоновое изображение (необязательно)'],
            'max_level' => [
                'type' => 'number', 'label' => 'Максимальный уровень', 'min' => 1, 'step' => 1,
                'hint' => 'Влияет на размер таблицы'
            ],
            'instruction_page2' => ['type' => 'text', 'label' => 'Инструкция после прохождения', 'rows' => 3]
        ];
    }

    /**
     * Валидация и нормализация контента, введённого администратором.
     *
     * @param array $rawContent Сырые данные из формы
     * @return array Очищенные и приведённые к нужным типам данные
     */
    public function validateAndNormalizeContent(array $rawContent): array
    {
        return [
            'background_image' => trim($rawContent['background_image'] ?? ''),
            'max_level' => (int)($rawContent['max_level'] ?? 0),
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
     * Рассчитывает размер таблицы на основе сложности и уровня.
     *
     * @param string $difficulty Уровень сложности (easy, medium, hard)
     * @param int    $level      Текущий уровень пользователя
     * @return int Число, определяющее сторону квадратной таблицы (N×N)
     */
    private function getTableSize(string $difficulty, int $level): int
    {
        $base = match ($difficulty) {
            'easy'   => 3,
            'medium' => 4,
            'hard'   => 5,
            default  => 3
        };
        return $base + $level;
    }

    /**
     * Генерирует случайный набор чисел от 1 до (size*size) для заполнения таблицы.
     *
     * @param int $size Сторона таблицы
     * @return array Массив чисел в случайном порядке
     */
    private function generateNumbers(int $size): array
    {
        $count = $size * $size;
        $numbers = range(1, $count);
        shuffle($numbers);
        return $numbers;
    }

    // ---------------------------------------------------------------
    //   getStudyData – чистые данные, без HTML
    // ---------------------------------------------------------------

    /**
     * Собирает все данные, необходимые для отображения фазы study.
     *
     * Генерирует таблицу, сохраняет её в сессию и возвращает ассоциативный массив.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Ссылка на сессионные данные задания
     * @return array Ассоциативный массив с ключами title, difficulty, size, numbers и др.
     */
    public function getStudyData(array $task, array &$sessionData): array
    {
        $content = json_decode($task['content'], true);
        $difficulty = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int)($sessionData['current_level'] ?? 0);
        $reward = match ($difficulty) {
            'easy'   => 5,
            'medium' => 10,
            'hard'   => 15,
            default  => 0
        };

        $size = $this->getTableSize($difficulty, $currentLevel);
        $numbers = $this->generateNumbers($size);

        // Сохраняем сгенерированные числа и размер в сессии для последующей проверки
        $sessionData['schulte_numbers'] = $numbers;
        $sessionData['schulte_size'] = $size;

        return [
            'title'            => $task['title'],
            'prompt'           => $task['prompt'],
            'difficulty'       => $difficulty,
            'level'            => $currentLevel,
            'reward'           => $reward,
            'background_image' => $content['background_image'] ?? '',
            'size'             => $size,
            'numbers'          => $numbers,
            'max_number'       => $size * $size,
        ];
    }

    // ---------------------------------------------------------------
    //   renderStudy – превращает данные в HTML с JS
    // ---------------------------------------------------------------

    /**
     * Генерирует HTML-код для фазы study, включая интерактивную таблицу и таймер.
     *
     * @param array $task Данные задания
     * @param array $data Данные, возвращённые getStudyData()
     * @return string HTML-разметка с JavaScript
     */
    public function renderStudy(array $task, array $data): string
    {
        ob_start();
        ?>
        <!-- Информационная шапка задания -->
        <div class="card task-info">
            <h1><?= e($data['title']) ?></h1>
            <p><strong>Сложность:</strong> <?= e($data['difficulty']) ?> (таблица <?= $data['size'] ?>×<?= $data['size'] ?>)</p>
            <p><strong>Уровень:</strong> <?= $data['level'] ?></p>
            <p><strong>Награда:</strong> <?= $data['reward'] ?> <img src="/assets/images/money.png" alt="монеты" class="coin-icon"></p>
            <?php if (!empty($data['prompt'])): ?>
                <div class="task-description"><?= nl2br(e($data['prompt'])) ?></div>
            <?php endif; ?>
        </div>

        <!-- Фоновое изображение (если задано) -->
        <?php if (!empty($data['background_image'])): ?>
            <div class="card" style="text-align:center;">
                <img src="<?= e($data['background_image']) ?>" alt="Фон" style="max-width:600px; width:100%; border-radius:12px;">
            </div>
        <?php endif; ?>

        <!-- Интерактивная таблица Шульте -->
        <div class="card">
            <p>Кликайте числа в порядке от 1 до <?= $data['max_number'] ?> как можно быстрее.</p>
            <div id="schulte-container" style="display:grid; grid-template-columns: repeat(<?= $data['size'] ?>, 1fr); gap:8px; max-width:400px; margin:20px auto;">
                <?php foreach ($data['numbers'] as $num): ?>
                    <div class="schulte-cell" data-number="<?= $num ?>"
                         style="background:#f0f4ff; border:1px solid #1f3c88; border-radius:10px; padding:15px 0; text-align:center; font-size:24px; cursor:pointer; user-select:none;">
                        <?= $num ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div id="schulte-status" style="text-align:center; margin-top:10px; font-weight:bold;"></div>
            <!-- Отображение текущего времени -->
            <div id="schulte-timer" style="text-align:center; font-size:20px; margin:10px 0;">Время: <span id="timer-value">0.0</span> сек</div>

            <!-- Скрытая форма для отправки результата -->
            <form method="post" id="schulte-form" style="display:none;">
                <input type="hidden" name="phase" value="check_answers">
                <input type="hidden" name="answers" id="answers-json">
                <input type="hidden" name="elapsed_time" id="elapsed-time">
            </form>
        </div>

        <!-- JavaScript: логика таймера и обработка кликов -->
        <script>
        (function() {
            // DOM-элементы, с которыми работает скрипт
            const cells = document.querySelectorAll(".schulte-cell");
            const statusDiv = document.getElementById("schulte-status");
            const timerSpan = document.getElementById("timer-value");
            const form = document.getElementById("schulte-form");
            const answersInput = document.getElementById("answers-json");
            const elapsedInput = document.getElementById("elapsed-time");

            // Текущее ожидаемое число (начинаем с 1)
            let currentNumber = 1;
            const totalNumbers = cells.length;
            let startTime = Date.now();
            let timerInterval = null;
            // Лог кликов: массив объектов {number, time}
            const clickLog = [];

            // Обновление таймера каждые 100 мс
            timerInterval = setInterval(() => {
                const elapsed = (Date.now() - startTime) / 1000;
                timerSpan.textContent = elapsed.toFixed(1);
            }, 100);

            // Навешиваем обработчик клика на каждую ячейку
            cells.forEach(cell => {
                cell.addEventListener("click", function() {
                    const num = parseInt(this.dataset.number);
                    // Повторный клик по уже нажатой ячейке игнорируется
                    if (this.classList.contains("clicked")) return;

                    const elapsed = (Date.now() - startTime) / 1000;
                    clickLog.push({ number: num, time: elapsed });

                    if (num === currentNumber) {
                        // Правильное число – закрашиваем ячейку зелёным и увеличиваем ожидаемое
                        this.classList.add("clicked");
                        this.style.background = "#c8e6c9";
                        currentNumber++;
                        // Если нажаты все числа – завершаем упражнение
                        if (currentNumber > totalNumbers) {
                            clearInterval(timerInterval);
                            statusDiv.textContent = "Отлично!";
                            submitResults();
                        }
                    } else {
                        // Ошибка – временно подсвечиваем красным
                        this.style.background = "#ffcdd2";
                        statusDiv.textContent = "Ошибка! Ожидалось " + currentNumber;
                        setTimeout(() => {
                            if (!this.classList.contains("clicked")) {
                                this.style.background = "#f0f4ff";
                            }
                        }, 500);
                    }
                });
            });

            /**
             * Отправляет результаты на сервер.
             * Записывает JSON с логом кликов и общее затраченное время в скрытые поля формы.
             */
            function submitResults() {
                answersInput.value = JSON.stringify(clickLog);
                elapsedInput.value = (Date.now() - startTime) / 1000;
                form.submit();
            }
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
     * для остальных фаз вызывает старый метод renderPhaseLegacy.
     *
     * @param array $task        Данные задания
     * @param string $phase      Текущая фаза
     * @param array &$sessionData Сессионные данные задания
     * @return string HTML-код фазы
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
     * Рендеринг фаз result и congratulations (старый код, не разделённый на данные/HTML).
     *
     * @param array $task
     * @param string $phase
     * @param array &$sessionData
     * @return string
     */
    private function renderPhaseLegacy(array $task, string $phase, array &$sessionData): string
    {
        $content = json_decode($task['content'], true);
        $currentLevel = (int)($sessionData['current_level'] ?? 0);

        ob_start();

        if ($phase === 'result' && isset($sessionData['results'])) {
            // Фаза показа результата
            $results = $sessionData['results'];
            $clicks = $results['clicks'] ?? [];
            $correct = count(array_filter($clicks, fn($c) => $c['correct']));
            $total = count($clicks);
            $time = $results['time'] ?? 0;
            echo '<h3>Результат</h3>';
            echo '<p>Время: ' . round($time, 1) . ' сек</p>';
            echo '<p>Правильных нажатий: ' . $correct . ' из ' . $total . '</p>';
            if ($results['all_correct'] ?? false) {
                echo '<div class="success">Все числа нажаты верно!</div>';
            } else {
                echo '<div class="error">Есть ошибки или не завершено.</div>';
            }
            echo '<form method="post"><input type="hidden" name="phase" value="restart"><button type="submit" class="button button-secondary">Пройти заново</button></form>';

        } elseif ($phase === 'congratulations') {
            // Фаза поздравления и предложения повысить уровень
            $nextLevel = $currentLevel + 1;
            $maxLevel = (int)($content['max_level'] ?? 1);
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
     * Проверяет ответы пользователя (клики по числам).
     *
     * Анализирует лог кликов, определяет, все ли числа были нажаты в правильном порядке,
     * и вычисляет общее затраченное время.
     *
     * @param array $task        Данные задания
     * @param array $userInput   POST-данные (содержит 'answers' и 'elapsed_time')
     * @param array &$sessionData Сессионные данные (schulte_numbers, schulte_size)
     * @return array Результаты проверки: 'results', 'correctCount', 'total'
     */
    public function processAnswer(array $task, array $userInput, array &$sessionData): array
    {
        $size = $sessionData['schulte_size'] ?? 3;
        $total = $size * $size;
        // Правильная последовательность чисел от 1 до total
        $expected = range(1, $total);

        // Восстанавливаем лог кликов из JSON
        $answers = json_decode($userInput['answers'] ?? '[]', true);
        $elapsed = floatval($userInput['elapsed_time'] ?? 0);

        $clicks = [];
        $allCorrect = true;
        $nextExpected = 1;
        // Проходим по каждому клику и сверяем с ожидаемым числом
        foreach ($answers as $click) {
            $num = (int)$click['number'];
            $correct = ($num === $nextExpected);
            if ($correct) {
                $nextExpected++;               // переходим к следующему числу
            } else {
                $allCorrect = false;           // была ошибка в порядке
            }
            $clicks[] = [
                'number' => $num,
                'correct' => $correct,
                'time' => $click['time'] ?? 0
            ];
        }

        // Упражнение завершено, если пользователь нажал все числа подряд
        $completed = ($nextExpected === $total + 1);
        $allCorrect = $allCorrect && $completed;

        return [
            'results' => [
                'clicks' => $clicks,
                'time' => $elapsed,
                'all_correct' => $allCorrect
            ],
            'correctCount' => $completed ? $total : ($nextExpected - 1),
            'total' => $total
        ];
    }

    // ---------------------------------------------------------------

    /**
     * Начальное состояние сессии задания.
     *
     * @param array $task Данные задания
     * @return array Массив с ключами schulte_numbers, schulte_size, difficulty, current_level
     */
    public function initializeSessionData(array $task): array
    {
        return [
            'schulte_numbers' => [],
            'schulte_size'    => 0,
            'difficulty'      => null,
            'current_level'   => 0
        ];
    }

    /**
     * Подсказка для данного задания не предусмотрена.
     *
     * @return null
     */
    public function getHint(array $task, array &$sessionData): ?string
    {
        return null;
    }
}