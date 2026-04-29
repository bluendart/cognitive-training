<?php

namespace App\TaskHandlers\Thinking;

use App\TaskHandlers\AbstractTaskHandler;
use InvalidArgumentException;

/**
 * Обработчик задания «Числовые последовательности».
 *
 * Пользователю показывается несколько чисел, образующих закономерность,
 * и необходимо ввести следующее число в последовательности.
 *
 * Количество заданий в одном подходе зависит от сложности:
 * - easy:   1 последовательность,
 * - medium: 2 последовательности,
 * - hard:   3 последовательности.
 *
 * Уникальная особенность: с повышением уровня количество **видимых** чисел
 * уменьшается, что делает задание сложнее (на уровне 0 показываются все числа,
 * кроме ответа; на каждом следующем уровне скрывается ещё одно число,
 * но всегда остаётся минимум 3 видимых числа).
 *
 * Последовательности выбираются случайно, но гарантированно не повторяются
 * в рамках одного подхода.
 */
class NumberSequenceHandler extends AbstractTaskHandler
{
    /** @return string Идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'number_sequence';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Числовые последовательности';
    }

    /** @return string Краткое описание техники */
    public function getDescription(): string
    {
        return 'Найдите закономерность и введите следующее число.';
    }

    /**
     * Схема полей редактора в админке.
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
                'hint'  => 'С каждым уровнем уменьшается количество видимых чисел (минимум 3)'
            ],
            'instruction_page2' => [
                'type'  => 'text',
                'label' => 'Инструкция после прохождения',
                'rows'  => 3
            ],
            'sequence_bank' => [
                'type'        => 'textarea',
                'label'       => 'Банк последовательностей (CSV)',
                'rows'        => 10,
                'placeholder' => "2,5,8,11,14\n3,6,12,24,48\n1,1,2,3,5,8",
                'hint'        => 'Каждая строка: числа через запятую. Последнее число – правильный ответ. Минимум 3 числа в строке.'
            ]
        ];
    }

    /**
     * Валидация и нормализация контента, введённого администратором.
     *
     * Каждая строка банка разбирается по запятым. Все числа, кроме последнего,
     * считаются видимой частью последовательности, последнее — правильным ответом.
     *
     * @param array $rawContent Сырые данные из формы
     * @return array Нормализованные данные
     * @throws InvalidArgumentException Если число не числовое, чисел менее трёх
     *                                  или всего последовательностей меньше трёх
     */
    public function validateAndNormalizeContent(array $rawContent): array
    {
        $content = [];
        $content['max_level'] = (int)($rawContent['max_level'] ?? 0);
        $content['instruction_page2'] = trim($rawContent['instruction_page2'] ?? '');

        $rawLines = explode("\n", $rawContent['sequence_bank'] ?? '');
        $sequences = [];
        foreach ($rawLines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // Разбираем строку по запятым, обрезаем пробелы
            $numbers = array_map('trim', explode(',', $line));
            $clean = [];
            foreach ($numbers as $n) {
                if (!is_numeric($n)) {
                    throw new InvalidArgumentException("Некорректное число: $n в строке $line");
                }
                $clean[] = (float)$n;
            }
            if (count($clean) < 3) {
                throw new InvalidArgumentException("Минимум 3 числа в строке: $line");
            }
            // Всё, кроме последнего — видимые числа, последнее — правильный ответ
            $sequences[] = [
                'numbers' => array_slice($clean, 0, -1),
                'answer'  => end($clean)
            ];
        }
        if (count($sequences) < 3) {
            throw new InvalidArgumentException('Минимум 3 последовательности в банке.');
        }
        $content['sequence_bank'] = $sequences;
        return $content;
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

    /**
     * Возвращает количество последовательностей, показываемых за один подход.
     *
     * @param string $difficulty Уровень сложности
     * @return int 1, 2 или 3
     */
    private function getTaskCount(string $difficulty): int
    {
        return match ($difficulty) {
            'easy'   => 1,
            'medium' => 2,
            'hard'   => 3,
            default  => 1
        };
    }

    // ---------------------------------------------------------------
    //   Подготовка последовательностей
    // ---------------------------------------------------------------

    /**
     * Выбирает случайные уникальные последовательности из банка и готовит их
     * к отображению с учётом текущего уровня.
     *
     * @param array  $bank       Полный банк последовательностей
     * @param string $difficulty Уровень сложности
     * @param int    $level      Текущий уровень пользователя
     * @return array Массив подготовленных последовательностей
     */
    private function prepareSequences(array $bank, string $difficulty, int $level): array
    {
        $count = $this->getTaskCount($difficulty);

        // Фильтруем последовательности, в которых достаточно чисел для показа + ответ.
        // Чем выше уровень, тем меньше чисел показываем, но всегда >= 3.
        $suitable = array_filter($bank, function($s) use ($level) {
            $total  = count($s['numbers']) + 1;                        // полная длина с ответом
            $needed = min($total - 1, max(3, $total - 1 - $level));    // сколько чисел покажем
            return $needed >= 3;
        });
        if (empty($suitable)) {
            $suitable = $bank;
        }
        $suitable = array_values($suitable);    // переиндексируем

        // Случайные уникальные ключи
        $count = min($count, count($suitable));
        $keys  = array_rand($suitable, $count);
        if (!is_array($keys)) {
            $keys = [$keys];
        }

        $result = [];
        foreach ($keys as $k) {
            $result[] = $this->prepareSingleFromSequence($suitable[$k], $level);
        }
        return $result;
    }

    /**
     * Готовит одну последовательность к показу: определяет, сколько чисел
     * будет видно, и какое число будет правильным ответом.
     *
     * Логика:
     * - На уровне 0 видны все числа, кроме правильного ответа (максимальная подсказка).
     * - С каждым следующим уровнем скрывается ещё одно число с конца.
     * - Минимальное количество видимых чисел — 3.
     * - Правильный ответ — число, следующее сразу за последним видимым.
     *
     * @param array $seq   Одна последовательность из банка (numbers + answer)
     * @param int   $level Текущий уровень пользователя
     * @return array Ассоциативный массив с ключами numbers (видимые) и answer (правильный ответ)
     */
    private function prepareSingleFromSequence(array $seq, int $level): array
    {
        // Формируем полный массив: все числа + ответ
        $fullNumbers = array_merge($seq['numbers'], [$seq['answer']]);
        $total = count($fullNumbers);

        // Вычисляем, сколько чисел должно быть видно.
        // total - 1 — это максимум (все, кроме ответа).
        // С каждым уровнем скрываем ещё одно число, но не меньше 3.
        $visibleCount = max(3, $total - 1 - $level);

        // Берём первые $visibleCount чисел
        $visibleNumbers = array_slice($fullNumbers, 0, $visibleCount);

        // Правильный ответ — число, следующее за последним видимым.
        // Если по какой-то причине индекс вышел за границы, берём последнее число.
        $correctAnswer = $fullNumbers[$visibleCount] ?? end($fullNumbers);

        return [
            'numbers' => $visibleNumbers,
            'answer'  => $correctAnswer,
        ];
    }

    // ---------------------------------------------------------------
    //   getStudyData – чистые данные
    // ---------------------------------------------------------------

    /**
     * Собирает все данные, необходимые для отображения фазы study.
     *
     * Выбирает уникальные последовательности из банка и сохраняет их в сессию
     * для последующей проверки ответа.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Ссылка на сессионные данные
     * @return array Ассоциативный массив с ключами title, sequences и др.
     */
    public function getStudyData(array $task, array &$sessionData): array
    {
        $content      = json_decode($task['content'], true);
        $difficulty   = $sessionData['difficulty'] ?? 'easy';
        $currentLevel = (int)($sessionData['current_level'] ?? 0);
        $reward       = match ($difficulty) {
            'easy'   => 5,
            'medium' => 10,
            'hard'   => 15,
            default  => 0
        };

        $sequences = $this->prepareSequences($content['sequence_bank'], $difficulty, $currentLevel);
        $sessionData['current_sequences'] = $sequences;

        return [
            'title'      => $task['title'],
            'prompt'     => $task['prompt'],
            'difficulty' => $difficulty,
            'level'      => $currentLevel,
            'reward'     => $reward,
            'sequences'  => $sequences,
        ];
    }

    // ---------------------------------------------------------------
    //   renderStudy – HTML с формой
    // ---------------------------------------------------------------

    /**
     * Генерирует HTML-код для фазы study.
     *
     * Для каждой последовательности выводит видимые числа и текстовое поле
     * для ввода предполагаемого следующего числа.
     *
     * @param array $task Данные задания
     * @param array $data Данные, возвращённые getStudyData()
     * @return string HTML-разметка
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

        <!-- Список последовательностей с полями ввода -->
        <div class="card">
            <form method="post">
                <input type="hidden" name="phase" value="check_answers">
                <?php foreach ($data['sequences'] as $idx => $seq): ?>
                    <div style="margin-bottom:20px; border-bottom:1px solid #e2e8f4; padding-bottom:15px;">
                        <p><strong>Задание <?= $idx + 1 ?>:</strong>
                            <?php foreach ($seq['numbers'] as $num): ?>
                                <span style="margin:0 8px;"><?= $num ?></span>
                            <?php endforeach; ?>
                            <span style="margin:0 8px; font-weight:bold; color:#1f3c88;">?</span>
                        </p>
                        <!-- Поле для ввода числа (допускаются дробные) -->
                        <input type="number" step="any" name="answers[<?= $idx ?>]" required style="width:120px; font-size:18px;">
                    </div>
                <?php endforeach; ?>
                <button type="submit" class="button">Ответить</button>
            </form>
        </div>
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
    //   renderPhaseLegacy – result, congratulations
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
        $currentLevel = (int)($sessionData['current_level'] ?? 0);

        ob_start();

        if ($phase === 'result' && isset($sessionData['results'])) {
            // Показ результата: для каждой последовательности выводится видимые числа и ответ
            $details = $sessionData['results']['details'] ?? [];
            $total   = count($details);
            $correct = count(array_filter($details, fn($d) => $d['is_correct']));
            echo '<h3>Результат: ' . $correct . ' из ' . $total . '</h3>';
            foreach ($details as $idx => $d) {
                echo '<div class="' . ($d['is_correct'] ? 'success' : 'error') . '">';
                echo '<strong>Последовательность ' . ($idx + 1) . ':</strong> ';
                foreach ($d['numbers'] as $num) {
                    echo $num . ' ';
                }
                echo '? → ваш ответ "' . e($d['user']) . '" (правильно: ' . e($d['correct']) . ')';
                echo '</div>';
            }
            echo '<form method="post"><input type="hidden" name="phase" value="restart"><button type="submit" class="button button-secondary">Пройти заново</button></form>';

        } elseif ($phase === 'congratulations') {
            // Поздравление с возможностью повысить уровень
            $nextLevel  = $currentLevel + 1;
            $maxLevel   = (int)($content['max_level'] ?? 1);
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
     * Сравнивает введённые пользователем числа с правильными ответами.
     *
     * Сравнение нестрогое (через ==), чтобы 5 и 5.0 считались одинаковыми.
     *
     * @param array $task        Данные задания
     * @param array $userInput   POST-данные (массив answers с введёнными числами)
     * @param array &$sessionData Сессионные данные (содержат current_sequences)
     * @return array Результаты проверки
     */
    public function processAnswer(array $task, array $userInput, array &$sessionData): array
    {
        $sequences = $sessionData['current_sequences'] ?? [];
        if (empty($sequences)) {
            return ['results' => [], 'correctCount' => 0, 'total' => 0];
        }

        $correctCount = 0;
        $details      = [];

        foreach ($sequences as $idx => $seq) {
            $userAns   = trim($userInput['answers'][$idx] ?? '');
            $isCorrect = ($userAns == $seq['answer']);
            if ($isCorrect) {
                $correctCount++;
            }
            $details[] = [
                'numbers'    => $seq['numbers'],
                'correct'    => $seq['answer'],
                'user'       => $userAns,
                'is_correct' => $isCorrect
            ];
        }

        return [
            'results'      => ['details' => $details],
            'correctCount' => $correctCount,
            'total'        => count($sequences)
        ];
    }

    /** @return array Начальное состояние сессии */
    public function initializeSessionData(array $task): array
    {
        return [
            'current_sequences' => [],
            'difficulty'        => null,
            'current_level'     => 0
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