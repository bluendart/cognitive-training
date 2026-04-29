<?php

namespace App\TaskHandlers\Thinking;

use App\TaskHandlers\AbstractTaskHandler;
use InvalidArgumentException;

/**
 * Обработчик задания «Логические задачи».
 *
 * Пользователю предлагается утверждение, и он должен определить,
 * является ли оно логически истинным или ложным.
 *
 * Количество задач в одном подходе зависит от сложности:
 * - easy:   1 задача,
 * - medium: 2 задачи,
 * - hard:   3 задачи.
 *
 * Сложность влияет на количество задач, но не на сами формулировки —
 * они берутся из общего банка, подготовленного администратором.
 *
 * Задачи выбираются случайно, но гарантированно не повторяются в рамках
 * одного подхода.
 */
class LogicTaskHandler extends AbstractTaskHandler
{
    /** @return string Идентификатор типа задания */
    public function getTypeName(): string
    {
        return 'logic_task';
    }

    /** @return string Человекочитаемое название */
    public function getDisplayName(): string
    {
        return 'Логические задачи';
    }

    /** @return string Краткое описание техники */
    public function getDescription(): string
    {
        return 'Определите, истинно или ложно утверждение.';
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
                'hint'  => 'Увеличивает сложность формулировок (больше дистракторов в банке)'
            ],
            'instruction_page2' => [
                'type'  => 'text',
                'label' => 'Инструкция после прохождения',
                'rows'  => 3
            ],
            'task_bank' => [
                'type'        => 'textarea',
                'label'       => 'Банк задач (CSV)',
                'rows'        => 10,
                'placeholder' => "Все кошки — животные. Некоторые животные — собаки. Значит, некоторые кошки — собаки.,ложь\nЕсли идёт дождь, то тротуар мокрый. Тротуар мокрый. Значит, идёт дождь.,ложь",
                'hint'        => 'Каждая строка: утверждение,истина/ложь'
            ]
        ];
    }

    /**
     * Валидация и нормализация контента, введённого администратором.
     *
     * Каждая строка банка разбирается по последней запятой:
     * всё, что до неё, считается утверждением, после неё — ответом
     * (должен быть 'истина' или 'ложь').
     *
     * @param array $rawContent Сырые данные из формы
     * @return array Нормализованные данные
     * @throws InvalidArgumentException Если формат строки неверен или задач менее трёх
     */
    public function validateAndNormalizeContent(array $rawContent): array
    {
        $content = [];
        $content['max_level'] = (int)($rawContent['max_level'] ?? 0);
        $content['instruction_page2'] = trim($rawContent['instruction_page2'] ?? '');

        $rawLines = explode("\n", $rawContent['task_bank'] ?? '');
        $tasks = [];
        foreach ($rawLines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // Ищем позицию последней запятой, отделяющей утверждение от ответа
            $lastComma = strrpos($line, ',');
            if ($lastComma === false) {
                throw new InvalidArgumentException("Неверный формат: $line");
            }
            $statement = trim(substr($line, 0, $lastComma));
            $answer    = trim(substr($line, $lastComma + 1));
            if (!in_array($answer, ['истина', 'ложь'])) {
                throw new InvalidArgumentException("Ответ должен быть 'истина' или 'ложь': $line");
            }
            $tasks[] = [
                'statement' => $statement,
                'answer'    => $answer === 'истина'   // преобразуем в булево значение
            ];
        }
        if (count($tasks) < 3) {
            throw new InvalidArgumentException('Минимум 3 задачи в банке.');
        }
        $content['task_bank'] = $tasks;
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
     * Возвращает количество задач, показываемых за один подход.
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
     * Выбирает случайные уникальные задачи из банка.
     *
     * @param array  $bank       Полный банк задач
     * @param string $difficulty Уровень сложности (определяет количество)
     * @param int    $level      Текущий уровень пользователя (в данной версии не влияет)
     * @return array Массив выбранных задач
     */
    private function selectTasks(array $bank, string $difficulty, int $level): array
    {
        $count = $this->getTaskCount($difficulty);
        // array_rand возвращает случайные ключи без повторений
        $keys = array_rand($bank, min($count, count($bank)));
        if (!is_array($keys)) {
            $keys = [$keys];
        }
        $result = [];
        foreach ($keys as $k) {
            $result[] = $bank[$k];
        }
        return $result;
    }

    // ---------------------------------------------------------------
    //   getStudyData – чистые данные, без HTML
    // ---------------------------------------------------------------

    /**
     * Собирает все данные, необходимые для отображения фазы study.
     *
     * Выбирает уникальные логические задачи из банка и сохраняет их в сессию
     * для последующей проверки ответа.
     *
     * @param array $task        Данные задания
     * @param array &$sessionData Ссылка на сессионные данные
     * @return array Ассоциативный массив с ключами title, tasks и др.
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

        $logicTasks = $this->selectTasks($content['task_bank'], $difficulty, $currentLevel);
        // Сохраняем в сессию для processAnswer
        $sessionData['current_logic_tasks'] = $logicTasks;

        return [
            'title'      => $task['title'],
            'prompt'     => $task['prompt'],
            'difficulty' => $difficulty,
            'level'      => $currentLevel,
            'reward'     => $reward,
            'tasks'      => $logicTasks,
        ];
    }

    // ---------------------------------------------------------------
    //   renderStudy – HTML
    // ---------------------------------------------------------------

    /**
     * Генерирует HTML-код для фазы study.
     *
     * Для каждой задачи выводит текст утверждения и две радио-кнопки:
     * «Истина» / «Ложь».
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

        <!-- Список логических задач -->
        <div class="card">
            <form method="post">
                <input type="hidden" name="phase" value="check_answers">
                <?php foreach ($data['tasks'] as $idx => $t): ?>
                    <div style="margin-bottom:25px; border-bottom:1px solid #e2e8f4; padding-bottom:15px;">
                        <p style="font-size:18px;"><strong>Задание <?= $idx + 1 ?>:</strong> <?= nl2br(e($t['statement'])) ?></p>
                        <div style="display:flex; gap:20px;">
                            <label><input type="radio" name="answers[<?= $idx ?>]" value="1" required> Истина</label>
                            <label><input type="radio" name="answers[<?= $idx ?>]" value="0" required> Ложь</label>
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
            // Показ результата: для каждой задачи выводится правильный ответ и ответ пользователя
            $details = $sessionData['results']['details'] ?? [];
            $total   = count($details);
            $correct = count(array_filter($details, fn($d) => $d['is_correct']));
            echo '<h3>Результат: ' . $correct . ' из ' . $total . '</h3>';
            foreach ($details as $idx => $d) {
                echo '<div class="' . ($d['is_correct'] ? 'success' : 'error') . '">';
                echo '<strong>Задание ' . ($idx + 1) . ':</strong> правильный ответ — ' . ($d['correct'] ? 'Истина' : 'Ложь') . ', ваш — ' . ($d['user'] ? 'Истина' : 'Ложь');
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
     * Сравнивает ответы пользователя (истина/ложь) с правильными.
     *
     * @param array $task        Данные задания
     * @param array $userInput   POST-данные (массив answers, где 1 = истина, 0 = ложь)
     * @param array &$sessionData Сессионные данные (содержат current_logic_tasks)
     * @return array Результаты проверки
     */
    public function processAnswer(array $task, array $userInput, array &$sessionData): array
    {
        $tasks = $sessionData['current_logic_tasks'] ?? [];
        if (empty($tasks)) {
            return ['results' => [], 'correctCount' => 0, 'total' => 0];
        }

        $correctCount = 0;
        $details      = [];

        foreach ($tasks as $idx => $t) {
            // Значение из радио-кнопок: 1 = истина, 0 = ложь
            $userBool  = (bool)($userInput['answers'][$idx] ?? false);
            $isCorrect = ($userBool === $t['answer']);
            if ($isCorrect) {
                $correctCount++;
            }
            $details[] = [
                'correct'    => $t['answer'],
                'user'       => $userBool,
                'is_correct' => $isCorrect
            ];
        }

        return [
            'results'      => ['details' => $details],
            'correctCount' => $correctCount,
            'total'        => count($tasks)
        ];
    }

    /** @return array Начальное состояние сессии */
    public function initializeSessionData(array $task): array
    {
        return [
            'current_logic_tasks' => [],
            'difficulty'          => null,
            'current_level'       => 0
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