<?php

namespace App\TaskHandlers\Attention;

use App\TaskHandlers\AbstractTaskHandler;

/**
 * Обработчик задания «Сравнение последовательностей».
 *
 * Пользователю демонстрируются две строки символов одинаковой длины,
 * в нескольких случайных позициях символы различаются.
 * Задача — найти все такие позиции.
 *
 * Длина строк и количество различий зависят от сложности и текущего уровня.
 * Задание поддерживает встроенный таймер, фиксирующий общее время выполнения.
 */
class SpotDifferenceHandler extends AbstractTaskHandler
{
    /** @return string Строковый идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'spot_difference';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Сравнение последовательностей';
    }

    /** @return string Краткое описание техники */
    public function getDescription(): string
    {
        return 'Найдите все позиции, в которых две строки символов различаются.';
    }

    /**
     * Схема полей редактора задания в админке.
     *
     * @return array
     */
    public function getEditorSchema(): array
    {
        return [
            'background_image' => ['type' => 'image', 'label' => 'Фоновое изображение (необязательно)'],
            'max_level' => [
                'type' => 'number', 'label' => 'Максимальный уровень', 'min' => 1, 'step' => 1,
                'hint' => 'Влияет на длину строк и количество различий'
            ],
            'instruction_page2' => ['type' => 'text', 'label' => 'Инструкция после прохождения', 'rows' => 3]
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
     * Вычисляет длину строк на основе сложности и уровня.
     *
     * @param string $difficulty easy, medium, hard
     * @param int    $level      Текущий уровень пользователя
     * @return int Длина каждой строки
     */
    private function getSequenceLength(string $difficulty, int $level): int
    {
        $base = match ($difficulty) {
            'easy'   => 5,
            'medium' => 7,
            'hard'   => 10,
            default  => 5
        };
        return $base + 2 * $level;
    }

    /**
     * Определяет количество вносимых различий для заданной сложности.
     *
     * @param string $difficulty
     * @return int Число позиций, в которых строки будут различаться
     */
    private function getDifferenceCount(string $difficulty): int
    {
        return match ($difficulty) {
            'easy'   => 2,
            'medium' => 3,
            'hard'   => 5,
            default  => 2
        };
    }

    /**
     * Генерирует две последовательности символов с заданным числом различий.
     *
     * Сначала создаются две одинаковые строки из случайных символов,
     * затем в случайно выбранных позициях символы во второй строке заменяются на другие.
     *
     * @param int $length    Длина строк
     * @param int $diffCount Количество различий
     * @return array Ассоциативный массив с ключами seq1, seq2, diff_indices
     */
    private function generateSequences(int $length, int $diffCount): array
    {
        $symbols = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'; // допустимые символы
        $seq1 = [];
        $seq2 = [];
        // Заполняем строки одинаковыми случайными символами
        for ($i = 0; $i < $length; $i++) {
            $char = $symbols[random_int(0, strlen($symbols) - 1)];
            $seq1[] = $char;
            $seq2[] = $char;
        }
        // Выбираем случайные неповторяющиеся индексы для внесения различий
        $diffIndices = array_rand(array_flip(range(0, $length - 1)), min($diffCount, $length));
        if (!is_array($diffIndices)) {
            $diffIndices = [$diffIndices];
        }
        // Вносим изменения во вторую строку
        foreach ($diffIndices as $idx) {
            do {
                $newChar = $symbols[random_int(0, strlen($symbols) - 1)];
            } while ($newChar === $seq1[$idx]);
            $seq2[$idx] = $newChar;
        }
        return [
            'seq1'         => implode('', $seq1),
            'seq2'         => implode('', $seq2),
            'diff_indices' => $diffIndices
        ];
    }

    // ---------------------------------------------------------------
    //   getStudyData – чистые данные, без HTML
    // ---------------------------------------------------------------

    /**
     * Собирает данные, необходимые для отображения фазы study.
     *
     * Генерирует две строки, сохраняет их в сессию и возвращает массив данных.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Ссылка на сессионные данные задания
     * @return array
     */
    public function getStudyData(array $task, array &$sessionData): array
    {
        $content = json_decode($task['content'], true);
        $difficulty = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int)($sessionData['current_level'] ?? 0);
        $reward = match ($difficulty) {
            'easy' => 5, 'medium' => 10, 'hard' => 15, default => 0
        };

        $length = $this->getSequenceLength($difficulty, $currentLevel);
        $diffCount = $this->getDifferenceCount($difficulty);
        $sequences = $this->generateSequences($length, $diffCount);

        // Сохраняем сгенерированные данные в сессии, чтобы потом проверить ответы
        $sessionData['spot_data'] = $sequences;

        return [
            'title'            => $task['title'],
            'prompt'           => $task['prompt'],
            'difficulty'       => $difficulty,
            'level'            => $currentLevel,
            'reward'           => $reward,
            'background_image' => $content['background_image'] ?? '',
            'length'           => $length,
            'seq1'             => $sequences['seq1'],
            'seq2'             => $sequences['seq2'],
            'diff_indices'     => $sequences['diff_indices'],
        ];
    }

    // ---------------------------------------------------------------
    //   renderStudy – HTML + JS с таймером
    // ---------------------------------------------------------------

    /**
     * Генерирует HTML-код для фазы study, включая интерактивную область и таймер.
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
            <p><strong>Сложность:</strong> <?= e($data['difficulty']) ?></p>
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

        <div class="card">
            <h3>Найдите различия</h3>
            <p>Кликните на все позиции, где буквы/цифры не совпадают.</p>
            <!-- Отображение таймера -->
            <div id="spot-timer" style="text-align:center; font-size:20px; margin:10px 0;">Время: <span id="timer-value">0.0</span> сек</div>
            <div style="display:flex; justify-content:center; gap:30px; flex-wrap:wrap; margin:20px 0;">
                <!-- Строка 1 -->
                <div><strong>Строка 1</strong><div id="row1" style="display:flex; gap:4px; flex-wrap:wrap; justify-content:center;">
                    <?php for ($i = 0; $i < $data['length']; $i++): ?>
                        <div class="spot-cell row1" data-index="<?= $i ?>"
                             style="width:40px; height:40px; border:1px solid #cfd6e4; border-radius:6px; display:flex; align-items:center; justify-content:center; background:#f8faff; cursor:pointer; user-select:none; font-size:18px;">
                            <?= $data['seq1'][$i] ?>
                        </div>
                    <?php endfor; ?>
                </div></div>
                <!-- Строка 2 -->
                <div><strong>Строка 2</strong><div id="row2" style="display:flex; gap:4px; flex-wrap:wrap; justify-content:center;">
                    <?php for ($i = 0; $i < $data['length']; $i++): ?>
                        <div class="spot-cell row2" data-index="<?= $i ?>"
                             style="width:40px; height:40px; border:1px solid #cfd6e4; border-radius:6px; display:flex; align-items:center; justify-content:center; background:#f8faff; cursor:pointer; user-select:none; font-size:18px;">
                            <?= $data['seq2'][$i] ?>
                        </div>
                    <?php endfor; ?>
                </div></div>
            </div>
            <!-- Статус выделения -->
            <div id="spot-status" style="text-align:center; margin-top:10px;"></div>

            <!-- Форма отправки результатов (изначально скрыта) -->
            <form method="post" id="spot-form" style="display:none;">
                <input type="hidden" name="phase" value="check_answers">
                <input type="hidden" name="answers" id="spot-answers">
                <input type="hidden" name="elapsed_time" id="elapsed-time">
                <button type="submit" class="button">Проверить</button>
            </form>
        </div>

        <script>
        (function() {
            // DOM-элементы
            const cells = document.querySelectorAll(".spot-cell");
            const form = document.getElementById("spot-form");
            const answersInput = document.getElementById("spot-answers");
            const elapsedInput = document.getElementById("elapsed-time");
            const statusDiv = document.getElementById("spot-status");
            const timerSpan = document.getElementById("timer-value");
            const selectedIndices = new Set();    // множество выбранных индексов

            // Запуск таймера
            let startTime = Date.now();
            let timerInterval = setInterval(() => {
                const elapsed = (Date.now() - startTime) / 1000;
                timerSpan.textContent = elapsed.toFixed(1);
            }, 100);

            // Обработчик клика по ячейке
            cells.forEach(cell => {
                cell.addEventListener("click", function() {
                    const idx = parseInt(this.dataset.index);
                    if (selectedIndices.has(idx)) {
                        // Снимаем выделение
                        selectedIndices.delete(idx);
                        this.style.background = "#f8faff";
                    } else {
                        // Добавляем выделение (жёлтая подсветка)
                        selectedIndices.add(idx);
                        this.style.background = "#fff9c4";
                    }
                    // Синхронизируем подсветку между верхней и нижней строками
                    document.querySelectorAll(`.spot-cell[data-index="${idx}"]`).forEach(c => {
                        if (selectedIndices.has(idx)) {
                            c.style.background = "#fff9c4";
                        } else {
                            c.style.background = "#f8faff";
                        }
                    });
                    // Обновляем статус и показываем кнопку «Проверить», если что-то выделено
                    statusDiv.textContent = "Выделено позиций: " + selectedIndices.size;
                    form.style.display = selectedIndices.size > 0 ? "block" : "none";
                });
            });

            // Перед отправкой формы останавливаем таймер и записываем результаты
            document.getElementById("spot-form").addEventListener("submit", function(e) {
                clearInterval(timerInterval);
                answersInput.value = JSON.stringify(Array.from(selectedIndices));
                elapsedInput.value = (Date.now() - startTime) / 1000;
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
    //   renderPhaseLegacy – рендеринг result
    // ---------------------------------------------------------------

    /**
     * Рендеринг фазы result (старый код).
     *
     * @param array $task
     * @param string $phase
     * @param array &$sessionData
     * @return string
     */
    private function renderPhaseLegacy(array $task, string $phase, array &$sessionData): string
    {
        ob_start();

        if ($phase === 'result' && isset($sessionData['results'])) {
            // Результат сравнения
            $results = $sessionData['results'];
            $found = $results['found'] ?? [];           // индексы, выбранные пользователем
            $expected = $results['expected'] ?? [];     // правильные индексы
            $correct = count(array_intersect($found, $expected));
            $missed = array_diff($expected, $found);    // индексы, которые пользователь пропустил
            $extra = array_diff($found, $expected);     // индексы, выбранные ошибочно
            $time = $results['time'] ?? 0;

            echo '<h3>Результат</h3>';
            echo '<p>Время: ' . round($time, 1) . ' сек</p>';
            echo '<p>Найдено совпадений: ' . $correct . ' из ' . count($expected) . '</p>';
            if ($missed) echo '<p class="error">Пропущено: позиции ' . implode(', ', $missed) . '</p>';
            if ($extra) echo '<p class="error">Лишние: позиции ' . implode(', ', $extra) . '</p>';
            if ($correct === count($expected)) {
                echo '<div class="success">Все различия найдены!</div>';
            }
            echo '<form method="post"><input type="hidden" name="phase" value="restart"><button type="submit" class="button button-secondary">Пройти заново</button></form>';
        }

        return ob_get_clean();
    }

    // ---------------------------------------------------------------
    //   processAnswer – проверка ответов
    // ---------------------------------------------------------------

    /**
     * Проверяет ответы пользователя: сравнивает индексы, выбранные пользователем,
     * с реальными индексами различий.
     *
     * @param array $task
     * @param array $userInput   POST-данные (answers — JSON-массив индексов, elapsed_time)
     * @param array &$sessionData Сессионные данные (содержит spot_data)
     * @return array Результаты с ключами 'results', 'correctCount', 'total'
     */
    public function processAnswer(array $task, array $userInput, array &$sessionData): array
    {
        // Извлекаем эталонные индексы из сессии
        $data = $sessionData['spot_data'] ?? [];
        $expected = $data['diff_indices'] ?? [];
        // Индексы, выбранные пользователем
        $userIndices = json_decode($userInput['answers'] ?? '[]', true);
        $userIndices = array_map('intval', $userIndices);
        $correctCount = count(array_intersect($userIndices, $expected));
        $elapsed = floatval($userInput['elapsed_time'] ?? 0);

        return [
            'results' => [
                'found'       => $userIndices,
                'expected'    => $expected,
                'all_correct' => $correctCount === count($expected) && count($userIndices) === count($expected),
                'time'        => $elapsed
            ],
            'correctCount' => $correctCount,
            'total'        => count($expected)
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
            'spot_data'     => [],
            'difficulty'    => null,
            'current_level' => 0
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