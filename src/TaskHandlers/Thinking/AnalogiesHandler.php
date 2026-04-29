<?php

namespace App\TaskHandlers\Thinking;

use App\TaskHandlers\AbstractTaskHandler;
use InvalidArgumentException;

/**
 * Обработчик задания «Аналогии» (Analogies).
 *
 * Пользователю предлагается найти закономерность между парой «A : B»
 * и выбрать для элемента «C» подходящий вариант из нескольких опций,
 * одна из которых правильная, а остальные являются дистракторами.
 *
 * Количество заданий в одном подходе зависит от сложности:
 * - easy:   1 задание,
 * - medium: 2 задания,
 * - hard:   3 задания.
 *
 * Сложность также влияет на количество показываемых опций (правильный ответ
 * плюс несколько дистракторов).
 *
 * Задачи выбираются случайно, но гарантированно не повторяются в рамках
 * одного подхода.
 */
class AnalogiesHandler extends AbstractTaskHandler
{
    /** @return string Идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'analogies';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Аналогии';
    }

    /** @return string Краткое описание техники */
    public function getDescription(): string
    {
        return 'Найдите связь между A и B и выберите подходящий вариант для C.';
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
                'type' => 'number',
                'label' => 'Максимальный уровень',
                'min' => 1,
                'step' => 1,
                'hint' => 'Увеличивает количество дистракторов и сложность'
            ],
            'instruction_page2' => [
                'type' => 'text',
                'label' => 'Инструкция после прохождения',
                'rows' => 3
            ],
            'analogy_bank' => [
                'type' => 'textarea',
                'label' => 'Банк аналогий (CSV)',
                'rows' => 10,
                'placeholder' => "птица,летать,рыба,плавать,дышать,есть\n2,4,3,6,9,5\nA,B,C,D,E,F",
                'hint' => 'Каждая строка: A,B,C,правильный ответ,дистрактор1,дистрактор2... Минимум 4 значения.'
            ]
        ];
    }

    /**
     * Валидация и нормализация контента, введённого администратором.
     *
     * Каждая строка банка аналогий разбирается по запятым.
     * Первые три элемента — A, B, C; четвёртый — правильный ответ;
     * остальные — дистракторы.
     *
     * @param array $rawContent Сырые данные из формы
     * @return array Нормализованные данные
     * @throws InvalidArgumentException Если строка содержит менее 4 элементов
     *                                  или всего аналогий меньше трёх
     */
    public function validateAndNormalizeContent(array $rawContent): array
    {
        $content = [];
        $content['max_level'] = (int)($rawContent['max_level'] ?? 0);
        $content['instruction_page2'] = trim($rawContent['instruction_page2'] ?? '');

        // Разбираем банк аналогий
        $rawLines = explode("\n", $rawContent['analogy_bank'] ?? '');
        $analogies = [];
        foreach ($rawLines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // Элементы разделены запятыми, лишние пробелы удаляются
            $parts = array_map('trim', explode(',', $line));
            if (count($parts) < 4) {
                throw new InvalidArgumentException("Минимум 4 элемента в строке: $line");
            }
            // A, B, C, правильный ответ, дистракторы…
            $analogies[] = [
                'A'           => $parts[0],
                'B'           => $parts[1],
                'C'           => $parts[2],
                'correct'     => $parts[3],
                'distractors' => array_slice($parts, 4)
            ];
        }
        if (count($analogies) < 3) {
            throw new InvalidArgumentException('Минимум 3 аналогии в банке.');
        }
        $content['analogy_bank'] = $analogies;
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
     * Возвращает количество заданий, показываемых за один подход.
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

    /**
     * Подготавливает запрошенное количество уникальных аналогий.
     *
     * @param array  $bank       Полный банк аналогий из контента задания
     * @param string $difficulty Уровень сложности
     * @param int    $level      Текущий уровень пользователя
     * @return array Массив подготовленных аналогий
     */
    private function prepareAnalogies(array $bank, string $difficulty, int $level): array
    {
        $count = $this->getTaskCount($difficulty);
        $count = min($count, count($bank));     // не больше, чем элементов в банке
        $keys  = array_rand($bank, $count);     // случайные уникальные ключи
        if (!is_array($keys)) {
            $keys = [$keys];
        }
        $result = [];
        foreach ($keys as $k) {
            $result[] = $this->prepareSingleFromItem($bank[$k], $difficulty, $level);
        }
        return $result;
    }

    /**
     * Формирует одну аналогию: определяет, сколько дистракторов показывать,
     * и перемешивает опции (правильный ответ + дистракторы).
     *
     * @param array  $item       Одна запись из банка (A, B, C, correct, distractors)
     * @param string $difficulty Уровень сложности
     * @param int    $level      Текущий уровень пользователя
     * @return array Ассоциативный массив с ключами A, B, C, correct, options
     */
    private function prepareSingleFromItem(array $item, string $difficulty, int $level): array
    {
        // Число дополнительных опций зависит от сложности
        $extra = match ($difficulty) {
            'easy'   => 2,
            'medium' => 3,
            'hard'   => 4,
            default  => 2
        };
        $totalDistractors = $extra + $level;

        // Берём из банка нужное количество дистракторов (или все доступные, если их меньше)
        $availableDistractors = $item['distractors'] ?? [];
        if (count($availableDistractors) < $totalDistractors) {
            $distractors = $availableDistractors;
        } else {
            shuffle($availableDistractors);
            $distractors = array_slice($availableDistractors, 0, $totalDistractors);
        }

        // Формируем массив опций (правильный ответ + дистракторы) и перемешиваем
        $options = array_merge([$item['correct']], $distractors);
        shuffle($options);

        return [
            'A'       => $item['A'],
            'B'       => $item['B'],
            'C'       => $item['C'],
            'correct' => $item['correct'],
            'options' => $options,
        ];
    }

    // ---------------------------------------------------------------
    //   getStudyData – чистые данные, без HTML
    // ---------------------------------------------------------------

    /**
     * Собирает все данные, необходимые для отображения фазы study.
     *
     * Выбирает уникальные аналогии из банка и сохраняет их в сессию
     * для последующей проверки ответа.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Ссылка на сессионные данные
     * @return array Ассоциативный массив с ключами title, analogies и др.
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

        $analogies = $this->prepareAnalogies($content['analogy_bank'], $difficulty, $currentLevel);
        // Сохраняем в сессию, чтобы processAnswer мог сравнить ответы
        $sessionData['current_analogies'] = $analogies;

        return [
            'title'      => $task['title'],
            'prompt'     => $task['prompt'],
            'difficulty' => $difficulty,
            'level'      => $currentLevel,
            'reward'     => $reward,
            'analogies'  => $analogies,
        ];
    }

    // ---------------------------------------------------------------
    //   renderStudy – HTML
    // ---------------------------------------------------------------

    /**
     * Генерирует HTML-код для фазы study.
     *
     * Отображает каждую аналогию в формате «A : B = C : ?»
     * и набор radio-кнопок для выбора варианта.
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

        <!-- Список аналогий -->
        <div class="card">
            <form method="post">
                <input type="hidden" name="phase" value="check_answers">
                <?php foreach ($data['analogies'] as $idx => $a): ?>
                    <div style="margin-bottom:25px; border-bottom:1px solid #e2e8f4; padding-bottom:15px;">
                        <p style="font-size:18px;"><strong>Задание <?= $idx + 1 ?>:</strong> <?= e($a['A']) ?> : <?= e($a['B']) ?> = <?= e($a['C']) ?> : ?</p>
                        <!-- Набор radio-кнопок с вариантами ответов -->
                        <div style="display:flex; flex-wrap:wrap; gap:10px;">
                            <?php foreach ($a['options'] as $optIdx => $opt): ?>
                                <label style="background:#f0f4ff; border:1px solid #cfd6e4; border-radius:10px; padding:8px 16px; cursor:pointer;">
                                    <input type="radio" name="answers[<?= $idx ?>]" value="<?= $optIdx ?>" required> <?= e($opt) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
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
            // Показ результата: сколько правильных ответов и какие были выбраны
            $details = $sessionData['results']['details'] ?? [];
            $total   = count($details);
            $correct = count(array_filter($details, fn($d) => $d['is_correct']));
            echo '<h3>Результат: ' . $correct . ' из ' . $total . '</h3>';
            foreach ($details as $idx => $d) {
                echo '<div class="' . ($d['is_correct'] ? 'success' : 'error') . '">';
                echo '<strong>Задание ' . ($idx + 1) . ':</strong> ваш ответ "' . e($d['user']) . '" (правильно: ' . e($d['correct']) . ')';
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
     * Сравнивает выбранные пользователем варианты с правильными ответами.
     *
     * @param array $task        Данные задания
     * @param array $userInput   POST-данные (массив answers с ключами-индексами)
     * @param array &$sessionData Сессионные данные (содержат current_analogies)
     * @return array Результаты проверки
     */
    public function processAnswer(array $task, array $userInput, array &$sessionData): array
    {
        $analogies = $sessionData['current_analogies'] ?? [];
        if (empty($analogies)) {
            return ['results' => [], 'correctCount' => 0, 'total' => 0];
        }

        $correctCount = 0;
        $details      = [];

        foreach ($analogies as $idx => $a) {
            // Индекс выбранной опции приходит из радио-кнопок
            $selectedIdx = (int)($userInput['answers'][$idx] ?? 0);
            $userAnswer  = $a['options'][$selectedIdx] ?? '';
            $isCorrect   = ($userAnswer === $a['correct']);
            if ($isCorrect) {
                $correctCount++;
            }
            $details[] = [
                'correct'    => $a['correct'],
                'user'       => $userAnswer,
                'is_correct' => $isCorrect
            ];
        }

        return [
            'results'      => ['details' => $details],
            'correctCount' => $correctCount,
            'total'        => count($analogies)
        ];
    }

    /** @return array Начальное состояние сессии */
    public function initializeSessionData(array $task): array
    {
        return [
            'current_analogies' => [],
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